<?php
namespace TheR\Kitchens;
use TheR\DB\KitchensDatabase;
use TheR\Email\Attentive;
use TheR\MS\GraphTheR;

class Bookings extends AbstractKitchens implements BookingsInterface {

    public static function get_browser_name() {
        $user_agent=$_SERVER['HTTP_USER_AGENT'] ?? '';
        if (strpos($user_agent, 'Opera') || strpos($user_agent, 'OPR/')) return 'Opera';
        elseif (strpos($user_agent, 'Edge')) return 'Edge';
        elseif (strpos($user_agent, 'Chrome')) return 'Chrome';
        elseif (strpos($user_agent, 'Safari')) return 'Safari';
        elseif (strpos($user_agent, 'Firefox')) return 'Firefox';
        elseif (strpos($user_agent, 'MSIE') || strpos($user_agent, 'Trident/7')) return 'Internet Explorer';
        return 'Other';
    }
    public static function vincentyGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 3959) { //3959 is in mi
        //convert from degrees to radians
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $lonDelta = $lonTo - $lonFrom;
        $a = pow(cos($latTo) * sin($lonDelta), 2) +
            pow(cos($latFrom) * sin($latTo) - sin($latFrom) * cos($latTo) * cos($lonDelta), 2);
        $b = sin($latFrom) * sin($latTo) + cos($latFrom) * cos($latTo) * cos($lonDelta);

        $angle = atan2(sqrt($a), $b);
        return $angle * $earthRadius;
    }

    public static function handle_address_text_to_lat_lng_cache($the_address) {
        $the_address = stripslashes(trim($the_address));
        if (strtolower($the_address)=='cb1') { //CB1 returns nothing for region UK, replace it with Cambridge. If gmaps fixes it in the future, remove this condition.
            $the_address='Cambridge';
        }
        $KitchensDatabase = new KitchensDatabase();
        ($stmt = $KitchensDatabase->prepare('SELECT id,lat,lng,date_expires FROM ther_addresses_to_lat_lng_cache WHERE address_text=?'))->execute([$the_address]);
        if (($fetched_cache = $stmt->fetch()) && $fetched_cache['date_expires']>=date('Y-m-d H:i:s')) {
            if (!$fetched_cache['lat'] && !$fetched_cache['lng']) {
                return ['is_error'=>1, 'msg'=>'<span class="text-danger">Your address wasn\'t recognised.</span>'];
            }
            return ['is_error'=>0, 'lat'=>(float) $fetched_cache['lat'], 'lng'=>(float) $fetched_cache['lng'], 'the_address'=>'<h3 style="margin-top: 0px;color: #000;text-align: left;font-weight:600;">Your Location:</h3><div style="text-align: left;">'.$the_address.'</div>'];
        }
        $json = file_get_contents('https://maps.google.com/maps/api/geocode/json?address='.urlencode($the_address).'&region=uk&key='.Bookings::GMAP_API_KEY);
        $json = json_decode($json);
        if (empty($json->error_message) && !$json->results) { //If not found in the UK, try in Isle of man
            $json = file_get_contents('https://maps.google.com/maps/api/geocode/json?address='.urlencode($the_address).'&region=im&key='.Bookings::GMAP_API_KEY);
            $json = json_decode($json);
        }
        if (empty($json->error_message)) {
            if ($fetched_cache) {
                ($stmt = $KitchensDatabase->prepare('UPDATE ther_addresses_to_lat_lng_cache SET lat=?, lng=?,date_expires=? WHERE id=?'))->execute([
                    $json->results ? $json->results[0]->geometry->location->lat : 0,
                    $json->results ? $json->results[0]->geometry->location->lng : 0,
                    date('Y-m-d H:i:s', strtotime('+'.($json->results ? mt_rand(62,250) : mt_rand(30,60)).' days')),
                    $fetched_cache['id']
                ]);
                if ($stmt->rowCount() == 0) {
                    return ['is_error'=>1, 'msg'=>'<span class="text-danger">Error in updating the address cache.</span>'];
                }
            } else {
                ($stmt = $KitchensDatabase->prepare('INSERT INTO ther_addresses_to_lat_lng_cache (address_text,lat,lng,date_expires,date_created) VALUES (?, ?, ?, ?, ?)'))->execute([
                    $the_address,
                    $json->results ? $json->results[0]->geometry->location->lat : 0,
                    $json->results ? $json->results[0]->geometry->location->lng : 0,
                    date('Y-m-d H:i:s', strtotime('+'.($json->results ? mt_rand(62,250) : mt_rand(30,60)).' days')),
                    date('Y-m-d H:i:s')
                ]);
                if ($stmt->rowCount() == 0) {
                    return ['is_error'=>1, 'msg'=>'<span class="text-danger">Error Inserting the address cache.</span>'];
                }
            }
            if ($json->results) {
                return ['is_error'=>0, 'lat'=>$json->results[0]->geometry->location->lat, 'lng'=>$json->results[0]->geometry->location->lng, 'the_address'=>'<h3 style="margin-top: 0px;color: #000;text-align: left;font-weight:600;">Your Location:</h3><div style="text-align: left;">'.$the_address.'</div>'];
            } else {
                return ['is_error'=>1, 'msg'=>'<span class="text-danger">Your address was not recognised.</span>'];
            }
        } else {
            return ['is_error'=>1, 'msg'=>'<span class="text-danger">'.$json->error_message.'</span>'];
        }
    }

    public static function ther_book_an_appointment_step_submitted($step_submitted) {
        switch ($step_submitted) {
            case 1:
                if (($_POST['ther-book-an-appointment-step-submitted-hash'] ?? '') != hash('sha256', NONCE_SALT.'-1-'.date('Y-m-d')) || !in_array(($_POST['ther-book-an-appointment-service-type'] ?? ''), ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment', 'showroom-tour'])) {
                    die('Your session to Book an appointment has expired, please start again.');
                }
                setcookie('ther-book-an-appointment-service-type',$_POST['ther-book-an-appointment-service-type'], 0,'/');
                $step_to_go_to = $_POST['ther-book-an-appointment-service-type']=='virtual-design-appointment' ? 3 : 2;
                setcookie('ther-book-an-appointment-step', $step_to_go_to, 0,'/');
                setcookie('ther-book-an-appointment-step-hash',hash('sha256', NONCE_SALT.'-'.$step_to_go_to.'-'.date('Y-m-d-H')), 0,'/');
                die('success');
            break;
            case 2:
                $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
                if (($post_stripped['ther-book-an-appointment-selected-store'] ?? '')=='' || !in_array(($_COOKIE['ther-book-an-appointment-service-type'] ?? ''), ['home-measure-service', 'in-store-design-appointment', 'showroom-tour']) || (($hash=($post_stripped['ther-book-an-appointment-step-submitted-hash'] ?? '')) != hash('sha256', NONCE_SALT.'-2-'.date('Y-m-d-H')) && $hash != hash('sha256', NONCE_SALT.'-2-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
                    die(json_encode(['is_error'=>1, 'msg'=>'<span class="text-danger">Your session to Book an appointment has expired, please start again.</span>']));
                }
                setcookie('ther-book-an-appointment-selected-store',$post_stripped['ther-book-an-appointment-selected-store'], 0,'/');
                setcookie('ther-book-an-appointment-step',3, 0,'/');
                setcookie('ther-book-an-appointment-step-hash',hash('sha256', NONCE_SALT.'-3-'.date('Y-m-d-H')), 0,'/');
                die(json_encode(['is_error'=>0, 'msg'=>'<span style="color:green;">Information Submitted, you are being redirected...</span>']));
            break;
            case 3:
                $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
                if (($post_stripped['ther-book-an-appointment-selected-date'] ?? '')=='' || !in_array(($_COOKIE['ther-book-an-appointment-service-type'] ?? ''), ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment', 'showroom-tour']) || (($hash=($post_stripped['ther-book-an-appointment-step-submitted-hash'] ?? '')) != hash('sha256', NONCE_SALT.'-3-'.date('Y-m-d-H')) && $hash != hash('sha256', NONCE_SALT.'-3-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your session to Book an appointment has expired, please start again.</span>']));
                }
                //add some validation if $post_stripped['ther-book-an-appointment-selected-date'] is valid date and within a proper range
                $selected_date_obj = \DateTimeImmutable::createFromFormat("d/m/Y H:i", $post_stripped['ther-book-an-appointment-selected-date']);
                if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your Date & time was invalid, please start again.</span>']));
                }
                if (!in_array($selected_date_obj->format('H:i'), Bookings::CAL_EVENT_TIME_SLOTS)) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your timeslot was invalid, please start again.</span>']));
                }
                if (!($bank_holidays_data = file_get_contents('https://www.gov.uk/bank-holidays.json'))) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Cant create the booking appointment, please try again later.</span>']));
                }
                $selected_date_obj_y_m_d = $selected_date_obj->format('Y-m-d');
                $bank_holidays_data = json_decode($bank_holidays_data);
                foreach ($bank_holidays_data->{'england-and-wales'}->events as $obj) {
                    if ($obj->date == $selected_date_obj_y_m_d && in_array($obj->title, ['Good Friday', 'Easter Monday', 'Christmas Day', 'Boxing Day'])) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your Date cant be this bank holiday "'.$obj->title.'", please start again.</span>']));
                    }
                }
                $days_added=0;$minDate=new \DateTimeImmutable();
                while ($days_added < 3) {
                    $minDate=$minDate->modify('+1 day');
                    //check if it is not a bank holiday (only the 4 listed are not allowed for booking)
                    $is_bank_holiday=false;
                    foreach ($bank_holidays_data->{'england-and-wales'}->events as $obj) {
                        if ($obj->date == $minDate->format("Y-m-d") && in_array($obj->title, ['Good Friday', 'Easter Monday', 'Christmas Day', 'Boxing Day'])) {
                            $is_bank_holiday=true;break 1;
                        }
                    }
                    if (!$is_bank_holiday)
                    $days_added++;
                }
                $maxDate = $minDate->modify('+6 months');
                if ($selected_date_obj_y_m_d < $minDate->format('Y-m-d') || $selected_date_obj_y_m_d > $maxDate->format('Y-m-d')) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your Date was invalid, please start again.</span>']));
                }
                if (strpos($_SERVER['SERVER_NAME'] ?? '', defined('KITCHEN_DOMAIN_URL') ? KITCHEN_DOMAIN_URL : 'kitchens.Mysite.co.uk')===false) {
                    if(!defined('EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL')) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">The test_install bookings email constant must be defined.</span>']));
                    }
                    $kitchen_email = EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL;
                } else if ($_COOKIE['ther-book-an-appointment-service-type']=='virtual-design-appointment') {
                    $kitchen_email = 'onlinekitchens@mysite.co.uk';
                } else {
                    ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,kitchen_email,addr_name_number,addr_postcode,addr_county,addr_town,addr_street,addr_country FROM store WHERE `name`=? AND fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute([$_COOKIE['ther-book-an-appointment-selected-store'] ?? 0]);
                    if (!($row=$stmt->fetch())) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your store "'.htmlspecialchars($_COOKIE['ther-book-an-appointment-selected-store'] ?? 0).'" was not found, please start again.</span>']));
                    }
                    $kitchen_email = $row['kitchen_email'];
                }
                //book it in the store manager outlook calendar, then if successful record it in the DB and send the emails. MS Graph API allows double booking on the same slot so we check here just before we make the booking
                $resp = GraphTheR::getUserCalendarEvents($kitchen_email, 0, $selected_date_obj->modify('+1 min')->format('Y-m-d H:i'), '+1 hour 58 mins');
                if ($resp['is_error']) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'msg'=>'<span class="text-danger">Your booking could not be submitted1: '.htmlspecialchars($resp['msg']).'</span>']));
                } else if ($resp['data_count']) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'msg'=>'<span class="text-danger">It seems your selected date/time slot has already been taken, please select another.</span>']));
                }
                setcookie('ther-book-an-appointment-selected-date',$post_stripped['ther-book-an-appointment-selected-date'], 0,'/');
                setcookie('ther-book-an-appointment-step',4, 0,'/');
                setcookie('ther-book-an-appointment-step-hash',hash('sha256', NONCE_SALT.'-4-'.date('Y-m-d-H')), 0,'/');
                die(json_encode(['is_error'=>0,'is_warning'=>0, 'msg'=>'<span style="color:green;">Information Submitted, you are being redirected...</span>']));
            break;
            case 4:
                $post_stripped = array_map(function($v) {return htmlspecialchars(stripslashes(trim($v)));},$_POST);
                $cookies_stripped = array_map(function($v) {return htmlspecialchars(stripslashes(trim($v)));},$_COOKIE);
                $fields_with_error = [];
                if (($cookies_stripped['ther-book-an-appointment-selected-date'] ?? '')=='' || !in_array(($cookies_stripped['ther-book-an-appointment-service-type'] ?? ''), ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment', 'showroom-tour']) || (($hash=($post_stripped['ther-book-an-appointment-step-submitted-hash'] ?? '')) != hash('sha256', NONCE_SALT.'-4-'.date('Y-m-d-H')) && $hash != hash('sha256', NONCE_SALT.'-4-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your session to Book an appointment has expired, please start again.</span>']));
                }
                if (!in_array($cookies_stripped['ther-book-an-appointment-service-type'], ['showroom-tour']) && (!isset($post_stripped['is_address_lookup']) || ($post_stripped['is_address_lookup']!='0' && $post_stripped['is_address_lookup']!='1'))) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Required parameter missing.</span>']));
                }
                $all_required_fields = Bookings::ALL_FIELDS_STEP4;
                if (($cookies_stripped['ther-book-an-appointment-selected-store'] ?? '') != '' && in_array($cookies_stripped['ther-book-an-appointment-service-type'], ['showroom-tour'])) {
                    $non_req_fields = ['is_address_lookup', 'address_lookup_selected', 'address_manual_house_number_or_name', 'address_manual_line1', 'address_manual_line2', 'address_manual_town', 'address_manual_postcode', 'when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest', 'additional_information_about_your_project', 'i_want_to_receive_kitchen_updates_offers'];
                } else {
                    $non_req_fields = ['address_manual_line2', 'when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest', 'additional_information_about_your_project', 'i_want_to_receive_kitchen_updates_offers'];
                    if ($post_stripped['is_address_lookup']==1) {
                        $non_req_fields = array_merge($non_req_fields, ['address_manual_house_number_or_name', 'address_manual_line1', 'address_manual_town', 'address_manual_postcode']);
                    } else {
                        $non_req_fields = array_merge($non_req_fields, ['address_lookup_selected']);
                    }
                }
                foreach ($non_req_fields as $non_req_field)
                array_splice($all_required_fields, array_search($non_req_field, $all_required_fields), 1); //take out the non required fields
                foreach ($all_required_fields as $key)
                if (($post_stripped[$key] ?? '')=='') {
                    $fields_with_error[$key]='<span class="text-danger">This field is required.'.($key=='address_lookup_selected' ? ' Do a lookup for your postcode and select an address from the list.' : '').'</span>';
                } else if ($key=='email' && !filter_var($post_stripped['email'], FILTER_VALIDATE_EMAIL)) {
                    $fields_with_error[$key]='<span class="text-danger">Please provide valid Email Address.</span>';
                }
                if ($fields_with_error) {
                    setcookie('ther-book-an-appointment-booking_form_error',json_encode(array_map(function($v) {return strip_tags($v, 'span');},$fields_with_error)), 0,'/');
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Fields with errors.</span>']));
                }

                if (isset($post_stripped['i_want_to_receive_kitchen_updates_offers']) && $post_stripped['i_want_to_receive_kitchen_updates_offers']!=1) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Required parameter missing2.</span>']));
                }

                //add some validation if $_COOKIE['ther-book-an-appointment-selected-date'] is valid date and within a proper range
                $selected_date_obj = \DateTimeImmutable::createFromFormat("d/m/Y H:i", $cookies_stripped['ther-book-an-appointment-selected-date']);
                if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your Date & time was invalid, please start again.</span>']));
                }
                if (!in_array($selected_date_obj->format('H:i'), Bookings::CAL_EVENT_TIME_SLOTS)) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your timeslot was invalid, please start again.</span>']));
                }
                if (!($bank_holidays_data = file_get_contents('https://www.gov.uk/bank-holidays.json'))) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Cant create the booking appointment, please try again later.</span>']));
                }
                $selected_date_obj_y_m_d = $selected_date_obj->format('Y-m-d');
                $bank_holidays_data = json_decode($bank_holidays_data);
                foreach ($bank_holidays_data->{'england-and-wales'}->events as $obj) {
                    if ($obj->date == $selected_date_obj_y_m_d && in_array($obj->title, ['Good Friday', 'Easter Monday', 'Christmas Day', 'Boxing Day'])) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your Date cant be this bank holiday "'.$obj->title.'", please start again.</span>']));
                    }
                }
                $days_added=0;$minDate=new \DateTimeImmutable();
                while ($days_added < 3) {
                    $minDate=$minDate->modify('+1 day');
                    //check if it is not a bank holiday (only the 4 listed are not allowed for booking)
                    $is_bank_holiday=false;
                    foreach ($bank_holidays_data->{'england-and-wales'}->events as $obj) {
                        if ($obj->date == $minDate->format("Y-m-d") && in_array($obj->title, ['Good Friday', 'Easter Monday', 'Christmas Day', 'Boxing Day'])) {
                            $is_bank_holiday=true;break 1;
                        }
                    }
                    if (!$is_bank_holiday)
                    $days_added++;
                }
                $maxDate = $minDate->modify('+6 months');
                if ($selected_date_obj_y_m_d < $minDate->format('Y-m-d') || $selected_date_obj_y_m_d > $maxDate->format('Y-m-d')) {
                    die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your Date was invalid, please start again.</span>']));
                }
                $is_virtual = true;
                if ($cookies_stripped['ther-book-an-appointment-service-type']=='virtual-design-appointment') {
                    $kitchen_email = 'onlinekitchens@mysite.co.uk';
                } else {
                    ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,kitchen_email,addr_name_number,addr_postcode,addr_county,addr_town,addr_street,addr_country FROM store WHERE `name`=? AND fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute([$cookies_stripped['ther-book-an-appointment-selected-store'] ?? 0]);
                    if (!($row=$stmt->fetch())) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your store "'.htmlspecialchars($cookies_stripped['ther-book-an-appointment-selected-store'] ?? 0).'" was not found, please start again.</span>']));
                    }
                    $is_virtual = false;
                    $kitchen_email = $row['kitchen_email'];
                }
                if (strpos($_SERVER['SERVER_NAME'] ?? '', defined('KITCHEN_DOMAIN_URL') ? KITCHEN_DOMAIN_URL : 'kitchens.Mysite.co.uk')===false) {
                    if(!defined('EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL')) {
                        die(json_encode(['is_error'=>1,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">The test_install bookings email constant must be defined.</span>']));
                    }
                    $kitchen_email = EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL;
                }
                //book it in the store manager outlook calendar, then if successful record it in the DB and send the emails. MS Graph API allows double booking on the same slot so we check here just before we make the booking
                $resp = GraphTheR::getUserCalendarEvents($kitchen_email, 0, $selected_date_obj->modify('+1 min')->format('Y-m-d H:i'), '+1 hour 58 mins');
                if ($resp['is_error']) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your booking could not be submitted2: '.htmlspecialchars($resp['msg']).'</span>']));
                } else if ($resp['data_count']) {
                    setcookie('ther-book-an-appointment-booking_form_error', json_encode(['selected_time_slot_already_taken'=>'It seems your selected time slot '.$cookies_stripped['ther-book-an-appointment-selected-date'].' has already been taken, please start again and select another.']), 0,'/');
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">It seems your selected time slot has already been taken, please <a href="/" class="fw-semibold text-decoration-underline">start again</a> and select another.</span>']));
                }
                if (!$is_virtual) {
                    $the_address = $the_address2 = (string)$row['addr_name_number'];
                    foreach(['addr_street','addr_town','addr_county','addr_postcode','addr_country'] as $key) {
                        if ($the_address && $row[$key]) $the_address.=', ';
                        $the_address .= (string)$row[$key];
                    }
                    foreach(['addr_street'] as $key) {
                        if ($the_address2 && $row[$key]) $the_address2.=', ';
                        $the_address2 .= (string)$row[$key];
                    }
                    $the_address_lat=$the_address_lng = '';
                    if ($the_address && strlen($the_address)>2) {
                        $resp = Bookings::handle_address_text_to_lat_lng_cache($the_address);
                        if (!$resp['is_error']) {
                            $the_address_lat=$resp['lat'];
                            $the_address_lng=$resp['lng'];
                        }
                    }
                }
                $booking_details='<ul><li>Select a service: <b>'.ucwords(str_replace('-',' ',$cookies_stripped['ther-book-an-appointment-service-type'])).'</b></li><li style="list-style:none;">&nbsp;</li><li>Contact details:<ul>';
                foreach (Bookings::ALL_FIELDS_STEP4 as $key) {
                    if ($cookies_stripped['ther-book-an-appointment-service-type'] == 'showroom-tour' && in_array($key, ['is_address_lookup', 'address_lookup_selected', 'address_manual_house_number_or_name', 'address_manual_line1', 'address_manual_line2', 'address_manual_town', 'address_manual_postcode', 'when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest', 'additional_information_about_your_project'])) {
                        continue;
                    }
                    if ($key == 'i_want_to_receive_kitchen_updates_offers') {
                        $label = 'I want to receive kitchen updates, offers and inspiration by email';
                        $val = ($post_stripped[$key] ?? 0) == 1 ? 'Yes' : 'No';
                    } else if ($key == 'is_address_lookup') {
                        $label = ucwords(str_replace('_',' ',$key));
                        $val = ($post_stripped[$key] ?? 0) == 1 ? 'Yes' : 'No';
                    } else {
                        $label = ucwords(str_replace('_',' ',$key));
                        $val = $post_stripped[$key] ?? '';
                    }
                    $booking_details.='<li style="line-height:25px;'.($key=='full_name' ? 'margin-top:4px;' : '').'">'.$label.': <b>'.$val.'</b></li>';
                }
                $booking_details.='</ul></li>';
                if (!$is_virtual)
                $booking_details.='<li style="list-style:none;">&nbsp;</li><li>Select a store: <b>'.$cookies_stripped['ther-book-an-appointment-selected-store'].'</b></li>';
                $booking_details.='<li style="list-style:none;">&nbsp;</li><li>Date & time: <b>'.$cookies_stripped['ther-book-an-appointment-selected-date'].'</b></li></ul>';
                $resp = GraphTheR::createUserCalendarEvent($kitchen_email, [
                    'subject'=>'Kitchens by Mysite Appointment',
                    'body'=>['contentType'=>'HTML', 'content'=>$booking_details],
                    'start'=>['dateTime'=>$selected_date_obj->format("Y-m-d H:i")],
                    'end'=>['dateTime'=>$selected_date_obj->modify('+2 hours')->format("Y-m-d H:i")],
                    'attendees'=>[['emailAddress'=>['address'=>$post_stripped['email'], 'name'=>$post_stripped['full_name']], 'type'=>'required']],
                ] + (!$is_virtual ? ['location'=>['displayName'=>'"'.$cookies_stripped['ther-book-an-appointment-selected-store'].'" - '.$the_address2, 'address'=>['street'=>$row['addr_street'], 'city'=>$row['addr_town'], 'state'=>$row['addr_county'], 'countryOrRegion'=>$row['addr_country'], 'postalCode'=>$row['addr_postcode']], 'coordinates'=>['latitude'=>$the_address_lat, 'longitude'=>$the_address_lng]]] : []));
                if ($resp['is_error'])
                die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Your booking could not be submitted3: '.htmlspecialchars($resp['msg']).'</span>']));

                $date_time_immutable_obj = new \DateTimeImmutable;
                $KitchensDatabase = new KitchensDatabase();
                //create a record of the booking in the DB
                $stmt = $KitchensDatabase->prepare('INSERT INTO ther_kitchen_appointment_requests (selected_service,'.implode(',',Bookings::ALL_FIELDS_STEP4).',selected_store,selected_date_time,date_created) VALUES (?,'.implode(',',array_map(function($v) {return '?';},Bookings::ALL_FIELDS_STEP4)).',?,?,?)');
                $arr=[ucwords(str_replace('-',' ',$cookies_stripped['ther-book-an-appointment-service-type']))];
                foreach (Bookings::ALL_FIELDS_STEP4 as $key)
                $arr[]=$post_stripped[$key] ?? ($key=='is_address_lookup' || $key=='i_want_to_receive_kitchen_updates_offers' ? 0 : '');
                $arr[]=!$is_virtual ? $cookies_stripped['ther-book-an-appointment-selected-store'] : null;
                $arr[]=$selected_date_obj->format("Y-m-d H:i:s");
                $arr[]=$date_time_immutable_obj->format('Y-m-d H:i:s');
                $stmt->execute($arr);
                if ($stmt->rowCount() == 0) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Inserting ther_kitchen_appointment_requests.</span>']));
                }
                $dbid = $KitchensDatabase->lastInsertId();
                $dbid_hashed = hash('sha256', DBID_HASHED_SALT.'-'.$dbid.'-'.date('Y-m-d'));
                $stmt = $KitchensDatabase->prepare('UPDATE ther_kitchen_appointment_requests SET id_hashed=? WHERE id=?');
                $stmt->execute([$dbid_hashed, $dbid]);
                if ($stmt->rowCount() == 0) {
                    die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Error Updating ther_kitchen_appointment_requests.</span>']));
                }

                //send 2 emails: to the store kitchen_email and the user
                foreach ([
                    ['id'=>'TO-STORE','subject'=>'Kitchens by Mysite Appointment Request','msg_html'=>"Dear Mysite Kitchens,<br>a new appointment request has been received, below are the details:<br>$booking_details<br><br>Best Wishes,<br>Mysite",'to_name'=>'Kitchens by Mysite','to_email'=>$kitchen_email],
                    ['id'=>'TO-USER','subject'=>'You\'re all booked in!','to_name'=>$post_stripped['full_name'],'to_email'=>$post_stripped['email']]
                    ] as $dets) {

                    $attentive_data = [
                        'type'=>'',
                        'user'=>[
                            'email'=>$dets['to_email']
                        ],
                        'properties'=>[]
                    ];
                    if ($dets['id'] == 'TO-STORE') {
                        $attentive_data['type'] = 'KITCHENS_BOOK_AN_APPOINTMENT_TOSTORE';
                        $attentive_data['properties']['booking-details'] = $booking_details;
                    } else {
                        if (!file_exists('inc/email_templates/book-an-appointment-confirmation-email-'.$cookies_stripped['ther-book-an-appointment-service-type'].'.php')) {
                            die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Failed to send the "'.$dets['id'].'" Email - the email template was not found.</span>']));
                        }
                        ob_start();
                        include_once 'inc/email_templates/book-an-appointment-confirmation-email-'.$cookies_stripped['ther-book-an-appointment-service-type'].'.php';
                        $dets['msg_html'] = ob_get_clean();
                        $site_url = sprintf(
                            "%s://%s",
                            ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') == 'https' ? 'https' : 'http',
                            $_SERVER['HTTP_HOST']
                        );
                        //THIS IS JUST FOR THE EMAIL EVIDENCE saved in /evidence/email
                        $dets['msg_html'] = str_replace(['{{ther_view_online_email_display}}', '{{ther_view_online_email_type}}','{{dbid_hashed}}', '{{ther_view_online_email_hash}}','{{site_url}}', '{{date-time}}'], ['', 1,$dbid_hashed, hash('sha256', VIEW_ONLINE_EMAIL_SALT.'-'.$dbid_hashed.'-'.date('Y-m')), $site_url, $selected_date_obj->format('D d M') .' at '.$selected_date_obj->format('ga')], $dets['msg_html']);

                        $attentive_data['type'] = 'KITCHENS_'.strtoupper(str_replace('-', '_', $cookies_stripped['ther-book-an-appointment-service-type'])).'_BOOKED';
                        $attentive_data['properties']['date-time'] = $selected_date_obj->format('D d M') .' at '.$selected_date_obj->format('ga');
                        $attentive_data['properties']['site-url'] = $site_url;
                        if ($cookies_stripped['ther-book-an-appointment-service-type'] == 'home-measure-service') {
                            $address = '';
                            if (($post_stripped['is_address_lookup'] ?? 2) == 1) {
                                $address = $post_stripped['address_lookup_selected'] ?? '';
                            } else if (($post_stripped['is_address_lookup'] ?? 2) == 0) {
                                $address = $post_stripped['address_manual_house_number_or_name'].', '.$post_stripped['address_manual_line1'].(($post_stripped['address_manual_line2'] ?? '')!='' ? ', '.$post_stripped['address_manual_line2'] : '').', '.$post_stripped['address_manual_town'].', '.$post_stripped['address_manual_postcode'];
                            }
                            //THIS IS JUST FOR THE EMAIL EVIDENCE saved in /evidence/email
                            $dets['msg_html'] = str_replace('{{home-measure-service-at}}', $address, $dets['msg_html']);
                            $attentive_data['properties']['service-address']=$address;
                        } else if ($cookies_stripped['ther-book-an-appointment-service-type'] == 'in-store-design-appointment' || $cookies_stripped['ther-book-an-appointment-service-type'] == 'showroom-tour') {
                            //THIS IS JUST FOR THE EMAIL EVIDENCE saved in /evidence/email
                            $dets['msg_html'] = str_replace(['{{in-store-appointment-at}}', '{{in-store-appointment-at-address}}', '{{view-on-google-maps-url}}', '{{view-on-google-maps-display}}'], [$cookies_stripped['ther-book-an-appointment-selected-store'], $the_address, $the_address_lat && $the_address_lng ? 'https://www.google.com/maps/search/?api=1&query='.$the_address_lat.','.$the_address_lng : '', $the_address_lat && $the_address_lng ? '' : 'display:none;'], $dets['msg_html']);
                            $attentive_data['properties']['store-name']=$cookies_stripped['ther-book-an-appointment-selected-store'];
                            $attentive_data['properties']['store-address']=$the_address;
                            $attentive_data['properties']['view-on-google-maps-url']=$the_address_lat && $the_address_lng ? 'https://www.google.com/maps/search/?api=1&query='.$the_address_lat.','.$the_address_lng : '';
                            $attentive_data['properties']['view-on-google-maps-display']=$the_address_lat && $the_address_lng ? '' : 'display:none;';
                        }
                    }
                    $resp=Attentive::send_email($attentive_data, [
                        'filename'=>'ther_kitchen_appointment_requests-'.$dets['id'].'_dbtableid-'.$dbid.'_'.substr($dbid_hashed,0,10).'_'. $date_time_immutable_obj->format('Y-m-d-H-i-s') .'.html',
                        'file_content'=>$dets['msg_html'],
                        'foreign_table_id'=>$dbid,
                        'email_type'=>'ther_kitchen_appointment_requests-'.$dets['id'],
                        'to_email'=>$dets['to_email'],
                        'subject'=>$dets['subject'],
                        'additional_information'=>'Selected service: '.ucwords(str_replace('-',' ',$cookies_stripped['ther-book-an-appointment-service-type'])).(!$is_virtual ? ', Store name: '.$cookies_stripped['ther-book-an-appointment-selected-store'] : '').', Selected Date & time: '.$cookies_stripped['ther-book-an-appointment-selected-date']
                    ]);
                    if ($resp['is_error']==1) {
                        die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Failed to send the "'.$dets['id'].'" Email - '. $resp['msg'].'.</span>']));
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
                        die(json_encode(['is_error'=>0,'is_warning'=>1, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span class="text-danger">Failed to send the EMAIL_SUBSCRIPTION for '. $post_stripped['email'].' - '.$httpcode.' - '.print_r($json, true).' - '.$error.'.</span>']));
                    }
                    curl_close($curl);
                }

                foreach (Bookings::ALL_FIELDS_STEP4 as $key)
                setcookie('ther-book-an-appointment-'.$key,$post_stripped[$key] ?? '', 0,'/');
                setcookie('ther-book-an-appointment-dbid_hashed', $dbid_hashed, 0,'/');
                setcookie('ther-book-an-appointment-step',5, 0,'/');
                setcookie('ther-book-an-appointment-step-hash',hash('sha256', NONCE_SALT.'-5-'.date('Y-m-d-H')), 0,'/');
                die(json_encode(['is_error'=>0,'is_warning'=>0, 'fields_with_error'=>$fields_with_error, 'msg'=>'<span style="color:green;">Information Submitted, you are being redirected...</span>']));
            break;
        }
    }

    public static function ther_all_stores_list_and_user_address_lat_lng() {
        $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
        if (!isset($post_stripped['the_user_input_address']) || !($post_stripped['the_page_num']=intval($post_stripped['the_page_num'] ?? 0)) || filter_var($post_stripped['the_page_num'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]])===false || (($post_stripped['nonce'] ?? '')!=hash('sha256', NONCE2_SALT.'-'.date('Y-m-d-H')) && ($post_stripped['nonce'] ?? '')!=hash('sha256', NONCE2_SALT.'-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
            die(json_encode(['ther_all_stores_list_ordered'=>['records_all'=>[]], 'the_user_input_address_lat_lng'=>['is_error'=>1, 'msg'=>'<span class="text-danger">Your session to Book an appointment has expired, please start again.</span>']]));
        }
        $the_user_input_address_lat_lng = '';
        if (strlen($post_stripped['the_user_input_address']) > 2) {
            $the_user_input_address_lat_lng = Bookings::handle_address_text_to_lat_lng_cache($post_stripped['the_user_input_address']);
        }
        $ther_all_stores_list_ordered=[];

        ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,`name`,page_id,latitude,longitude,addr_name_number,addr_postcode,addr_county,addr_town,addr_street,addr_country,mon_open,mon_close,tue_open,tue_close,wed_open,wed_close,thurs_open,thurs_close,fri_open,fri_close,sat_open,sat_close,sun_open,sun_close FROM store WHERE fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute();
        while (($row=$stmt->fetch())) {
            $the_address = (string)$row['addr_name_number'];
            foreach(['addr_street','addr_town','addr_county','addr_postcode','addr_country'] as $key) {
                if ($the_address && $row[$key]) $the_address.=', ';
                $the_address .= (string)$row[$key];
            }
            if (!$the_address || strlen($the_address)<=2) continue;
            $resp = Bookings::handle_address_text_to_lat_lng_cache($the_address);
            //some companies have invalid lat/lng stored in the DB hence we ignore them and only use one generated/cached by the gmap api
            // if ($row['latitude'] && $row['longitude']) {
            //     $resp = ['is_error'=>0, 'lat'=>$row['latitude'], 'lng'=>$row['longitude']];
            // } else if ($the_address) {
            // }
            $distance_in_m=0;
            if (!$resp['is_error']) {
                $todays_day_open=false;
                $i=0;
                while(!$todays_day_open && $i<7) {
                    $todays_week_day = strtolower(date('D',strtotime("+$i days")));
                    if ($todays_week_day=='thu') $todays_week_day='thurs';
                    $resp['open_hours_text']=$resp['open_hours_color']='';
                    if ($row[$todays_week_day.'_open'] && $row[$todays_week_day.'_close']) {
                        $now_time = date('H:i:s');
                        if ($now_time > $row[$todays_week_day.'_close']) {
                            $next_day_open=false;
                            $i++;
                            while(!$next_day_open) {
                                $next_week_day2 = date('D',strtotime("+$i days"));
                                $next_week_day = strtolower($next_week_day2);
                                if ($next_week_day=='thu') $next_week_day='thurs';
                                if ($row[$next_week_day.'_open'] && $row[$next_week_day.'_close']) {
                                    $resp['open_hours_color']='#B90D0D';
                                    $resp['open_hours_text']='<span class="text-danger">Closed</span>, opens on '."$next_week_day2 at ".date('ga', strtotime($row[$next_week_day.'_open']));
                                    $next_day_open=true;
                                }
                                $i++;
                            }
                        } else if ($now_time <= $row[$todays_week_day.'_close'] && $now_time >= $row[$todays_week_day.'_open']) {
                            $resp['open_hours_color']='#1D8634';
                            $resp['open_hours_text']='<span style="color:#1D8634;">Open now</span> until '.date('ga', strtotime($row[$todays_week_day.'_close']));
                        } else if ($now_time < $row[$todays_week_day.'_open']) {
                            $resp['open_hours_color']='#B90D0D';
                            $resp['open_hours_text']='<span class="text-danger">Closed</span>, opens today at '.date('ga', strtotime($row[$todays_week_day.'_open']));
                        }
                        $todays_day_open=true;
                    }
                    $i++;
                }
                $resp['page_url']='';
                if ($row['page_id']) {
                    $stmt2 = (new KitchensDatabase(PUBLIC_CMS_DBNAME))->prepare('SELECT page_url FROM page WHERE (dc_deleted=0 OR dc_deleted IS NULL) AND id=?');
                    $stmt2->execute([(int)$row['page_id']]);
                    $resp['page_url']=($row2=$stmt2->fetch()) ? $row2['page_url'] : '';
                }
                $resp['store_name']=$row['name'];
                $resp['distance_in_mi']=0;
                if ($the_user_input_address_lat_lng && !$the_user_input_address_lat_lng['is_error']) {
                    $distance_in_mi=Bookings::vincentyGreatCircleDistance($the_user_input_address_lat_lng['lat'], $the_user_input_address_lat_lng['lng'], $resp['lat'], $resp['lng']);
                    $distance_in_m = (string) round($distance_in_mi*Bookings::HOW_MANY_M_IS_1_MI);
                    $resp['distance_in_mi']=round($distance_in_mi,1);
                }
                $resp['the_address']='<h3 style="margin-top: 0px;margin-bottom:4px;color: #000;text-align: left;font-weight:600;">'.$row['name'].($the_user_input_address_lat_lng && !$the_user_input_address_lat_lng['is_error'] ? ' <i style="font-weight:400;font-size:70%;">'.$resp['distance_in_mi'].' mi</i>' : '').'</h3><div style="text-align: left;">'.$the_address.'</div>';
                $resp['the_address_clean']=$the_address;
            }
            if ($the_user_input_address_lat_lng && !$the_user_input_address_lat_lng['is_error']) {
                $i=0;
                $distance_in_m2 = $distance_in_m;
                while (array_key_exists($distance_in_m2, $ther_all_stores_list_ordered)) {
                    $distance_in_m2=$distance_in_m.'_'.$i;
                    $i++;
                }
                $distance_in_m = $distance_in_m2;
                $ther_all_stores_list_ordered[$distance_in_m]=$resp;
            } else $ther_all_stores_list_ordered[]=$resp;
        }
        if ($the_user_input_address_lat_lng && !$the_user_input_address_lat_lng['is_error']) {
            //the nearests 1st
            ksort($ther_all_stores_list_ordered,SORT_NUMERIC);
            $ther_all_stores_list_ordered = array_values($ther_all_stores_list_ordered);
        }
        die(json_encode(['ther_all_stores_list_ordered'=>['records_all'=>$ther_all_stores_list_ordered], 'the_user_input_address_lat_lng'=>$the_user_input_address_lat_lng]));
    }

    public static function ther_book_an_appointment_fetch_unavailable_time_slots() {
        usleep(600000); //0.6 seconds
        $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
        if (($post_stripped['the-date'] ?? '')=='' || ($_COOKIE['ther-book-an-appointment-service-type'] ?? '')=='' || (($hash=($post_stripped['nonce'] ?? '')) != hash('sha256', NONCE3_SALT.'-'.date('Y-m-d-H')) && $hash != hash('sha256', NONCE3_SALT.'-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
            die(json_encode(['is_error'=>1,'is_warning'=>0, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">Your session to Book an appointment has expired, please start again.</span>']));
        }
        if (strpos($_SERVER['SERVER_NAME'] ?? '', defined('KITCHEN_DOMAIN_URL') ? KITCHEN_DOMAIN_URL : 'kitchens.Mysite.co.uk')===false) {
            if(!defined('EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL')) {
                die(json_encode(['is_error'=>1,'is_warning'=>0, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">The test_install bookings email constant must be defined.</span>']));
            }
            $kitchen_email = EMAIL_FOR_BOOKINGS_ON_TEST_INSTALL;
        } else if ($_COOKIE['ther-book-an-appointment-service-type']=='virtual-design-appointment') {
            $kitchen_email = 'onlinekitchens@mysite.co.uk';
        } else {
            if (($_COOKIE['ther-book-an-appointment-selected-store'] ?? '')=='') {
                die(json_encode(['is_error'=>1,'is_warning'=>0, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">You have not selected a store.</span>']));
            }
            ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,kitchen_email FROM store WHERE `name`=? AND fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute([$_COOKIE['ther-book-an-appointment-selected-store']]);
            if (!($row=$stmt->fetch())) {
                die(json_encode(['is_error'=>1,'is_warning'=>0, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">Your store "'.htmlspecialchars($_COOKIE['ther-book-an-appointment-selected-store']).'" was not found, please start again.</span>']));
            }
            $kitchen_email = $row['kitchen_email'];
        }
        $selected_date_obj = \DateTimeImmutable::createFromFormat("d/m/Y H:i", $post_stripped['the-date']);
        if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            die(json_encode(['is_error'=>1,'is_warning'=>0, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">Your Selected Date was invalid, please start again.</span>']));
        }
        $start_from=0;
        $UserEvents = ['data_count'=>20];
        $unavailable_slots = [];
        while ($UserEvents['data_count']==20) {
            $UserEvents = GraphTheR::getUserCalendarEvents($kitchen_email, $start_from, $selected_date_obj->format('Y-m-d 00:00'), '+23hours 59mins');
            if ($UserEvents['is_error']) {
                die(json_encode(['is_error'=>0,'is_warning'=>1, 'unavailable_slots'=>[], 'msg'=>'<span class="text-danger">'.htmlspecialchars($UserEvents['msg']).'</span>']));
            }
            //foreach ($UserEvents['data']->getValue() as $item) {
            foreach ($UserEvents['data'] as $item) {
                // echo $item->getSubject().', '.$item->getLocation()->getDisplayName().', '.$item->getStart()->getDateTime().', '.$item->getEnd()->getDateTime()."<br>\n";
                $event_start = \DateTimeImmutable::createFromFormat("Y-m-d\TH:i:s.0000000", $item->getStart()->getDateTime())->format('Y-m-d H:i');
                $event_end = \DateTimeImmutable::createFromFormat("Y-m-d\TH:i:s.0000000", $item->getEnd()->getDateTime())->format('Y-m-d H:i');
                foreach (Bookings::CAL_EVENT_TIME_SLOTS as $timeslot_start) {
                    $timeslot_end = \DateTimeImmutable::createFromFormat('H:i', $timeslot_start)->modify('+1 hour 59 mins')->format('H:i');
                    $selected_date_timeslot_start = $selected_date_obj->format("Y-m-d $timeslot_start");
                    $selected_date_timeslot_end = $selected_date_obj->format("Y-m-d $timeslot_end");
                    if (($event_start >= $selected_date_timeslot_start && $event_start <= $selected_date_timeslot_end) || ($event_end > $selected_date_timeslot_start && $event_end <= $selected_date_timeslot_end) || ($event_start <= $selected_date_timeslot_start && $event_end >= $selected_date_timeslot_end)) {
                        if (!in_array($timeslot_start, $unavailable_slots))
                        $unavailable_slots[]=$timeslot_start;
                    }
                }
            }
            $start_from+=20;
        }
        if (count(Bookings::CAL_EVENT_TIME_SLOTS) == count($unavailable_slots)) {
            die(json_encode(['is_error'=>0,'is_warning'=>1, 'unavailable_slots'=>$unavailable_slots, 'msg'=>'<span class="text-danger">It seems in the meantime all slots have been taken here, please select another day.</span>']));
        }
        die(json_encode(['is_error'=>0,'is_warning'=>0, 'unavailable_slots'=>$unavailable_slots, 'msg'=>'<span style="color:green;">Now select available time slot.</span>']));
    }

    public static function ther_book_an_appointment_address_lookup() {
        usleep(600000); //0.6 seconds
        $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
        if (($post_stripped['q'] ?? '')=='' || (($hash=($post_stripped['nonce'] ?? '')) != hash('sha256', NONCE4_SALT.'-'.date('Y-m-d-H')) && $hash != hash('sha256', NONCE4_SALT.'-'.date('Y-m-d-H', strtotime('-1 hour'))))) {
            die('<div class="text-danger">Your session to Book an appointment has expired, please start again.</div>');
        }
        $items = [];
        ($stmt = (new KitchensDatabase(PAF_DBNAME))->prepare('SELECT display,posttown FROM paf WHERE postcode=? ORDER BY `sort`,building_no,building_name'))->execute([str_replace(' ','', $post_stripped['q'])]);
        while (($row=$stmt->fetch())) {
            $items[] = htmlspecialchars($row['display'].', '.$row['posttown'].', '.strtoupper($post_stripped['q']), ENT_QUOTES, 'UTF-8');
        }
        die('<ul><li>'.($items ? implode('</li><li>',$items) : 'Postcode not found.').'</li></ul>');
    }

    //Kept as a legacy, the Attentive service provides the "View online" functionality. If in the future we want to remove Attentive, this can be used as a fallback for the "View online" link in the email, so we keep it up to date with the same content as the email template. Currently it is only opened by the "View online" link of the email we store in /evidence/email.
    public static function ther_view_online_email() {
        $passes = false;
        for ($i=0;$i<=8;$i++)
        if ($_GET['ther_view_online_email_hash'] == hash('sha256', VIEW_ONLINE_EMAIL_SALT.'-'.$_GET['ther_view_online_email'].'-'.date('Y-m', strtotime('-'.$i.' months')))) {
            $passes = true;break;
        }
        if (!$passes)
        die('The email is no longer viewable online.');

        $msg_html = '';
        switch(($_GET['ther_view_online_email_type'] ?? null)) {
            case 1:
                ($stmt = (new KitchensDatabase())->prepare('SELECT LOWER(REPLACE(selected_service," ","-")) as selected_service, selected_date_time, is_address_lookup, address_lookup_selected, address_manual_house_number_or_name, address_manual_line1, address_manual_line2, address_manual_town, address_manual_postcode, selected_store FROM ther_kitchen_appointment_requests WHERE id_hashed=?'))->execute([$_GET['ther_view_online_email']]);
                if (!($row=$stmt->fetch())) {
                    die('The email was not found.');
                }
                if (!file_exists('inc/email_templates/book-an-appointment-confirmation-email-'.$row['selected_service'].'.php')) {
                    die('The email template was not found.');
                }
                ob_start();
                include_once 'inc/email_templates/book-an-appointment-confirmation-email-'.$row['selected_service'].'.php';
                $msg_html = ob_get_clean();
                $site_url = sprintf(
                    "%s://%s",
                    ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') == 'https' ? 'https' : 'http',
                    $_SERVER['HTTP_HOST']
                );
                $selected_date_obj = \DateTimeImmutable::createFromFormat("Y-m-d H:i:s", $row['selected_date_time']);
                if (($errors = \DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
                    die('Invalid selected_date_time.');
                }
                $msg_html = str_replace(['{{ther_view_online_email_display}}', '{{ther_view_online_email_type}}','{{dbid_hashed}}', '{{ther_view_online_email_hash}}','{{site_url}}', '{{date-time}}'], ['display:none;', '', '', '', $site_url, $selected_date_obj->format('D d M') .' at '.$selected_date_obj->format('ga')], $msg_html);
                if ($row['selected_service'] == 'home-measure-service') {
                    $address = '';
                    if (($row['is_address_lookup'] ?? 2) == 1) {
                        $address = $row['address_lookup_selected'] ?? '';
                    } else if (($row['is_address_lookup'] ?? 2) == 0) {
                        $address = $row['address_manual_house_number_or_name'].', '.$row['address_manual_line1'].(($row['address_manual_line2'] ?? '')!='' ? ', '.$row['address_manual_line2'] : '').', '.$row['address_manual_town'].', '.$row['address_manual_postcode'];
                    }
                    $msg_html = str_replace('{{home-measure-service-at}}', $address, $msg_html);
                } else if ($row['selected_service'] == 'in-store-design-appointment' || $row['selected_service'] == 'showroom-tour') {
                    ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,`name`,addr_name_number,addr_postcode,addr_county,addr_town,addr_street,addr_country FROM store WHERE `name`=? AND fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute([$row['selected_store']]);
                    if (!($row=$stmt->fetch())) {
                        die('Your store was not found.');
                    }
                    $the_address = (string)$row['addr_name_number'];
                    foreach(['addr_street','addr_town','addr_county','addr_postcode','addr_country'] as $key) {
                        if ($the_address && $row[$key]) $the_address.=', ';
                        $the_address .= (string)$row[$key];
                    }
                    $the_address_lat=$the_address_lng = '';
                    if ($the_address && strlen($the_address)>2) {
                        $resp = Bookings::handle_address_text_to_lat_lng_cache($the_address);
                        if (!$resp['is_error']) {
                            $the_address_lat=$resp['lat'];
                            $the_address_lng=$resp['lng'];
                        }
                    }
                    $msg_html = str_replace(['{{in-store-appointment-at}}', '{{in-store-appointment-at-address}}', '{{view-on-google-maps-url}}', '{{view-on-google-maps-display}}'], [$row['name'], $the_address, 'https://www.google.com/maps/search/?api=1&query='.$the_address_lat.','.$the_address_lng, $the_address_lat && $the_address_lng ? '' : 'display:none;'], $msg_html);
                }
            break;
            case 2:
                ($stmt = (new KitchensDatabase())->prepare('SELECT `name`, email, phone_number, postcode, share_details_about_your_project, i_want_to_receive_kitchen_updates_offers, `files`, urls FROM customer_plan WHERE id_hashed=?'))->execute([$_GET['ther_view_online_email']]);
                if (!($row=$stmt->fetch())) {
                    die('The email was not found.');
                }
                if (!file_exists('inc/email_templates/send-plan-confirmation-email.php')) {
                    die('The email template was not found.');
                }
                ob_start();
                include_once 'inc/email_templates/send-plan-confirmation-email.php';
                $msg_html = ob_get_clean();
                $site_url = sprintf(
                    "%s://%s",
                    ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') == 'https' ? 'https' : 'http',
                    $_SERVER['HTTP_HOST']
                );
                $plan_details = "Name: ".$row['name']."\nEmail address: ".$row['email']."\nPhone number: ".$row['phone_number']."\nPostcode: ".$row['postcode']."\nShare details about your project: ".$row['share_details_about_your_project']."\nI want to receive kitchen updates, offers and inspiration by email: ".(($row['i_want_to_receive_kitchen_updates_offers'] ?? 0)==1 ? 'Yes' : 'No').($row['files'] ? "\n\nFiles:\n".$row['files'] : '').($row['urls'] ? "\n\nURL links:\n".$row['urls'] : '');
                $msg_html = str_replace(['{{ther_view_online_email_display}}', '{{ther_view_online_email_type}}','{{dbid_hashed}}', '{{ther_view_online_email_hash}}','{{site_url}}','{{plan-details}}'], ['display:none;', '','', '', $site_url, nl2br($plan_details)], $msg_html);
            break;
        }
        die($msg_html);
    }
}