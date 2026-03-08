<?php
namespace TheR\Kitchens;
use TheR\DB\KitchensDatabase;
use TheR\Email\Attentive;
use TheR\Aws\S3Clientt;

class SendPlan extends AbstractKitchens implements SendPlanInterface {

    public static function check_file_uploaded_name($filename) {
        return mb_strlen($filename,"UTF-8") < 100 && preg_match("`^[-0-9A-Z_\.]+$`i",$filename) ? true : false;
    }
    public static function array_map_recursive($callback, $array) {
        $func = function ($item) use (&$func, &$callback) {
            return is_array($item) ? array_map($func, $item) : call_user_func($callback, $item);
        };
        return array_map($func, $array);
    }

    public static function send_your_plans_submit() {
        $post_stripped = self::array_map_recursive(function($v) {return htmlspecialchars(stripslashes(trim($v)));},$_POST);
        $fields_with_error = [];
        if (($hash=($post_stripped['nonce'] ?? '')) != hash('sha256', NONCE5_SALT.'-'.date('Y-m-d-H')) && $hash!=hash('sha256', NONCE5_SALT.'-'.date('Y-m-d-H', strtotime('-1 hour'))) && $hash!=hash('sha256', NONCE5_SALT.'-'.date('Y-m-d-H', strtotime('-2 hours')))) {
            die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your session to Send your plans has expired, please start again.</span>']));
        }
        $files = $urls = [];
        for ($i=0, $size = count($_FILES['your_files']['error']); $i<$size; $i++)
        if ($_FILES['your_files']['error'][$i] == UPLOAD_ERR_OK && !empty($_FILES['your_files']['name'][$i])) {
            $there_is_error=false;
            if ($_FILES['your_files']['size'][$i] > 2097152) {
                if (!isset($fields_with_error['your_files'])) $fields_with_error['your_files'] = [];
                $fields_with_error['your_files'][$i] = '<span class="text-danger">File size is too large. Please upload a file less than 2MB.</span>';
                $there_is_error=true;
            }
            if (!in_array(strtolower(pathinfo($_FILES['your_files']['name'][$i], PATHINFO_EXTENSION)), SendPlan::ALLOWED_FILE_EXTENSIONS)) {
                if (!isset($fields_with_error['your_files'])) $fields_with_error['your_files'] = [];
                $fields_with_error['your_files'][$i] = (isset($fields_with_error['your_files'][$i]) ? $fields_with_error['your_files'][$i].' ' : '').'<span class="text-danger">Invalid file type. Please upload a file with one of the following extensions: '.implode(', ', SendPlan::ALLOWED_FILE_EXTENSIONS).'.</span>';
                $there_is_error=true;
            }
            if (!self::check_file_uploaded_name($_FILES['your_files']['name'][$i])) {
                if (!isset($fields_with_error['your_files'])) $fields_with_error['your_files'] = [];
                $fields_with_error['your_files'][$i] = (isset($fields_with_error['your_files'][$i]) ? $fields_with_error['your_files'][$i].' ' : '').'<span class="text-danger">Please make sure the file name contains only valid characters and it is not longer than 100 chrs.</span>';
                $there_is_error=true;
            }
            if (!$there_is_error) {
                $files[] = [
                    'name' => $_FILES['your_files']['name'][$i],
                    'mime_type' => $_FILES['your_files']['type'][$i],
                    'tmpname' => $_FILES['your_files']['tmp_name'][$i]
                ];
            }
        }
        for ($i=0, $count_url_links = count($post_stripped['url_link']); $i<$count_url_links; $i++)
        if (!empty($post_stripped['url_link'][$i])) {
            if (!filter_var($post_stripped['url_link'][$i], FILTER_VALIDATE_URL)) {
                if (!isset($fields_with_error['url_link'])) $fields_with_error['url_link'] = [];
                $fields_with_error['url_link'][$i] = '<span class="text-danger">Invalid URL link, please use http(s).</span>';
            } else {
                $urls[] = $post_stripped['url_link'][$i];
            }
        }
        if (!$files && !$urls) {
            if (!isset($fields_with_error['url_link'])) $fields_with_error['url_link'] = [];
            $fields_with_error['url_link'][$count_url_links-1] = (isset($fields_with_error['url_link'][$count_url_links-1]) ? $fields_with_error['url_link'][$count_url_links-1].', ' : '') . '<span class="text-danger">Please provide at least 1 file or 1 URL link.</span>';
        }
        $all_required_fields = ['your_name', 'email', 'postcode'];
        foreach ($all_required_fields as $key)
        if (($post_stripped[$key] ?? '')=='') {
            $fields_with_error[$key]='<span class="text-danger">This field is required.</span>';
        } else if ($key=='email' && !filter_var($post_stripped['email'], FILTER_VALIDATE_EMAIL)) {
            $fields_with_error[$key]='<span class="text-danger">Please provide valid Email address.</span>';
        }
        if ($fields_with_error) {
            setcookie('ther-send-plan-booking_form_error',json_encode(array_map(function($v) {return is_array($v) ? array_map(function($v) {return strip_tags($v, 'span');},$v) : strip_tags($v, 'span');},$fields_with_error)), 0,'/');
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">This field is required.</span>']));
        }

        if (isset($post_stripped['i_want_to_receive_kitchen_updates_offers']) && $post_stripped['i_want_to_receive_kitchen_updates_offers']!=1) {
            die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Required parameter missing2.</span>']));
        }
        $KitchensDatabase = new KitchensDatabase();
        $stmt = $KitchensDatabase->prepare('INSERT INTO customer_plan (`name`,email,phone_number,postcode,share_details_about_your_project,i_want_to_receive_kitchen_updates_offers,urls) VALUES (:name,:email,:phone_number,:postcode,:share_details_about_your_project,:i_want_to_receive_kitchen_updates_offers,:urls)');
        $i_want_to_receive_kitchen_updates_offers2 = ($post_stripped['i_want_to_receive_kitchen_updates_offers'] ?? 0)==1 ? 1 : 0; //use var as it is passed by ref in the bindParam below.
        $urls2 = $urls ? implode("\n", $urls) : null;
        $stmt->bindParam(':name', $post_stripped['your_name']);
        $stmt->bindParam(':email', $post_stripped['email']);
        $stmt->bindParam(':phone_number', $post_stripped['phone_number']);
        $stmt->bindParam(':postcode', $post_stripped['postcode']);
        $stmt->bindParam(':share_details_about_your_project', $post_stripped['share_details_about_your_project']);
        $stmt->bindParam(':i_want_to_receive_kitchen_updates_offers', $i_want_to_receive_kitchen_updates_offers2);
        $stmt->bindParam(':urls', $urls2);
        $stmt->execute();
        if ($stmt->rowCount() == 0) {
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Inserting the plan.</span>']));
        }
        $dbid = $KitchensDatabase->lastInsertId();
        $dbid_hashed = hash('sha256', DBID_HASHED2_SALT.'-'.$dbid.'-'.date('Y-m-d'));
        ($stmt = $KitchensDatabase->prepare('UPDATE customer_plan SET id_hashed=? WHERE id=?'))->execute([$dbid_hashed, $dbid]);
        if ($stmt->rowCount() == 0) {
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating customer_plans.</span>']));
        }
        ($stmt = $KitchensDatabase->prepare('SELECT dc_created FROM customer_plan WHERE id=?'))->execute([$dbid]);
        if (!($row=$stmt->fetch()) || empty($row['dc_created'])) {
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating customer_plan2.</span>']));
        }
        $now_date_fs = \DateTimeImmutable::createFromFormat("Y-m-d H:i:s", $row['dc_created']);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating customer_plan3.</span>']));
        }
        $now_date_fs = $now_date_fs->format('Y-m-d-H-i-s');

        $site_url = sprintf(
            "%s://%s",
            ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') == 'https' ? 'https' : 'http',
            $_SERVER['HTTP_HOST']
        );
        if ($files) {
            $user_unique_dir_name = str_replace(['@','.'],'-',$post_stripped['email']).'-'.date('d-m-Y-H-i-');
            $characters="0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";
            $characters_length = strlen($characters)-1;
            for ($i = 0, $num_of_chars = rand(10,19); $i<$num_of_chars; $i++) {
                $index = rand(0, $characters_length);
                $user_unique_dir_name .= $characters[$index];
            }
            $s3_upload = defined('AWS_S3_ENABLED') && AWS_S3_ENABLED;
            if (!$s3_upload && !is_dir(($dirname = $_SERVER['DOCUMENT_ROOT'].'/evidence/customer_plan/'.$user_unique_dir_name))) {
                if (!mkdir($dirname, 0755, true))
                die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'Error creating directory '. $dirname]));
                chgrp($dirname, 'apache');
                chown($dirname, 'apache');
                chmod($dirname, 0755);
            }
            if ($s3_upload) {
                $ret = S3Clientt::initializeS3Client();
                if (is_array($ret) && $ret['is_error']==1) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>$ret['msg']]));
                }
                $aws_s3upload_key_dir = "kitchens-send-plan/$user_unique_dir_name/";
                ($stmt = $KitchensDatabase->prepare('UPDATE customer_plan SET aws_s3upload_bucket=?, aws_s3upload_key_dir=? WHERE id=?'))->execute([S3Clientt::getS3Bucket(), $aws_s3upload_key_dir, $dbid]);
                if ($stmt->rowCount() == 0) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating customer_plans4.</span>']));
                }
            }
            foreach ($files as $key => $dets) {
                if ($s3_upload) {
                    S3Clientt::checkUniqueNameS3($aws_s3upload_key_dir, $dets['name']);
                    $ret = S3Clientt::s3WriteFile($aws_s3upload_key_dir.$dets['name'], file_get_contents($dets['tmpname']), $dets['mime_type']);
                    if (is_array($ret) && $ret['is_error']==1) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>$ret['msg']]));
                    }
                    $files[$key] = '<a style="text-decoration:underline;" href="'.$site_url.'/send-plan/?get_s3_upload='.$dbid_hashed.'&key='.urlencode($dets['name']).'&nonce='.hash('sha256', S3UPLOAD_SALT.'-'.$dbid_hashed.'-'.$dets['name'].'-'.date('Y-m')).'">'.$dets['name'].'</a>';
                } else {
                    if (!move_uploaded_file($dets['tmpname'], "$dirname/".$dets['name'])) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'Error moving uploaded file: '. $dets['name']]));
                    }
                    $files[$key] = '<a style="text-decoration:underline;" href="'.$site_url.'/evidence/customer_plan/'.$user_unique_dir_name.'/'.$dets['name'].'">'.$dets['name'].'</a>';
                }
            }
            ($stmt = $KitchensDatabase->prepare('UPDATE customer_plan SET files=? WHERE id=?'))->execute([implode("\n", $files), $dbid]);
            if ($stmt->rowCount() == 0) {
                die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating customer_plans5.</span>']));
            }
        }

        $plan_details = '<ul><li>Name: <b>'.$post_stripped['your_name'].'</b></li><li>Email address: <b>'.$post_stripped['email'].'</b></li><li>Phone number: <b>'.$post_stripped['phone_number'].'</b></li><li>Postcode: <b>'.$post_stripped['postcode'].'</b></li><li>Share details about your project: <b>'.$post_stripped['share_details_about_your_project'].'</b></li><li>I want to receive kitchen updates, offers and inspiration by email: <b>'.(($post_stripped['i_want_to_receive_kitchen_updates_offers'] ?? 0)==1 ? 'Yes' : 'No').'</b></li>'.($files ? '<li style="margin-top:8px;">Files:<ul><li>'.implode('</li><li>', $files).'</li></ul></li>' : '').($urls ? '<li style="margin-top:8px;">URL links:<ul><li>'.implode('</li><li>', $urls).'</li></ul></li>' : '').'</ul>';

        if (strpos($_SERVER['SERVER_NAME'] ?? '', defined('KITCHEN_DOMAIN_URL') ? KITCHEN_DOMAIN_URL : 'kitchens.Mysite.co.uk')===false) {
            if(!defined('EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL')) {
                die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">The test_install bookings email constant must be defined.</span>']));
            }
            $kitchen_email = EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL;
        } else {
            $kitchen_email = 'onlinekitchens@mysite.co.uk';
        }
        foreach ([
            ['id'=>'TO-STORE','subject'=>'Customer Plan Upload - '.$post_stripped['your_name'],'msg_html'=>"Dear Mysite Kitchens,<br>a new customer plan has been received, below are the details:<br>$plan_details<br><br>Best Wishes,<br>The Kitchens by Mysite team",'to_name'=>'Kitchens by Mysite','to_email'=>$kitchen_email],
            ['id'=>'TO-USER','subject'=>'Your plans have been sent!','to_name'=>$post_stripped['your_name'],'to_email'=>$post_stripped['email']]
            ] as $dets) {

            $attentive_data = [
                'type'=>'',
                'user'=>[
                    'email'=>$dets['to_email']
                ],
                'properties'=>[
                    'plan-details'=>$plan_details
                ]
            ];
            if ($dets['id'] == 'TO-STORE') {
                $attentive_data['type'] = 'KITCHENS_SEND_PLAN_CONFIRMATION_TOSTORE';
                $attentive_data['properties']['your-name'] = $post_stripped['your_name'];
            } else {
                if (!file_exists('../inc/email_templates/send-plan-confirmation-email.php')) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">The email template was not found.</span>']));
                }
                ob_start();
                include_once '../inc/email_templates/send-plan-confirmation-email.php';
                $dets['msg_html'] = ob_get_clean();
                //THIS IS JUST FOR THE EMAIL EVIDENCE saved in /evidence/email
                $dets['msg_html'] = str_replace(['{{ther_view_online_email_display}}', '{{ther_view_online_email_type}}','{{dbid_hashed}}', '{{ther_view_online_email_hash}}','{{site_url}}','{{plan-details}}'], ['', 2,$dbid_hashed, hash('sha256', VIEW_ONLINE_EMAIL_SALT.'-'.$dbid_hashed.'-'.date('Y-m')), $site_url, $plan_details], $dets['msg_html']);

                $attentive_data['type'] = 'KITCHENS_SEND_PLAN_CONFIRMATION';
            }
            $resp=Attentive::send_email($attentive_data, [
                'filename'=>'ther_customer_plan-'.$dets['id'].'_dbtableid-'.$dbid.'_'.substr($dbid_hashed,0,10).'_'. $now_date_fs .'.html',
                'file_content'=>$dets['msg_html'],
                'foreign_table_id'=>$dbid,
                'email_type'=>'ther_customer_plan-'.$dets['id'],
                'to_email'=>$dets['to_email'],
                'subject'=>$dets['subject'],
                'additional_information'=>$plan_details
            ]);
            if ($resp['is_error']==1) {
                die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">'. $resp['msg'].'.</span>']));
            }
        }
        if (($post_stripped['i_want_to_receive_kitchen_updates_offers'] ?? 0)==1) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_HTTPHEADER => [
                    "Authorization: Bearer ".ATTENTIVE_KEY,
                    "Content-Type: application/json"
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'user'=>[
                        'email'=>$post_stripped['email']
                    ],
                    'signUpSourceId'=>ATTENTIVE_SIGNUPSOURCEID_LIVE,
                    'subscriptionType'=>'MARKETING'
                ]),
                CURLOPT_URL => "https://api.attentivemobile.com/v1/subscriptions",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => "POST",
            ]);
            $json = curl_exec($curl);
            $httpcode  = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if ($httpcode != 200 && $httpcode != 202) {
                $error = curl_error($curl);
                curl_close($curl);
                die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Failed to send the EMAIL_SUBSCRIPTION to '. $post_stripped['email'].' - '.$httpcode.' - '.print_r($json, true).' - '.$error.'.</span>']));
            }
            curl_close($curl);
        }
        setcookie('ther-send-plan-submitted',1, time()+300,'/');
        setcookie('ther-send-plan-i_want_to_receive_kitchen_updates_offers',$post_stripped['i_want_to_receive_kitchen_updates_offers'] ?? 0, time()+300,'/');
        setcookie('ther-send-plan-dbid_hashed', $dbid_hashed, 0,'/');
        die(json_encode(['is_error'=>0,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span style="color:green;">Information Submitted, thank you.</span>']));
    }

    public static function get_s3_upload() {
        $passes = false;
        for ($i=0;$i<=8;$i++)
        if ($_GET['nonce'] == hash('sha256', S3UPLOAD_SALT.'-'.$_GET['get_s3_upload'].'-'.$_GET['key'].'-'.date('Y-m', strtotime('-'.$i.' months')))) {
            $passes = true;break;
        }
        if (!$passes)
        die('The File is no longer viewable online.');

        ($stmt = (new KitchensDatabase())->prepare("SELECT aws_s3upload_bucket, aws_s3upload_key_dir FROM customer_plan WHERE aws_s3upload_bucket!='' AND aws_s3upload_bucket IS NOT NULL AND aws_s3upload_key_dir!='' AND aws_s3upload_key_dir IS NOT NULL AND id_hashed=?"))->execute([$_GET['get_s3_upload']]);
        if (!($row=$stmt->fetch())) {
            die('The File was not found.');
        }
        $ret = S3Clientt::initializeS3Client($row['aws_s3upload_bucket']);
        if (is_array($ret) && $ret['is_error']==1) {
            die($ret['msg']);
        }
        $ret = S3Clientt::s3ReadFile($row['aws_s3upload_key_dir'].$_GET['key']);
        if (is_array($ret) && $ret['is_error']==1) {
            die($ret['msg']);
        }
        header('Content-Disposition: attachment; filename="'.basename($_GET['key']).'"');
        header('Content-Type: application/octet-stream');
        echo $ret;exit;
    }
}