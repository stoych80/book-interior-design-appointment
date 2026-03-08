<?php
namespace TheR\Email;
use TheR\DB\KitchensDatabase;

/**
 * Class to send emails with Attentive
 */
class Attentive {
	private static $instance;
    
    /**
    * Sends an email with Attentive. The $attentive_data param below is just an example, you may adjust it as per your Attentive account settings.
    * @param array $attentive_data = [
            'type'=>'virtual_design_appointment_booked', //a type Attentive expects based on which the correspoding email template there will be used
            'user'=>[
                'email'=>'john@example.com'
            ],
            'properties'=>[ //this will vary based on the type above provided, all options are listed below
                'date_time'=>'Thu 05 Jun at 10am',
                'site_url'=>'https://kitchens.Mysite.co.uk',
                'service_address'=>'London',
                'store_name'=>'Croydon',
                'store_address'=>'London',
                'view_on_google_maps_url'=>'https://www.google.com/maps/search/?api=1&query=London',
                'view_on_google_maps_display'=>'' // set to '' to show the link, 'display:none;' to hide it
            ]
        ];
    * @param array $record_evidence_data = [
            'filename'=>'my-file.html', //required, give it a descriptive name that refers to your functionality, include id if you insert the data in a table and the current date/time in format Y-m-d-H-i-s
            'file_content'=>'My html email body<br>', //required
            'foreign_table_id'=>'123', //optional
            'email_type'=>'ther_kitchen_appointment_requests-TO-STORE', //optional
            'to_email'=>'john@example.com', //required
            'subject'=>'Your Kitchens by Mysite Appointment request', //optional
            'additional_information'=>'Selected service: Full Design' //optional
        ];
    * @return array - ['is_error'=>0, 'msg'=>'success'] | ['is_error'=>1, 'msg'=>'the failure message']
    */
    public static function send_email(array $attentive_data, array $record_evidence_data=[]) : array {

        if (!is_array($attentive_data) || empty($attentive_data['type']) || empty($attentive_data['user']['email']) || empty($attentive_data['properties'])) {
            return ['is_error'=>1, 'msg'=>'$attentive_data array param(s) is/are missing.'];

        }
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer ".ATTENTIVE_KEY,
                "Content-Type: application/json"
            ],
            CURLOPT_POSTFIELDS => json_encode($attentive_data),
            CURLOPT_URL => "https://api.attentivemobile.com/v1/events/custom",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST"
        ]);

        $json = curl_exec($curl);
        $httpcode  = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($httpcode != 200 && $httpcode != 202) {
            $error = curl_error($curl);
            curl_close($curl);
            return ['is_error'=>1, 'msg'=>$httpcode.' - Failed to send email to '. $attentive_data['user']['email'].' --  '.print_r(json_decode($json),true).' - '.$error];
        }
        curl_close($curl);
        if ($record_evidence_data) {
            if (($record_evidence_data['filename'] ?? '') == '' || ($record_evidence_data['file_content'] ?? '') == '' || ($record_evidence_data['to_email'] ?? '') == '') {
                return ['is_error'=>1, 'msg'=>'Please provide all $record_evidence_data required array keys and their data.'];
            }
            if (!is_dir(($dirname = $_SERVER['DOCUMENT_ROOT'].'/evidence/email'))) {
                if (!mkdir($dirname, 0755, true))
                return ['is_error'=>1, 'msg'=>'Error creating directory '. $dirname];
                chgrp($_SERVER['DOCUMENT_ROOT'].'/evidence', 'apache');
                chown($_SERVER['DOCUMENT_ROOT'].'/evidence', 'apache');
                chmod($_SERVER['DOCUMENT_ROOT'].'/evidence', 0755);
                chgrp($dirname, 'apache');
                chown($dirname, 'apache');
                chmod($dirname, 0755);
            }
            $filename = $dirname . '/'.$record_evidence_data['filename'];
            if (!($file = fopen($filename, 'w'))) {
                return ['is_error'=>1, 'msg'=>'Error creating file '. $filename];
            }
            if (!fwrite($file, $record_evidence_data['file_content'])) {
                return ['is_error'=>1, 'msg'=>'Error writing to file '. $filename];
            }
            fclose($file);
            ($stmt = (new KitchensDatabase())->prepare('INSERT INTO ther_emails_log (foreign_table_id,email_type,to_email,subject,evidence_file_path,additional_information,date_created) VALUES (?,?,?,?,?,?,?)'))->execute([
                $record_evidence_data['foreign_table_id'] ?? null,
                $record_evidence_data['email_type'] ?? null,
                $record_evidence_data['to_email'],
                $record_evidence_data['subject'] ?? null,
                $filename,
                $record_evidence_data['additional_information'] ?? null,
                date('Y-m-d H:i:s')
            ]);
            if ($stmt->rowCount() == 0) {
                return ['is_error'=>1, 'msg'=>'Error Inserting the email log.'];
            }
        }
        return ['is_error'=>0, 'msg'=>'success'];
    }

    /** Singleton instance */
    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
}