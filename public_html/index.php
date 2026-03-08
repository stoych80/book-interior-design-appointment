<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
header('Cache-Control: private, max-age=0, no-cache, no-store, must-revalidate');
require_once '../private/include/client/vendor/autoload.php'; //load all namespaces/classes as per the client composer.json
use TheR\DB\KitchensDatabase;
use TheR\Kitchens\Bookings;
require_once '../private/include/config.local.inc';

if (($step_submitted=($_POST['ther-book-an-appointment-step-submitted'] ?? ''))!='') {
    Bookings::ther_book_an_appointment_step_submitted($step_submitted);
}
if (($_POST['ther-all-stores-list-and-user-address-lat-lng'] ?? 0) == 1) {
    Bookings::ther_all_stores_list_and_user_address_lat_lng();
}
if (($_POST['ther-book-an-appointment-fetch-unavailable-time-slots'] ?? 0)==1) {
    Bookings::ther_book_an_appointment_fetch_unavailable_time_slots();
}
if (($_POST['ther-book-an-appointment-address_lookup'] ?? 0)==1) {
    Bookings::ther_book_an_appointment_address_lookup();
}
if (($_GET['ther_view_online_email'] ?? '') != '' && ($_GET['ther_view_online_email_hash'] ?? '') != '') {
    Bookings::ther_view_online_email();
}

$step = ($_COOKIE['ther-book-an-appointment-step'] ?? null) && in_array($_COOKIE['ther-book-an-appointment-step'],[2,3,4,5]) ? $_COOKIE['ther-book-an-appointment-step'] : 1;
$session_expired=false;
if ($step > 1) {
    if (($_GET['ther-book-an-appointment-next-step'] ?? 0)!=1) {
        $step = 1;
    } else if (($cookie_hash=($_COOKIE['ther-book-an-appointment-step-hash'] ?? '')) != hash('sha256', NONCE_SALT.'-'.$step.'-'.date('Y-m-d-H')) && $cookie_hash != hash('sha256', NONCE_SALT.'-'.$step.'-'.date('Y-m-d-H', strtotime('-1 hour')))) { //verify the hash, if expired it is step 1
        $session_expired=true;
        $step = 1;
    }
    if ($step==1) {
        setcookie('ther-book-an-appointment-step','', time()-7200,'/');
        setcookie('ther-book-an-appointment-step-hash','', time()-7200,'/');
        setcookie('ther-book-an-appointment-service-type','', time()-7200,'/');
        setcookie('ther-book-an-appointment-dbid_hashed', '', time()-7200,'/');
        setcookie('ther-book-an-appointment-booking_form_error', '', time()-7200,'/');
        foreach (Bookings::ALL_FIELDS_STEP4 as $key)
        setcookie('ther-book-an-appointment-'.$key,'', time()-7200,'/');
        setcookie('ther-book-an-appointment-selected-store','', time()-7200,'/');
        setcookie('ther-book-an-appointment-selected-date','', time()-7200,'/');
        if (($_GET['referer_internal'] ?? '')!='store-finder') {
            setcookie('ther-pre-selected-postcode','', time()-7200,'/');
            setcookie('ther-pre-selected-store','', time()-7200,'/');
        }
    } else {
        $is_online_appointment = ($_COOKIE['ther-book-an-appointment-service-type'] ?? '')=='virtual-design-appointment';
    }
}
switch($step) {
    case 1:$subtitle = 'Book a free appointment';break;
    case 2:$subtitle = 'Find your nearest showroom';break;
    case 3:$subtitle = 'Pick a date & time';break;
    case 4:$subtitle = 'Your details';break;
    case 5:$subtitle = 'You\'re all booked in!';break;
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/before_html.inc';
?>
<!doctype html>
<html lang="en">
<head>
    <title>Book an Appointment | Kitchens by Mysite</title>
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'html_head.inc'; ?>
    <?php if ($step==1) { ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />
    <?php } ?>
    <?php if ($step==2) { ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?=Bookings::GMAP_API_KEY;?>&loading=async&callback=ther_book_an_appointment_initMap&libraries=marker&v=weekly" async></script>
    <?php } ?>
    <?php if ($step==3) { ?>
    <link rel="stylesheet" type="text/css" href="/book-an-appointment/jquery-datetimepicker/build/jquery.datetimepicker.min.css"/>
    <script src="/book-an-appointment/jquery-datetimepicker/build/jquery.datetimepicker.full.min.js"></script>
    <?php }
    if (in_array($step,[1,2,3,4])) { $ver = [1=>'1.0.0', 2=>'1.0.0', 3=>'1.0.0', 4=>'1.0.0']; ?>
    <link type="text/css" rel="stylesheet" href="/assets/css/booking-step-<?=$step;?>.css?ver=<?=$ver[$step];?>">
    <?php } ?>
    <link type="text/css" rel="stylesheet" href="/assets/css/booking-step-all.css?ver=1.0.0">
    <?php
    $gtm_event = '';
    if ($step==1) {
        $gtm_event = 'view_booking_form';
    } else if ($step==2) {
        $gtm_event = 'enter_postcode';
    } else if ($step==3) {
        $gtm_event = 'select_pickup_slot';
    } else if ($step==4) {
        $gtm_event = 'your_details';
    } else if ($step==5) {
        $gtm_event = 'submit_booking_form';
    }
    ?>
    <script>
        //https://developers.google.com/tag-platform/tag-manager/datalayer
        window.dataLayer = window.dataLayer || [];
        const width = (window.innerWidth > 0) ? window.innerWidth : screen.width;
        let device_type;
        if (width>=992) {
            device_type = 'desktop';
        } else if (width>=576) {
            device_type = 'tablet';
        } else {
            device_type = 'mobile';
        }
        dataLayer.push({
            'event': '<?=$gtm_event;?>',
            'pagePath': 'https://www.googleanalytics.dev/book_an_appointment',
            'pageTitle': 'Book an Appointment | Kitchens by Mysite - <?=str_replace("'", "\'", $subtitle);?>',
            'device_type': device_type,
            'OS_version': '<?=$_SERVER['HTTP_USER_AGENT'] ?? '';?>',
            'form_page_num': '<?=$step;?>',
            'dbid_hashed': '<?=$step == 5 ? $_COOKIE['ther-book-an-appointment-dbid_hashed'] : '';?>',
            'user_type': 'visitor',
            'fields_submitted':{'service_name':'<?=$step>1 && isset($_COOKIE['ther-book-an-appointment-service-type']) ? $_COOKIE['ther-book-an-appointment-service-type'] : '';?>','store_location':'<?=$step>1 && isset($_COOKIE['ther-book-an-appointment-selected-store']) ? str_replace("'", "\'", $_COOKIE['ther-book-an-appointment-selected-store']) : '';?>','appointment_date_timestamp':<?=time();?>,'booking_date':'<?=$step>1 && isset($_COOKIE['ther-book-an-appointment-selected-date']) ? $_COOKIE['ther-book-an-appointment-selected-date'] : '';?>', 'budget_range':'<?=$step == 5 && isset($_COOKIE['ther-book-an-appointment-how_much_are_you_looking_to_invest']) ? $_COOKIE['ther-book-an-appointment-how_much_are_you_looking_to_invest'] : '';?>', 'project_timeline':'<?=$step == 5 && isset($_COOKIE['ther-book-an-appointment-when_are_you_looking_to_change_your_kitchen']) ? $_COOKIE['ther-book-an-appointment-when_are_you_looking_to_change_your_kitchen'] : '';?>', 'marketing_opt_in':'<?=$step == 5 && ($_COOKIE['ther-book-an-appointment-i_want_to_receive_kitchen_updates_offers'] ?? 0)==1 ? $_COOKIE['ther-book-an-appointment-i_want_to_receive_kitchen_updates_offers'] : '';?>'},
            'booking_form_error':<?=$step==5 && !empty($_COOKIE['ther-book-an-appointment-booking_form_error']) ? $_COOKIE['ther-book-an-appointment-booking_form_error'] : '{}';?>
        });
    </script>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0], j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f); })(window,document,'script','dataLayer','<?=Bookings::GTM_CONTAINER_KEY;?>');</script>
    <!-- End Google Tag Manager -->
    <script>
    jQuery(async ($)=>{
        <?php if ($session_expired) { ?>
        $("<div></div>").html('Your session to Book an appointment has expired, please start again.').dialog({
            title: 'Session Expired',
            modal: true,
            width:$(window).width() < 610 ? $(window).width()-40 : 600,
            buttons: {
                Ok: function() {$(this).dialog('close');}
            }
        });
        <?php }
        if (in_array($step,[1,2,3,4])) { $ver = [1=>'1.0.0', 2=>'1.0.0', 3=>'1.0.0', 4=>'1.0.0']; ?>
            const module = await import("./assets/js/module-step-<?=$step;?>.js?ver=<?=$ver[$step];?>");
            module.btn_submit_to_nextstep_click_event('<?=hash('sha256', NONCE_SALT.'-'.$step.'-'.date('Y-m-d'.($step>1 ? '-H' : '')));?>'<?=$step==4 ? ",'".json_encode(Bookings::ALL_FIELDS_STEP4)."'" : '';?>); //this function should be always present in the step module js file
        <?php
        }
        if ($step==2) { ?>
            module.ther_book_an_appointment_use_my_location_click_event();
            module.ther_load_more_stores_button_click_event();
            module.ther_setup_stores_search_click_events(<?=($_COOKIE['ther-pre-selected-postcode'] ?? '') != '' ? 'true' : 'false';?>, '<?=hash('sha256', NONCE2_SALT.'-'.date('Y-m-d-H'));?>');
        <?php } else if ($step==3) { ?>
            module.ther_setup_calendar_fetch(<?=count(Bookings::CAL_EVENT_TIME_SLOTS);?>, '<?=hash('sha256', NONCE3_SALT.'-'.date('Y-m-d-H'));?>');
        <?php } else if ($step==4) { ?>
            <?php if (in_array($_COOKIE['ther-book-an-appointment-service-type'], ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment'])) { ?>
            module.ther_setup_address_click_events('<?=hash('sha256', NONCE4_SALT.'-'.date('Y-m-d-H'));?>');
            <?php } ?>
            module.ther_setup_other_htmlinputs_events();
        <?php } ?>
    });
    <?php if ($step==2) { ?>
    //this function must be accessible in the global scope as it is the callback of the external google maps script.
    function ther_book_an_appointment_initMap(ther_all_stores_list_ordered=null, the_user_input_address_lat_lng=null, generate_list_or_map='list') {
        if (!ther_all_stores_list_ordered) {
            return;
        }
        let map, bounds;
        if (generate_list_or_map == 'map') {
            const uk = {lat:54.1220107, lng:-4.7508406};
            map = new google.maps.Map(document.getElementById('mapp'), {
                zoom:6,
                center: uk,
                mapId: "ther-book-an-appointment-stores-map"
            });
            map.setMapTypeId(google.maps.MapTypeId.ROADMAP);
            map.setCenter(uk);

            bounds = new google.maps.LatLngBounds();
            if (the_user_input_address_lat_lng) {
                ther_book_an_appointment_addMarker({lat:the_user_input_address_lat_lng.lat, lng:the_user_input_address_lat_lng.lng}, map, 'Your Location', the_user_input_address_lat_lng.the_address,true);
                bounds.extend({lat:the_user_input_address_lat_lng.lat, lng:the_user_input_address_lat_lng.lng});
            }
        }
        let list_of_stores_left_hand_side_of_the_map_html='', current_page_indexes=[], is_current_page_index;
        let start_from = (Number(document.getElementById('the_page_num').value)-1)*<?=Bookings::RECORDS_PER_PAGE_STEP2;?>;
        if (generate_list_or_map == 'list' && start_from==0)
        document.getElementById('ther_all_stores_list_html').innerHTML='';
        for (let i=start_from;i<start_from+<?=Bookings::RECORDS_PER_PAGE_STEP2;?> && i<ther_all_stores_list_ordered.records_all.length;i++) {
            current_page_indexes.push(i);
        }
        for (let i in ther_all_stores_list_ordered.records_all) {
            if (!ther_all_stores_list_ordered.records_all[i].is_error) {
                is_current_page_index=false;
                if (the_user_input_address_lat_lng)
                is_current_page_index=current_page_indexes.includes(Number(i));
                if (generate_list_or_map == 'map') {
                    ther_book_an_appointment_addMarker({lat:ther_all_stores_list_ordered.records_all[i].lat, lng:ther_all_stores_list_ordered.records_all[i].lng}, map, ther_all_stores_list_ordered.records_all[i].store_name, ther_all_stores_list_ordered.records_all[i].the_address+'<button type="button" ther-book-an-appointment-selected-store="'+ther_all_stores_list_ordered.records_all[i].store_name+'" class="btn btn-primary btn-lg active mt-3 ther-book-an-appointment-storebutton" style="max-width:130px;max-height:40px;">Select store</button>',false, is_current_page_index);
                    if (!the_user_input_address_lat_lng || is_current_page_index)
                    bounds.extend({lat:ther_all_stores_list_ordered.records_all[i].lat, lng:ther_all_stores_list_ordered.records_all[i].lng});
                }
                //populate the list of stores on the left hand side of the map
                if (generate_list_or_map == 'list' && the_user_input_address_lat_lng && is_current_page_index)
                list_of_stores_left_hand_side_of_the_map_html+='<div class="mb-4 p-4" style="border-radius:14px;box-shadow:1px 3px 12px hsl(0deg 0% 0% / 0.13);<?=($_COOKIE['ther-pre-selected-store'] ?? '') != '' ? "'+(ther_all_stores_list_ordered.records_all[i].store_name=='".str_replace("'","\'",$_COOKIE['ther-pre-selected-store'])."' ? 'background:aliceblue;' : '')+'" : '';?>">\
                <div class="row">\
                    <div class="col-12"><h3 class="mt-0 mb-3 fw-semibold">'+ther_all_stores_list_ordered.records_all[i].store_name+'</h3></div>\
                    <div class="col-12 fs-5">'+ther_all_stores_list_ordered.records_all[i].the_address_clean+'</div>\
                    <div class="col-12 mt-4"><div class="row gy-4"><div class="col-sm-8"><div class="mb-2"><svg class="me-2" width="15" height="17" viewBox="0 0 15 17" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.6 7.3C13.6 11.8 7.3 16 7.3 16C7.3 16 1 11.8 1 7.3C1 5.62914 1.66375 4.02671 2.84523 2.84523C4.02671 1.66375 5.62914 1 7.3 1C8.97086 1 10.5733 1.66375 11.7548 2.84523C12.9363 4.02671 13.6 5.62914 13.6 7.3Z" stroke="#222222" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M7.30078 8.7998C8.12921 8.7998 8.80078 8.12823 8.80078 7.2998C8.80078 6.47138 8.12921 5.7998 7.30078 5.7998C6.47235 5.7998 5.80078 6.47138 5.80078 7.2998C5.80078 8.12823 6.47235 8.7998 7.30078 8.7998Z" fill="#222222" stroke="#222222" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg> '+ther_all_stores_list_ordered.records_all[i].distance_in_mi+' miles away</div><div><svg class="align-text-bottom me-2" width="15" height="15" viewBox="0 0 8 8" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="4" cy="4" r="4" fill="'+ther_all_stores_list_ordered.records_all[i].open_hours_color+'"/></svg> '+ther_all_stores_list_ordered.records_all[i].open_hours_text+'</div></div><div class="col-sm-4 text-sm-end"><button type="button" ther-book-an-appointment-selected-store="'+ther_all_stores_list_ordered.records_all[i].store_name+'" class="btn btn-primary btn-lg active ther-book-an-appointment-storebutton">Select store</button>'+(ther_all_stores_list_ordered.records_all[i].page_url ? '<div style="font-size:16px;font-weight:600;color:#2D2F8B;"><a href="/'+ther_all_stores_list_ordered.records_all[i].page_url+'" target="_blank"><span style="cursor:pointer;">Store Details <svg width="22" height="22" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.47206 5.52827C4.21171 5.26792 3.7896 5.26792 3.52925 5.52827C3.2689 5.78862 3.2689 6.21073 3.52925 6.47108L7.52925 10.4711C7.7896 10.7314 8.21171 10.7314 8.47206 10.4711L12.4721 6.47108C12.7324 6.21073 12.7324 5.78862 12.4721 5.52827C12.2117 5.26792 11.7896 5.26792 11.5292 5.52827L8.00065 9.05687L4.47206 5.52827Z" fill="#280071"/></svg></span></a></div>' : '')+'</div></div></div>\
                </div></div>';
            } else {
                jQuery("<div></div>").html(ther_all_stores_list_ordered.records_all[i].msg).dialog({
                    modal: true,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {
                        Ok: function() {$(this).dialog('close');}
                    }
                });
                break;
            }
        }
        if (generate_list_or_map == 'list') {
            document.getElementById('ther_all_stores_list_html').innerHTML+=list_of_stores_left_hand_side_of_the_map_html;
            document.getElementById('ther-load-more-stores-button').innerHTML='Load more stores';
            //enable the button again if there are more records to load
            if (start_from+<?=Bookings::RECORDS_PER_PAGE_STEP2;?> < ther_all_stores_list_ordered.records_all.length)
                document.getElementById('ther-load-more-stores-button').disabled=false;
        } else if (generate_list_or_map == 'map') {
            map.setCenter(bounds.getCenter());
            map.fitBounds(bounds);
        }
    }
    let prev_infowindow;
    const ther_book_an_appointment_addMarker = (location, map, title, tooltip_text, is_theuser_pin=false, is_store_on_a_current_page_pin=false)=>{
        // A marker with a custom glyph.
        const the_glyph=document.createElement(is_theuser_pin ? 'div' : 'img');
        if (is_theuser_pin) {
            the_glyph.innerHTML = 'You';
            the_glyph.style.fontSize = '16px';
            the_glyph.style.fontWeight = '600';
        } else {
            the_glyph.src = "/assets/img/svgs/range_map_pin_middle_dot.svg";
        }
        const pin = new google.maps.marker.PinElement({
            background: "#FFF",
            borderColor: "#222222",
            glyphColor: "#EC7224",
            glyph: the_glyph,
            scale: is_theuser_pin ? 1.7 : (is_store_on_a_current_page_pin ? 1.3 : 1.1)
        });
        const marker = new google.maps.marker.AdvancedMarkerElement({
            map,
            position: location,
            title: title,gmpClickable: true,
            content: pin,
            zIndex:is_theuser_pin ? 999 : (is_store_on_a_current_page_pin ? 99 : 9)
        });
        const infowindow = new google.maps.InfoWindow({maxWidth: 200});
        google.maps.event.addListener(marker, 'click', function() {
            if (prev_infowindow) {
                prev_infowindow.close();
            }
            prev_infowindow = infowindow;
            infowindow.setContent(tooltip_text);
            infowindow.open(map,marker);
            google.maps.event.addListener(map, 'click', function() {
                infowindow.close();
            });
        });
    }
    <?php } ?>
    </script>
</head>
<body class="cms-page-view ther-browser-<?=Bookings::get_browser_name();?>">
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?=Bookings::GTM_CONTAINER_KEY;?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_header.inc'; ?>
<main id="maincontent" class="page-main">
<div class="container text-center">
    <?php if ($step>1) { ?>
    <div class="row ther-book-an-appointment-topnav mt-4 mt-sm-5">
        <div class="col<?=!$is_online_appointment ? ' d-none d-sm-block' : '';?>"></div>
        <?php if (!$is_online_appointment) { ?>
        <div class="col-3 col-sm-2 p-0 px-sm-2">
            <?php if ($step>2) { ?>
                <?=Bookings::COMPLETE_NAV_ICON_SVG;?>
            <?php } else { ?>
                <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.8335" cy="12" r="12" fill="#333333"/><path d="M13.2041 16C13.1241 16 13.0561 15.976 13.0001 15.928C12.9521 15.872 12.9281 15.804 12.9281 15.724V9.004L10.9361 10.54C10.8721 10.588 10.8041 10.608 10.7321 10.6C10.6601 10.592 10.6001 10.556 10.5521 10.492L10.2401 10.096C10.1921 10.024 10.1721 9.952 10.1801 9.88C10.1961 9.808 10.2361 9.748 10.3001 9.7L12.9161 7.684C12.9721 7.644 13.0241 7.62 13.0721 7.612C13.1201 7.604 13.1721 7.6 13.2281 7.6H13.8401C13.9201 7.6 13.9841 7.628 14.0321 7.684C14.0801 7.732 14.1041 7.796 14.1041 7.876V15.724C14.1041 15.804 14.0801 15.872 14.0321 15.928C13.9841 15.976 13.9201 16 13.8401 16H13.2041Z" fill="white"/></svg>
            <?php } ?>
            <div class="fs-5 mt-2">Find a store</div>
        </div>
        <div class="col-1 p-0 d-none d-sm-block"><svg width="30" height="2" viewBox="0 0 30 2" fill="none" xmlns="http://www.w3.org/2000/svg"><line y1="1" x2="30" y2="1" stroke="#E6E6E6"/></svg></div>
        <div class="col p-0 d-sm-none"><svg class="align-bottom" width="30" height="2" viewBox="0 0 30 2" fill="none" xmlns="http://www.w3.org/2000/svg"><line y1="1" x2="30" y2="1" stroke="#E6E6E6"/></svg></div>
        <?php } ?>
        <div class="col-3 col-sm-2 p-0 px-sm-2">
            <?php if ($step>3) { ?>
                <?=Bookings::COMPLETE_NAV_ICON_SVG;?>
            <?php } else if ($step==3) {
                if ($is_online_appointment) { ?>
                    <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.8335" cy="12" r="12" fill="#333333"/><path d="M13.2041 16C13.1241 16 13.0561 15.976 13.0001 15.928C12.9521 15.872 12.9281 15.804 12.9281 15.724V9.004L10.9361 10.54C10.8721 10.588 10.8041 10.608 10.7321 10.6C10.6601 10.592 10.6001 10.556 10.5521 10.492L10.2401 10.096C10.1921 10.024 10.1721 9.952 10.1801 9.88C10.1961 9.808 10.2361 9.748 10.3001 9.7L12.9161 7.684C12.9721 7.644 13.0241 7.62 13.0721 7.612C13.1201 7.604 13.1721 7.6 13.2281 7.6H13.8401C13.9201 7.6 13.9841 7.628 14.0321 7.684C14.0801 7.732 14.1041 7.796 14.1041 7.876V15.724C14.1041 15.804 14.0801 15.872 14.0321 15.928C13.9841 15.976 13.9201 16 13.8401 16H13.2041Z" fill="white"/></svg>
                <?php } else { ?>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="12" fill="#333333"/><path d="M8.96752 16C8.88752 16 8.81952 15.976 8.76352 15.928C8.71552 15.872 8.69152 15.804 8.69152 15.724V15.34C8.69152 15.268 8.71152 15.188 8.75152 15.1C8.79152 15.012 8.87152 14.916 8.99152 14.812L11.5355 12.268C11.9435 11.924 12.2635 11.632 12.4955 11.392C12.7355 11.144 12.9035 10.908 12.9995 10.684C13.1035 10.46 13.1555 10.228 13.1555 9.988C13.1555 9.532 13.0275 9.172 12.7715 8.908C12.5155 8.636 12.1355 8.5 11.6315 8.5C11.3115 8.5 11.0355 8.568 10.8035 8.704C10.5715 8.832 10.3875 9.012 10.2515 9.244C10.1235 9.468 10.0395 9.724 9.99952 10.012C9.98352 10.116 9.93952 10.188 9.86752 10.228C9.80352 10.268 9.74352 10.288 9.68752 10.288H9.06352C8.99152 10.288 8.93152 10.268 8.88352 10.228C8.83552 10.18 8.81152 10.124 8.81152 10.06C8.81952 9.756 8.88352 9.452 9.00352 9.148C9.12352 8.836 9.29952 8.556 9.53152 8.308C9.77152 8.06 10.0635 7.86 10.4075 7.708C10.7595 7.548 11.1675 7.468 11.6315 7.468C12.2635 7.468 12.7795 7.584 13.1795 7.816C13.5875 8.04 13.8875 8.34 14.0795 8.716C14.2715 9.092 14.3675 9.504 14.3675 9.952C14.3675 10.304 14.3075 10.628 14.1875 10.924C14.0675 11.212 13.8915 11.496 13.6595 11.776C13.4355 12.048 13.1555 12.328 12.8195 12.616L10.5155 14.956H14.2595C14.3475 14.956 14.4155 14.98 14.4635 15.028C14.5195 15.076 14.5475 15.144 14.5475 15.232V15.724C14.5475 15.804 14.5195 15.872 14.4635 15.928C14.4155 15.976 14.3475 16 14.2595 16H8.96752Z" fill="white"/></svg>
                <?php } ?>
            <?php } else if (!$is_online_appointment) { ?>
                <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.167" cy="12" r="11.5" stroke="#E6E6E6"/><path d="M9.13451 16C9.05451 16 8.98651 15.976 8.93051 15.928C8.88251 15.872 8.85851 15.804 8.85851 15.724V15.34C8.85851 15.268 8.87851 15.188 8.91851 15.1C8.95851 15.012 9.03851 14.916 9.15851 14.812L11.7025 12.268C12.1105 11.924 12.4305 11.632 12.6625 11.392C12.9025 11.144 13.0705 10.908 13.1665 10.684C13.2705 10.46 13.3225 10.228 13.3225 9.988C13.3225 9.532 13.1945 9.172 12.9385 8.908C12.6825 8.636 12.3025 8.5 11.7985 8.5C11.4785 8.5 11.2025 8.568 10.9705 8.704C10.7385 8.832 10.5545 9.012 10.4185 9.244C10.2905 9.468 10.2065 9.724 10.1665 10.012C10.1505 10.116 10.1065 10.188 10.0345 10.228C9.97051 10.268 9.91051 10.288 9.85451 10.288H9.23051C9.15851 10.288 9.09851 10.268 9.05051 10.228C9.00251 10.18 8.97851 10.124 8.97851 10.06C8.98651 9.756 9.05051 9.452 9.17051 9.148C9.29051 8.836 9.46651 8.556 9.69851 8.308C9.93851 8.06 10.2305 7.86 10.5745 7.708C10.9265 7.548 11.3345 7.468 11.7985 7.468C12.4305 7.468 12.9465 7.584 13.3465 7.816C13.7545 8.04 14.0545 8.34 14.2465 8.716C14.4385 9.092 14.5345 9.504 14.5345 9.952C14.5345 10.304 14.4745 10.628 14.3545 10.924C14.2345 11.212 14.0585 11.496 13.8265 11.776C13.6025 12.048 13.3225 12.328 12.9865 12.616L10.6825 14.956H14.4265C14.5145 14.956 14.5825 14.98 14.6305 15.028C14.6865 15.076 14.7145 15.144 14.7145 15.232V15.724C14.7145 15.804 14.6865 15.872 14.6305 15.928C14.5825 15.976 14.5145 16 14.4265 16H9.13451Z" fill="#333333"/></svg>
            <?php } ?>
            <div class="fs-5 mt-2">Date & time</div>
        </div>
        <div class="col-1 p-0 d-none d-sm-block"><svg width="30" height="2" viewBox="0 0 30 2" fill="none" xmlns="http://www.w3.org/2000/svg"><line y1="1" x2="30" y2="1" stroke="#E6E6E6"/></svg></div>
        <div class="col p-0 d-sm-none"><svg class="align-bottom" width="30" height="2" viewBox="0 0 30 2" fill="none" xmlns="http://www.w3.org/2000/svg"><line y1="1" x2="30" y2="1" stroke="#E6E6E6"/></svg></div>
        <div class="col-3 col-sm-2 p-0 px-sm-2">
            <?php if ($step>4) { ?>
                <?=Bookings::COMPLETE_NAV_ICON_SVG;?>
            <?php } else if ($step==4) { ?>
                <?php if ($is_online_appointment) { ?>
                    <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.167" cy="12" r="12" fill="#333333"/><path d="M9.13451 16C9.05451 16 8.98651 15.976 8.93051 15.928C8.88251 15.872 8.85851 15.804 8.85851 15.724V15.34C8.85851 15.268 8.87851 15.188 8.91851 15.1C8.95851 15.012 9.03851 14.916 9.15851 14.812L11.7025 12.268C12.1105 11.924 12.4305 11.632 12.6625 11.392C12.9025 11.144 13.0705 10.908 13.1665 10.684C13.2705 10.46 13.3225 10.228 13.3225 9.988C13.3225 9.532 13.1945 9.172 12.9385 8.908C12.6825 8.636 12.3025 8.5 11.7985 8.5C11.4785 8.5 11.2025 8.568 10.9705 8.704C10.7385 8.832 10.5545 9.012 10.4185 9.244C10.2905 9.468 10.2065 9.724 10.1665 10.012C10.1505 10.116 10.1065 10.188 10.0345 10.228C9.97051 10.268 9.91051 10.288 9.85451 10.288H9.23051C9.15851 10.288 9.09851 10.268 9.05051 10.228C9.00251 10.18 8.97851 10.124 8.97851 10.06C8.98651 9.756 9.05051 9.452 9.17051 9.148C9.29051 8.836 9.46651 8.556 9.69851 8.308C9.93851 8.06 10.2305 7.86 10.5745 7.708C10.9265 7.548 11.3345 7.468 11.7985 7.468C12.4305 7.468 12.9465 7.584 13.3465 7.816C13.7545 8.04 14.0545 8.34 14.2465 8.716C14.4385 9.092 14.5345 9.504 14.5345 9.952C14.5345 10.304 14.4745 10.628 14.3545 10.924C14.2345 11.212 14.0585 11.496 13.8265 11.776C13.6025 12.048 13.3225 12.328 12.9865 12.616L10.6825 14.956H14.4265C14.5145 14.956 14.5825 14.98 14.6305 15.028C14.6865 15.076 14.7145 15.144 14.7145 15.232V15.724C14.7145 15.804 14.6865 15.872 14.6305 15.928C14.5825 15.976 14.5145 16 14.4265 16H9.13451Z" fill="white"/></svg>
                <?php } else { ?>
                    <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.332" cy="12" r="12" fill="#333333"/><path d="M11.9295 16.12C11.4255 16.12 10.9855 16.06 10.6095 15.94C10.2335 15.812 9.91752 15.644 9.66152 15.436C9.40552 15.228 9.20952 15 9.07352 14.752C8.94552 14.504 8.87752 14.248 8.86952 13.984C8.86952 13.912 8.89352 13.856 8.94152 13.816C8.98952 13.776 9.04952 13.756 9.12152 13.756H9.70952C9.78152 13.756 9.84552 13.772 9.90152 13.804C9.95752 13.836 10.0055 13.904 10.0455 14.008C10.1255 14.296 10.2615 14.52 10.4535 14.68C10.6535 14.84 10.8815 14.952 11.1375 15.016C11.4015 15.072 11.6655 15.1 11.9295 15.1C12.4815 15.1 12.9295 14.968 13.2735 14.704C13.6175 14.44 13.7895 14.052 13.7895 13.54C13.7895 13.02 13.6335 12.648 13.3215 12.424C13.0095 12.2 12.5775 12.088 12.0255 12.088H10.8855C10.8055 12.088 10.7375 12.064 10.6815 12.016C10.6335 11.968 10.6095 11.9 10.6095 11.812V11.488C10.6095 11.416 10.6215 11.356 10.6455 11.308C10.6775 11.252 10.7095 11.204 10.7415 11.164L13.0695 8.62H9.52952C9.44952 8.62 9.38152 8.596 9.32552 8.548C9.27752 8.5 9.25352 8.432 9.25352 8.344V7.888C9.25352 7.8 9.27752 7.732 9.32552 7.684C9.38152 7.628 9.44952 7.6 9.52952 7.6H14.3175C14.4055 7.6 14.4735 7.628 14.5215 7.684C14.5775 7.732 14.6055 7.8 14.6055 7.888V8.32C14.6055 8.376 14.5895 8.428 14.5575 8.476C14.5335 8.516 14.5055 8.556 14.4735 8.596L12.1575 11.176L12.3495 11.188C12.8775 11.204 13.3375 11.3 13.7295 11.476C14.1295 11.652 14.4375 11.916 14.6535 12.268C14.8775 12.612 14.9895 13.048 14.9895 13.576C14.9895 14.112 14.8575 14.572 14.5935 14.956C14.3295 15.332 13.9655 15.62 13.5015 15.82C13.0375 16.02 12.5135 16.12 11.9295 16.12Z" fill="white"/></svg>
                <?php } ?>
            <?php } else { ?>
                <?php if ($is_online_appointment) { ?>
                    <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.167" cy="12" r="11.5" stroke="#E6E6E6"/><path d="M9.13451 16C9.05451 16 8.98651 15.976 8.93051 15.928C8.88251 15.872 8.85851 15.804 8.85851 15.724V15.34C8.85851 15.268 8.87851 15.188 8.91851 15.1C8.95851 15.012 9.03851 14.916 9.15851 14.812L11.7025 12.268C12.1105 11.924 12.4305 11.632 12.6625 11.392C12.9025 11.144 13.0705 10.908 13.1665 10.684C13.2705 10.46 13.3225 10.228 13.3225 9.988C13.3225 9.532 13.1945 9.172 12.9385 8.908C12.6825 8.636 12.3025 8.5 11.7985 8.5C11.4785 8.5 11.2025 8.568 10.9705 8.704C10.7385 8.832 10.5545 9.012 10.4185 9.244C10.2905 9.468 10.2065 9.724 10.1665 10.012C10.1505 10.116 10.1065 10.188 10.0345 10.228C9.97051 10.268 9.91051 10.288 9.85451 10.288H9.23051C9.15851 10.288 9.09851 10.268 9.05051 10.228C9.00251 10.18 8.97851 10.124 8.97851 10.06C8.98651 9.756 9.05051 9.452 9.17051 9.148C9.29051 8.836 9.46651 8.556 9.69851 8.308C9.93851 8.06 10.2305 7.86 10.5745 7.708C10.9265 7.548 11.3345 7.468 11.7985 7.468C12.4305 7.468 12.9465 7.584 13.3465 7.816C13.7545 8.04 14.0545 8.34 14.2465 8.716C14.4385 9.092 14.5345 9.504 14.5345 9.952C14.5345 10.304 14.4745 10.628 14.3545 10.924C14.2345 11.212 14.0585 11.496 13.8265 11.776C13.6025 12.048 13.3225 12.328 12.9865 12.616L10.6825 14.956H14.4265C14.5145 14.956 14.5825 14.98 14.6305 15.028C14.6865 15.076 14.7145 15.144 14.7145 15.232V15.724C14.7145 15.804 14.6865 15.872 14.6305 15.928C14.5825 15.976 14.5145 16 14.4265 16H9.13451Z" fill="#333333"/></svg>
                <?php } else { ?>
                    <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12.332" cy="12" r="11.5" stroke="#E6E6E6"/><path d="M11.9295 16.12C11.4255 16.12 10.9855 16.06 10.6095 15.94C10.2335 15.812 9.91752 15.644 9.66152 15.436C9.40552 15.228 9.20952 15 9.07352 14.752C8.94552 14.504 8.87752 14.248 8.86952 13.984C8.86952 13.912 8.89352 13.856 8.94152 13.816C8.98952 13.776 9.04952 13.756 9.12152 13.756H9.70952C9.78152 13.756 9.84552 13.772 9.90152 13.804C9.95752 13.836 10.0055 13.904 10.0455 14.008C10.1255 14.296 10.2615 14.52 10.4535 14.68C10.6535 14.84 10.8815 14.952 11.1375 15.016C11.4015 15.072 11.6655 15.1 11.9295 15.1C12.4815 15.1 12.9295 14.968 13.2735 14.704C13.6175 14.44 13.7895 14.052 13.7895 13.54C13.7895 13.02 13.6335 12.648 13.3215 12.424C13.0095 12.2 12.5775 12.088 12.0255 12.088H10.8855C10.8055 12.088 10.7375 12.064 10.6815 12.016C10.6335 11.968 10.6095 11.9 10.6095 11.812V11.488C10.6095 11.416 10.6215 11.356 10.6455 11.308C10.6775 11.252 10.7095 11.204 10.7415 11.164L13.0695 8.62H9.52952C9.44952 8.62 9.38152 8.596 9.32552 8.548C9.27752 8.5 9.25352 8.432 9.25352 8.344V7.888C9.25352 7.8 9.27752 7.732 9.32552 7.684C9.38152 7.628 9.44952 7.6 9.52952 7.6H14.3175C14.4055 7.6 14.4735 7.628 14.5215 7.684C14.5775 7.732 14.6055 7.8 14.6055 7.888V8.32C14.6055 8.376 14.5895 8.428 14.5575 8.476C14.5335 8.516 14.5055 8.556 14.4735 8.596L12.1575 11.176L12.3495 11.188C12.8775 11.204 13.3375 11.3 13.7295 11.476C14.1295 11.652 14.4375 11.916 14.6535 12.268C14.8775 12.612 14.9895 13.048 14.9895 13.576C14.9895 14.112 14.8575 14.572 14.5935 14.956C14.3295 15.332 13.9655 15.62 13.5015 15.82C13.0375 16.02 12.5135 16.12 11.9295 16.12Z" fill="#333333"/></svg>
                <?php } ?>
            <?php } ?>
            <div class="fs-5 mt-2">Your details</div>
        </div>
        <div class="col<?=!$is_online_appointment ? ' d-none d-sm-block' : '';?>"></div>
    </div>
    <?php } ?>
    <div class="row">
        <div class="col-12" id="ther-book-an-appointment-subtitle"><h1 class="<?=$step==1 ? 'my-4' : 'mt-5 mb-3 mb-sm-5';?> fw-semibold text-start text-sm-center"><?=$subtitle;?></h1></div>
    </div>
    <?php if ($step==2) { ?>
    <div class="row g-5">
        <div class="col-12 mt-2 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-6 text-start">
            <h3 class="mt-1">Search postcode, town/city or county</h3>
            <div class="row">
            <div class="col-12 position-relative">
                <input id="ther_book_an_appointment_enter_your_postcode_text" name="ther_book_an_appointment_enter_your_postcode_text" type="text" autocomplete="off" tabindex="1" placeholder="Enter your postcode" class="border border-2 rounded-4 mb-2" value="<?=($_COOKIE['ther-pre-selected-postcode'] ?? '') != '' ? $_COOKIE['ther-pre-selected-postcode'] : '';?>" /><input type="hidden" id="the_page_num" value="1" /> <svg id="ther-book-an-appointment-magnifier" style="position: absolute;top:16px;right:25px;cursor:pointer;" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="20" height="20" rx="6" fill="#fff"><title>Search</title></rect><path fill-rule="evenodd" clip-rule="evenodd" d="M3.5 9.16667C3.5 6.03705 6.03705 3.5 9.16667 3.5C12.2963 3.5 14.8333 6.03705 14.8333 9.16667C14.8333 10.689 14.2331 12.0711 13.2563 13.0892C13.2256 13.1134 13.1961 13.1396 13.1678 13.1679C13.1395 13.1962 13.1133 13.2257 13.0891 13.2564C12.071 14.2331 10.6889 14.8333 9.16667 14.8333C6.03705 14.8333 3.5 12.2963 3.5 9.16667ZM13.8346 15.2489C12.5418 16.2426 10.9232 16.8333 9.16667 16.8333C4.93248 16.8333 1.5 13.4008 1.5 9.16667C1.5 4.93248 4.93248 1.5 9.16667 1.5C13.4008 1.5 16.8333 4.93248 16.8333 9.16667C16.8333 10.9233 16.2426 12.5419 15.2489 13.8347L18.207 16.7929C18.5975 17.1834 18.5975 17.8166 18.207 18.2071C17.8165 18.5976 17.1833 18.5976 16.7928 18.2071L13.8346 15.2489Z" fill="#292737"/></svg><span id="ther-book-an-appointment-magnifier-spinner" class="spinner-border spinner-border-md" style="display:none;position: absolute;top:16px;right:25px;" width="20" height="20"></span>
            </div>
            <div class="col-12 mb-5">
                <a href="" id="ther-book-an-appointment-use-my-location" class="fw-semibold"><svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1.66602 10.0003H4.16602M15.8327 10.0003H18.3327M9.99935 1.66699V4.16699M9.99935 15.8337V18.3337" stroke="#333333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.99935 15.8337C13.221 15.8337 15.8327 13.222 15.8327 10.0003C15.8327 6.77866 13.221 4.16699 9.99935 4.16699C6.77769 4.16699 4.16602 6.77866 4.16602 10.0003C4.16602 13.222 6.77769 15.8337 9.99935 15.8337Z" stroke="#333333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.93555 12.5C11.3163 12.5 12.4355 11.3807 12.4355 10C12.4355 8.61929 11.3163 7.5 9.93555 7.5C8.55483 7.5 7.43555 8.61929 7.43555 10C7.43555 11.3807 8.55483 12.5 9.93555 12.5Z" fill="#333333"/></svg> Use my location</a>
            </div>
            <div class="col-12 mb-5">
                <div class="row" id="ther_all_stores_list_view_controllers" style="display:none;">
                    <div class="col-6 text-center"><label class="border border-2 rounded-4 w-100 h-100 fs-3"><svg class="me-2" width="19" height="16" viewBox="0 0 17 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 2.00033H16M6 7.00033H16M6 12.0003H12.6667M1.83333 2.83366C2.05435 2.83366 2.26631 2.74586 2.42259 2.58958C2.57887 2.4333 2.66667 2.22134 2.66667 2.00033C2.66667 1.77931 2.57887 1.56735 2.42259 1.41107C2.26631 1.25479 2.05435 1.16699 1.83333 1.16699C1.61232 1.16699 1.40036 1.25479 1.24408 1.41107C1.0878 1.56735 1 1.77931 1 2.00033C1 2.22134 1.0878 2.4333 1.24408 2.58958C1.40036 2.74586 1.61232 2.83366 1.83333 2.83366ZM1.83333 7.83366C2.05435 7.83366 2.26631 7.74586 2.42259 7.58958C2.57887 7.4333 2.66667 7.22134 2.66667 7.00033C2.66667 6.77931 2.57887 6.56735 2.42259 6.41107C2.26631 6.25479 2.05435 6.16699 1.83333 6.16699C1.61232 6.16699 1.40036 6.25479 1.24408 6.41107C1.0878 6.56735 1 6.77931 1 7.00033C1 7.22134 1.0878 7.4333 1.24408 7.58958C1.40036 7.74586 1.61232 7.83366 1.83333 7.83366ZM1.83333 12.8337C2.05435 12.8337 2.26631 12.7459 2.42259 12.5896C2.57887 12.4333 2.66667 12.2213 2.66667 12.0003C2.66667 11.7793 2.57887 11.5674 2.42259 11.4111C2.26631 11.2548 2.05435 11.167 1.83333 11.167C1.61232 11.167 1.40036 11.2548 1.24408 11.4111C1.0878 11.5674 1 11.7793 1 12.0003C1 12.2213 1.0878 12.4333 1.24408 12.5896C1.40036 12.7459 1.61232 12.8337 1.83333 12.8337Z" stroke="#333" stroke-width="1.66667" stroke-linecap="round"/></svg><svg style="display:none;" class="me-2" width="19" height="16" viewBox="0 0 17 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 2.00033H16M6 7.00033H16M6 12.0003H12.6667M1.83333 2.83366C2.05435 2.83366 2.26631 2.74586 2.42259 2.58958C2.57887 2.4333 2.66667 2.22134 2.66667 2.00033C2.66667 1.77931 2.57887 1.56735 2.42259 1.41107C2.26631 1.25479 2.05435 1.16699 1.83333 1.16699C1.61232 1.16699 1.40036 1.25479 1.24408 1.41107C1.0878 1.56735 1 1.77931 1 2.00033C1 2.22134 1.0878 2.4333 1.24408 2.58958C1.40036 2.74586 1.61232 2.83366 1.83333 2.83366ZM1.83333 7.83366C2.05435 7.83366 2.26631 7.74586 2.42259 7.58958C2.57887 7.4333 2.66667 7.22134 2.66667 7.00033C2.66667 6.77931 2.57887 6.56735 2.42259 6.41107C2.26631 6.25479 2.05435 6.16699 1.83333 6.16699C1.61232 6.16699 1.40036 6.25479 1.24408 6.41107C1.0878 6.56735 1 6.77931 1 7.00033C1 7.22134 1.0878 7.4333 1.24408 7.58958C1.40036 7.74586 1.61232 7.83366 1.83333 7.83366ZM1.83333 12.8337C2.05435 12.8337 2.26631 12.7459 2.42259 12.5896C2.57887 12.4333 2.66667 12.2213 2.66667 12.0003C2.66667 11.7793 2.57887 11.5674 2.42259 11.4111C2.26631 11.2548 2.05435 11.167 1.83333 11.167C1.61232 11.167 1.40036 11.2548 1.24408 11.4111C1.0878 11.5674 1 11.7793 1 12.0003C1 12.2213 1.0878 12.4333 1.24408 12.5896C1.40036 12.7459 1.61232 12.8337 1.83333 12.8337Z" stroke="#FFF" stroke-width="1.66667" stroke-linecap="round"/></svg> List view <input type="radio" class="d-none" name="ther_all_stores_view_type" value="list" /></label></div>
                    <div class="col-6 text-center"><label class="border border-2 rounded-4 w-100 h-100 fs-3"><svg class="me-2" width="19" height="18" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.66732 12.2503L0.708984 15.0837V3.75033L5.66732 0.916992M5.66732 12.2503L11.334 15.0837M5.66732 12.2503V0.916992M11.334 15.0837L16.2923 12.2503V0.916992L11.334 3.75033M11.334 15.0837V3.75033M11.334 3.75033L5.66732 0.916992" stroke="#333" stroke-width="1.41667" stroke-linecap="round" stroke-linejoin="round"/></svg><svg style="display:none;" class="me-2" width="19" height="18" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.66732 12.2503L0.708984 15.0837V3.75033L5.66732 0.916992M5.66732 12.2503L11.334 15.0837M5.66732 12.2503V0.916992M11.334 15.0837L16.2923 12.2503V0.916992L11.334 3.75033M11.334 15.0837V3.75033M11.334 3.75033L5.66732 0.916992" stroke="#FFF" stroke-width="1.41667" stroke-linecap="round" stroke-linejoin="round"/></svg> Map view <input type="radio" class="d-none" name="ther_all_stores_view_type" value="map" /></label></div>
                </div>
            </div>
            <div class="col-12"><div id="ther_all_stores_list_html"></div><div id="ther-load-more-stores-button-wrapper" style="display:none;"><button type="button" class="btn btn-primary btn-lg active load-more-stores mt-5 mx-auto" style="max-width:225px;display:block;background:none;color:#333;border:solid 2px #333;padding: 13px 32px;height:57px;" id="ther-load-more-stores-button">Load more stores</button></div></div>
            <div class="col-12"><div id="mapp"></div></div>
            </div>
        </div>
        <div class="col-lg-4 text-start">
            <div class="row rounded-4 mx-0" style="overflow-wrap:break-word;background-color:#F4F4F4;">
                <div class="col-12 mt-4 px-4"><h3 class="fw-semibold fs-2 m-0">Booking Summary</h3></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Service</h3><div class="fw-semibold"><?=ucwords(str_replace('-',' ',$_COOKIE['ther-book-an-appointment-service-type']));?></div></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Showroom</h3><div id="ther-book-an-appointment-selected-store" class="fw-semibold">-</div><input type="hidden" id="ther-book-an-appointment-selected-store2" value="" /></div>
                <div class="col-12 mt-4 px-4"></div>
            </div>
        </div>
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
    </div>
<?php
    } else if ($step==3) { ?>
    <div class="row gx-5">
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-6">
            <input type="text" readonly name="ther-book-an-appointment-the-calendar" id="ther-book-an-appointment-the-calendar" placeholder="Please click here to Select a date & time" style="visibility:hidden;" /><span id="ther-book-an-appointment-the-calendar-spinner" class="spinner-border spinner-border-md" style="width:6rem;height:6rem;"></span>
            <div class="row">
                <div class="col-12">&nbsp;</div>
                <div class="col-12 text-start"><button type="button" class="btn btn-primary btn-lg active step-<?=$step;?> mb-5 mb-lg-0">Confirm date & time</button></div>
            </div>
        </div>
        <div class="col-lg-4 text-start">
            <div class="row rounded-4 mx-0" style="overflow-wrap:break-word;background-color:#F4F4F4;">
                <div class="col-12 mt-4 px-4"><h3 class="fw-semibold fs-2 m-0">Booking Summary</h3></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Service</h3><div class="fw-semibold"><?=ucwords(str_replace('-',' ',$_COOKIE['ther-book-an-appointment-service-type']));?></div></div>
                <?php if (($_COOKIE['ther-book-an-appointment-selected-store'] ?? '') != '' && !$is_online_appointment) { ?>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Showroom</h3><div class="fw-semibold"><?=$_COOKIE['ther-book-an-appointment-selected-store'];?></div></div>
                <?php } ?>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Date & time</h3><div id="ther-book-an-appointment-selected-date" class="fw-semibold">-</div><input type="hidden" id="ther-book-an-appointment-selected-date2" value="" /></div>
                <div class="col-12 mt-4 px-4"></div>
            </div>
        </div>
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
    </div>
    <?php
    } else if ($step==4) { ?>
    <div class="row g-5">
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-6">
            <div class="row">
                <div class="col-12 text-start mb-5"><h1 class="fw-semibold fs-1 mb-2 d-none d-sm-block">About you</h1><span style="color:#888888;">All fields are required</span></div>
                <div class="col-12 text-start fs-3 mb-2">Full name</div>
                <div class="col-12 mb-4"><input type="text" name="full_name" id="full_name" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2">Email address <span class="fs-5" style="color:#888888;">(for sending booking confirmation)</span></div>
                <div class="col-12 mb-4"><input type="email" name="email" id="email" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2">Phone number <span class="fs-5" style="color:#888888;">(to inform you of any booking updates)</span></div>
                <div class="col-12 mb-4"><input type="text" name="contact_number" id="contact_number" class="border border-2 rounded-4 w-100 h-100" /></div>
                <?php if (in_array($_COOKIE['ther-book-an-appointment-service-type'], ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment'])) { ?>
                <div class="col-12 text-start fs-3 mb-2">Address finder</div>
                <div class="col-12 mb-0 text-start position-relative"><input id="address_lookup" name="address_lookup" type="text" autocomplete="off" tabindex="1" placeholder="Enter your postcode" class="border border-2 rounded-4 w-100 h-100" /><svg id="address_lookup-magnifier" style="position: absolute;top:16px;right:20px;cursor:pointer;" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="20" height="20" rx="6" fill="#fff"><title>Search</title></rect><path fill-rule="evenodd" clip-rule="evenodd" d="M3.5 9.16667C3.5 6.03705 6.03705 3.5 9.16667 3.5C12.2963 3.5 14.8333 6.03705 14.8333 9.16667C14.8333 10.689 14.2331 12.0711 13.2563 13.0892C13.2256 13.1134 13.1961 13.1396 13.1678 13.1679C13.1395 13.1962 13.1133 13.2257 13.0891 13.2564C12.071 14.2331 10.6889 14.8333 9.16667 14.8333C6.03705 14.8333 3.5 12.2963 3.5 9.16667ZM13.8346 15.2489C12.5418 16.2426 10.9232 16.8333 9.16667 16.8333C4.93248 16.8333 1.5 13.4008 1.5 9.16667C1.5 4.93248 4.93248 1.5 9.16667 1.5C13.4008 1.5 16.8333 4.93248 16.8333 9.16667C16.8333 10.9233 16.2426 12.5419 15.2489 13.8347L18.207 16.7929C18.5975 17.1834 18.5975 17.8166 18.207 18.2071C17.8165 18.5976 17.1833 18.5976 16.7928 18.2071L13.8346 15.2489Z" fill="#292737"/></svg><span id="address_lookup-magnifier-spinner" class="spinner-border spinner-border-md" style="display:none;position: absolute;top:16px;right:20px;" width="20" height="20"></span><div class="border border-2 rounded-4" id="address_lookup-resp" style="height: 250px;overflow:auto;display:none;"></div><div class="rounded-4 p-4" id="address_lookup-preview" style="background-color:#F4F4F4;display:none;"></div><input type="hidden" id="is_address_lookup" name="is_address_lookup" value="1" /><input type="hidden" id="address_lookup_selected" name="address_lookup_selected" value="" /></div>
                <div class="col-12 text-start fs-3 mb-2" style="display:none;">House number or name</div>
                <div class="col-12 mb-4 text-start" style="display:none;"><input type="text" name="address_manual_house_number_or_name" id="address_manual_house_number_or_name" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2" style="display:none;">Address line 1</div>
                <div class="col-12 mb-4 text-start" style="display:none;"><input type="text" name="address_manual_line1" id="address_manual_line1" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2" style="display:none;">Address line 2 <span class="fs-5" style="color:#888888;">(optional)</span></div>
                <div class="col-12 mb-4 text-start" style="display:none;"><input type="text" name="address_manual_line2" id="address_manual_line2" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2" style="display:none;">Town or city</div>
                <div class="col-12 mb-4 text-start" style="display:none;"><input type="text" name="address_manual_town" id="address_manual_town" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 text-start fs-3 mb-2" style="display:none;">Postcode</div>
                <div class="col-12 mb-0 text-start" style="display:none;"><input type="text" name="address_manual_postcode" id="address_manual_postcode" class="border border-2 rounded-4 w-100 h-100" /></div>
                <div class="col-12 mb-4 text-start"><a class="fw-semibold text-decoration-underline" href="" id="enter-my-address-manual">Can't find your address? Enter manually</a><a class="fw-semibold text-decoration-underline" href="" id="back-to-address-finder" style="display:none;">Back to address finder</a></div>
                <?php } ?>
                <?php if ($_COOKIE['ther-book-an-appointment-service-type'] != 'showroom-tour') { ?>
                <div class="col-12 text-start my-5"><h1 class="fw-semibold fs-1 mb-2">About your project</h1><span style="color:#888888;">All fields are optional</span></div>
                <div class="col-12 text-start fs-3 mb-3">When are you looking to change your kitchen? <a href="" class="fs-3 ms-2 text-decoration-underline fst-italic" id="clear_when_are_you_looking_to_change_your_kitchen" style="color:#888888;display:none;">(clear)</a></div>
                <div class="col-4" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">0-4 weeks<input type="radio" class="d-none" name="when_are_you_looking_to_change_your_kitchen" value="0-4 weeks" /></label></div>
                <div class="col-4" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">4-12 weeks<input type="radio" class="d-none" name="when_are_you_looking_to_change_your_kitchen" value="4-12 weeks" /></label></div>
                <div class="col-4 mb-5" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">12 weeks+<input type="radio" class="d-none" name="when_are_you_looking_to_change_your_kitchen" value="12 weeks+" /></label></div>

                <div class="col-12 text-start fs-3 mb-3">How much are you looking to invest? (&pound; or &euro;) <a href="" class="fs-3 ms-2 text-decoration-underline fst-italic" id="clear_how_much_are_you_looking_to_invest" style="color:#888888;display:none;">(clear)</a></div>
                <div class="col-4" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">Under 5k<input type="radio" class="d-none" name="how_much_are_you_looking_to_invest" value="Under 5k" /></label></div>
                <div class="col-4" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">5k - 10k<input type="radio" class="d-none" name="how_much_are_you_looking_to_invest" value="5k - 10k" /></label></div>
                <div class="col-4 mb-5" style="height:54px;"><label class="border border-2 rounded-4 w-100 h-100 fs-4" style="padding-top:13px;">10k+<input type="radio" class="d-none" name="how_much_are_you_looking_to_invest" value="10k+" /></label></div>
                <div class="col-12 text-start fs-3 mb-2">Share any other details about your project</div>
                <div class="col-12 mb-5"><textarea rows="7" class="border border-2 rounded-4 w-100 h-100" name="additional_information_about_your_project" id="additional_information_about_your_project"></textarea></div>
                <?php } ?>
                <div class="col-2 text-start pe-0" style="max-width:42px;"><input type="checkbox" class="border border-2 rounded-4 w-100 h-100 mt-0" name="i_want_to_receive_kitchen_updates_offers" id="i_want_to_receive_kitchen_updates_offers" value="1" style="width:25px !important;" /></div>
                <div class="col-10 text-start mb-5 ps-0"><label for="i_want_to_receive_kitchen_updates_offers">I want to receive kitchen updates, offers and inspiration by email.</label><div class="fs-5 mt-3" style="color:#666666;">Unsubscribe at any time. For information on how we use your data please see our <a class="fw-semibold text-decoration-underline" href="/privacy-policy/">privacy</a> and <a class="fw-semibold text-decoration-underline" href="/cookies/">cookie policy</a>.</div></div>
                
                <div class="col-12 text-lg-start"><button type="button" class="btn btn-primary btn-lg active step-<?=$step;?>" style="max-width:310px;">Finish & book your appointment</button></div>
            </div>
        </div>
        <div class="col-lg-4 text-start">
            <div class="row rounded-4 mx-0" style="overflow-wrap:break-word;background-color:#F4F4F4;">
                <div class="col-12 mt-4 px-4"><h3 class="fw-semibold fs-2 m-0">Booking Summary</h3></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Service</h3><div class="fw-semibold"><?=ucwords(str_replace('-',' ',$_COOKIE['ther-book-an-appointment-service-type']));?></div></div>
                <?php if (($_COOKIE['ther-book-an-appointment-selected-store'] ?? '') != '' && !$is_online_appointment) { ?>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Showroom</h3><div class="fw-semibold"><?=$_COOKIE['ther-book-an-appointment-selected-store'];?></div></div>
                <?php } ?>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Date & time</h3><div class="fw-semibold"><?php
                $selected_date_obj = DateTimeImmutable::createFromFormat("d/m/Y H:i", $_COOKIE['ther-book-an-appointment-selected-date'] ?? '00/00/0000 00:00');
                if (($errors = DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
                    die('<span class="text-danger">Your Selected Date & time was invalid, please start again.</span>');
                }
                echo $selected_date_obj->format('D d M') .' at '.$selected_date_obj->format('ga'); ?></div></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">Your details</h3>
                    <div class="fw-semibold mt-2"><svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.0001 7.79961C4.86676 7.79961 0.600096 8.87125 0.600096 10.9996L0.600095 13.3996L13.4001 13.3996L13.4001 10.9996C13.4001 8.87126 9.13343 7.79961 7.0001 7.79961ZM11.8805 11.88L2.12045 11.88L2.12045 10.9996C2.12045 10.4876 4.62427 9.31926 7.0001 9.31926C9.37592 9.31926 11.8805 10.4876 11.8805 10.9996L11.8805 11.88ZM7.0001 6.99961C7.633 6.99961 8.25168 6.81194 8.77792 6.46032C9.30416 6.10869 9.71431 5.60892 9.95651 5.0242C10.1987 4.43948 10.2621 3.79606 10.1386 3.17532C10.0151 2.55458 9.71037 1.9844 9.26284 1.53687C8.81531 1.08934 8.24513 0.784572 7.62439 0.661099C7.00365 0.537626 6.36023 0.600997 5.77551 0.843197C5.19079 1.0854 4.69102 1.49555 4.33939 2.02179C3.98777 2.54802 3.8001 3.16671 3.8001 3.79961C3.8001 4.6483 4.13724 5.46224 4.73736 6.06235C5.33747 6.66247 6.1514 6.99961 7.0001 6.99961ZM7.0001 2.11997C7.33227 2.12011 7.65694 2.21874 7.93306 2.40338C8.20919 2.58803 8.42436 2.85041 8.55138 3.15733C8.6784 3.46426 8.71156 3.80196 8.64667 4.12773C8.58178 4.4535 8.42175 4.75272 8.18682 4.98755C7.95189 5.22238 7.65261 5.38228 7.32681 5.44703C7.00101 5.51179 6.66332 5.47848 6.35645 5.35133C6.04958 5.22418 5.78729 5.0089 5.60276 4.7327C5.41823 4.4565 5.31974 4.13178 5.31974 3.79961C5.31974 3.57898 5.36321 3.36051 5.44767 3.15667C5.53212 2.95285 5.6559 2.76765 5.81195 2.61167C5.96799 2.45569 6.15324 2.33199 6.35711 2.24762C6.56097 2.16325 6.77946 2.11987 7.0001 2.11997Z" fill="#888888"/></svg> <span id="ther-book-an-appointment-summary-full_name" class="ms-2">-</span></div>
                    <div class="fw-semibold mt-2"><svg width="14" height="12" viewBox="0 0 14 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.6663 2.00033C13.6663 1.26699 13.0663 0.666992 12.333 0.666992H1.66634C0.933008 0.666992 0.333008 1.26699 0.333008 2.00033V10.0003C0.333008 10.7337 0.933008 11.3337 1.66634 11.3337H12.333C13.0663 11.3337 13.6663 10.7337 13.6663 10.0003V2.00033ZM12.333 2.00033L6.99967 5.33366L1.66634 2.00033H12.333ZM12.333 10.0003H1.66634V3.33366L6.99967 6.66699L12.333 3.33366V10.0003Z" fill="#888888"/></svg> <span id="ther-book-an-appointment-summary-email" class="ms-2">-</span></div>
                    <div class="fw-semibold mt-2"><svg width="14" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 0.333008H6C6.53043 0.333008 7.03914 0.543721 7.41421 0.918794C7.78929 1.29387 8 1.80257 8 2.33301V11.6663C8 12.1968 7.78929 12.7055 7.41421 13.0806C7.03914 13.4556 6.53043 13.6663 6 13.6663H2C1.46957 13.6663 0.960859 13.4556 0.585786 13.0806C0.210714 12.7055 0 12.1968 0 11.6663L0 2.33301C0 1.80257 0.210714 1.29387 0.585786 0.918794C0.960859 0.543721 1.46957 0.333008 2 0.333008ZM2 1.66634C1.82319 1.66634 1.65362 1.73658 1.5286 1.8616C1.40357 1.98663 1.33333 2.1562 1.33333 2.33301V11.6663C1.33333 11.8432 1.40357 12.0127 1.5286 12.1377C1.65362 12.2628 1.82319 12.333 2 12.333H6C6.17681 12.333 6.34638 12.2628 6.4714 12.1377C6.59643 12.0127 6.66667 11.8432 6.66667 11.6663V2.33301C6.66667 2.1562 6.59643 1.98663 6.4714 1.8616C6.34638 1.73658 6.17681 1.66634 6 1.66634H2ZM4 11.6663C3.82319 11.6663 3.65362 11.5961 3.5286 11.4711C3.40357 11.3461 3.33333 11.1765 3.33333 10.9997C3.33333 10.8229 3.40357 10.6533 3.5286 10.5283C3.65362 10.4032 3.82319 10.333 4 10.333C4.17681 10.333 4.34638 10.4032 4.4714 10.5283C4.59643 10.6533 4.66667 10.8229 4.66667 10.9997C4.66667 11.1765 4.59643 11.3461 4.4714 11.4711C4.34638 11.5961 4.17681 11.6663 4 11.6663Z" fill="#888888"/></svg> <span id="ther-book-an-appointment-summary-contact_number" class="ms-2">-</span></div>
                    <?php if (in_array($_COOKIE['ther-book-an-appointment-service-type'], ['home-measure-service', 'virtual-design-appointment', 'in-store-design-appointment'])) { ?>
                    <div class="fw-semibold mt-2"><svg width="14" height="14" viewBox="0 0 12 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.04 6.04C11.04 9.64 5.99996 13 5.99996 13C5.99996 13 0.959961 9.64 0.959961 6.04C0.959961 4.70331 1.49096 3.42136 2.43614 2.47618C3.38133 1.531 4.66327 1 5.99996 1C7.33665 1 8.61859 1.531 9.56378 2.47618C10.509 3.42136 11.04 4.70331 11.04 6.04Z" stroke="#888888" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 8.2002C7.10457 8.2002 8 7.30476 8 6.2002C8 5.09563 7.10457 4.2002 6 4.2002C4.89543 4.2002 4 5.09563 4 6.2002C4 7.30476 4.89543 8.2002 6 8.2002Z" fill="#888888"/></svg> <span id="ther-book-an-appointment-summary-addressfull" class="ms-2">-</span></div>
                    <?php } ?>
                </div>
                <?php if ($_COOKIE['ther-book-an-appointment-service-type'] != 'showroom-tour') { ?>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">When are you looking to change your kitchen?</h3><div class="fw-semibold" id="ther-book-an-appointment-summary-when_are_you_looking_to_change_your_kitchen">-</div></div>
                <div class="col-12 mt-4 px-4"><h3 class="fs-5 m-0">How much are you looking to invest?</h3><div class="fw-semibold" id="ther-book-an-appointment-summary-how_much_are_you_looking_to_invest">-</div></div>
                <?php } ?>
                <div class="col-12 mt-4 px-4"></div>
            </div>
        </div>
        <div class="col-lg-1 d-none d-lg-block">&nbsp;</div>
    </div>
    <?php
    } else if ($step==5) {
    $the_service_type = $_COOKIE['ther-book-an-appointment-service-type'] ?? '';
    ?>
    <div class="row mx-sm-auto">
    <div class="col-lg-3 d-none d-lg-block">&nbsp;</div>
    <div class="col-lg-6 text-start text-sm-center"><?php
    if ($the_service_type == 'home-measure-service') { ?>We're looking forward to seeing you for a home measure service at the address provided below.<div class="mt-3">We'll give you a call beforehand to discuss the finer details. Remember to book an in-store design appointment afterwards to plan your perfect kitchen with your measurements!</div><?php
    } else if ($the_service_type == 'virtual-design-appointment') { ?>We're looking forward to seeing you for a virtual design appointment.<div class="mt-3">We'll give you a call beforehand to discuss finer details, and send you a booking link for the call itself. See you soon!</div><?php
    } else if ($the_service_type == 'in-store-design-appointment') { ?>We're looking forward to seeing you for an in-store design appointment at the location below.<div class="mt-3">We'll give you a call beforehand to discuss finer details. See you soon!</div><?php
    } else if ($the_service_type == 'showroom-tour') { ?>We're looking forward to seeing you for a showroom tour at the location below.<div class="mt-3">See you soon!</div><?php
    }
    ?><div class="row">
    <div class="col-12">&nbsp;</div>
    <div class="col-12 text-start"><div class="row rounded-4 mx-0" style="overflow-wrap:break-word;background-color:#F4F4F4;">
        <div class="col-12 mt-5 px-5"><h3 class="fs-4 m-0">Date & time</h3><div class="fw-semibold mt-2 fs-3"><?php
        $selected_date_obj = DateTimeImmutable::createFromFormat("d/m/Y H:i", $_COOKIE['ther-book-an-appointment-selected-date'] ?? '00/00/0000 00:00');
        if (($errors = DateTimeImmutable::getLastErrors()) && ($errors['warning_count'] || $errors['error_count'])) {
            die('<span class="text-danger">Your Selected Date & time was invalid, please start again.</span>');
        }
        echo $selected_date_obj->format('D d M') .' at '.$selected_date_obj->format('ga'); ?></div></div>
        <!--<div class="col-12 mt-4 px-5"><h3 class="fs-5 m-0 fw-semibold"><a class="fw-semibold" href="https://outlook.live.com/calendar/0/action/compose?allday=false&enddt=<?php //echo urlencode($selected_date_obj->modify('+2 hours')->format('c'));?>&path=%2Fcalendar%2Faction%2Fcompose&rru=addevent&startdt=<?php //echo urlencode($selected_date_obj->format('c'));?>" target="_blank"><svg width="18" height="18" class="align-bottom me-2" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.39547 0.666992C5.55018 0.666992 5.69855 0.72845 5.80795 0.837847C5.91734 0.947243 5.9788 1.09562 5.9788 1.25033V2.34116L12.243 2.34116V1.25783C12.243 1.10312 12.3044 0.954743 12.4138 0.845347C12.5232 0.73595 12.6716 0.674492 12.8263 0.674492C12.981 0.674492 13.1294 0.73595 13.2388 0.845347C13.3482 0.954743 13.4096 1.10312 13.4096 1.25783V2.34116H15.668C16.1099 2.34116 16.5336 2.51664 16.8462 2.82902C17.1587 3.1414 17.3344 3.56511 17.3346 4.00699L17.3346 15.6678C17.3344 16.1097 17.1587 16.5334 16.8462 16.8458C16.5336 17.1582 16.1099 17.3337 15.668 17.3337L2.33464 17.3337C1.89275 17.3337 1.46896 17.1582 1.15642 16.8458C0.843882 16.5334 0.66819 16.1097 0.667969 15.6678L0.667969 4.00699C0.66819 3.56511 0.843882 3.1414 1.15642 2.82902C1.46896 2.51664 1.89275 2.34116 2.33464 2.34116L4.81214 2.34116V1.24949C4.81236 1.09493 4.87391 0.946768 4.98328 0.837552C5.09266 0.728336 5.2409 0.666992 5.39547 0.666992ZM1.83464 7.11866L1.83464 15.6678C1.83464 15.7335 1.84757 15.7985 1.8727 15.8592C1.89782 15.9198 1.93465 15.9749 1.98108 16.0214C2.02751 16.0678 2.08263 16.1046 2.14329 16.1298C2.20396 16.1549 2.26897 16.1678 2.33464 16.1678H15.668C15.7336 16.1678 15.7986 16.1549 15.8593 16.1298C15.92 16.1046 15.9751 16.0678 16.0215 16.0214C16.068 15.9749 16.1048 15.9198 16.1299 15.8592C16.155 15.7985 16.168 15.7335 16.168 15.6678V7.13033L1.83464 7.11866ZM5.52922 12.8495C5.9126 12.8495 6.2238 13.1603 6.2238 13.5437C6.2238 13.927 5.9126 14.2378 5.52922 14.2378C5.14584 14.2378 4.83464 13.927 4.83464 13.5437C4.83464 13.1603 5.14584 12.8495 5.52922 12.8495ZM9.0013 12.8495C9.38468 12.8495 9.69547 13.1603 9.69547 13.5437C9.69547 13.927 9.38468 14.2378 9.0013 14.2378C8.61792 14.2378 8.30714 13.927 8.30714 13.5437C8.30714 13.1603 8.61792 12.8495 9.0013 12.8495ZM12.4734 12.8495C12.8568 12.8495 13.168 13.1603 13.168 13.5437C13.168 13.927 12.8568 14.2378 12.4734 14.2378C12.09 14.2378 11.7788 13.927 11.7788 13.5437C11.7788 13.1603 12.09 12.8495 12.4734 12.8495ZM5.52922 9.53533C5.9126 9.53533 6.2238 9.84611 6.2238 10.2295C6.2238 10.6129 5.9126 10.9237 5.52922 10.9237C5.14584 10.9237 4.83464 10.6129 4.83464 10.2295C4.83464 9.84611 5.14584 9.53533 5.52922 9.53533ZM9.0013 9.53533C9.38468 9.53533 9.69547 9.84611 9.69547 10.2295C9.69547 10.6129 9.38468 10.9237 9.0013 10.9237C8.61792 10.9237 8.30714 10.6129 8.30714 10.2295C8.30714 9.84611 8.61792 9.53533 9.0013 9.53533ZM12.4734 9.53533C12.8568 9.53533 13.168 9.84611 13.168 10.2295C13.168 10.6129 12.8568 10.9237 12.4734 10.9237C12.09 10.9237 11.7788 10.6129 11.7788 10.2295C11.7788 9.84611 12.09 9.53533 12.4734 9.53533ZM4.81214 3.50699L2.33464 3.50699C2.26897 3.50699 2.20396 3.51992 2.14329 3.54505C2.08263 3.57018 2.02751 3.60701 1.98108 3.65344C1.93465 3.69987 1.89782 3.75499 1.8727 3.81565C1.84757 3.87631 1.83464 3.94133 1.83464 4.00699L1.83464 5.95283L16.168 5.96449V4.00699C16.168 3.94133 16.155 3.87631 16.1299 3.81565C16.1048 3.75499 16.068 3.69987 16.0215 3.65344C15.9751 3.60701 15.92 3.57018 15.8593 3.54505C15.7986 3.51992 15.7336 3.50699 15.668 3.50699H13.4096V4.28116C13.4096 4.43587 13.3482 4.58424 13.2388 4.69364C13.1294 4.80303 12.981 4.86449 12.8263 4.86449C12.6716 4.86449 12.5232 4.80303 12.4138 4.69364C12.3044 4.58424 12.243 4.43587 12.243 4.28116V3.50699L5.9788 3.50699V4.27366C5.9788 4.42837 5.91734 4.57674 5.80795 4.68614C5.69855 4.79553 5.55018 4.85699 5.39547 4.85699C5.24076 4.85699 5.09239 4.79553 4.98299 4.68614C4.87359 4.57674 4.81214 4.42837 4.81214 4.27366V3.50699Z" fill="#333333"/></svg> Add to my calendar</a></h3></div>-->

        <div class="col-12 my-5 border border-top-2"></div>
        <div class="col-12 px-5"><h3 class="fs-4 m-0"><?=ucwords(str_replace('-',' ',$the_service_type));?> at:</h3><div class="fw-semibold mt-2 fs-3"><?php
        if ($the_service_type == 'home-measure-service') {
            if (($_COOKIE['ther-book-an-appointment-is_address_lookup'] ?? 2) == 1) {
                echo $_COOKIE['ther-book-an-appointment-address_lookup_selected'] ?? '';
            } else if (($_COOKIE['ther-book-an-appointment-is_address_lookup'] ?? 2) == 0) {
                echo $_COOKIE['address_manual_house_number_or_name'].', '.$_COOKIE['address_manual_line1'].(($_COOKIE['address_manual_line2'] ?? '')!='' ? ', '.$_COOKIE['address_manual_line2'] : '').', '.$_COOKIE['address_manual_town'].', '.$_COOKIE['address_manual_postcode'];
            }
        } else if ($the_service_type == 'virtual-design-appointment') {
            echo 'Video call via Microsoft Teams';
        } else if (in_array($the_service_type, ['in-store-design-appointment', 'showroom-tour'])) {
            echo $_COOKIE['ther-book-an-appointment-selected-store'];
            ($stmt = (new KitchensDatabase(TRANS_DBNAME))->prepare('SELECT id,kitchen_email,addr_name_number,addr_postcode,addr_county,addr_town,addr_street,addr_country FROM store WHERE `name`=? AND fac_jj_kitchens=1 AND kitchen_email!=\'\' AND kitchen_email IS NOT NULL AND (dc_deleted=0 OR dc_deleted IS NULL) AND is_active=1'))->execute([$_COOKIE['ther-book-an-appointment-selected-store'] ?? 0]);
            if (!($row=$stmt->fetch())) {
                die('<span class="text-danger">Your store "'.htmlspecialchars($_COOKIE['ther-book-an-appointment-selected-store'] ?? 0).'" was not found, please start again.</span>');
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
            echo '<div class="fw-normal mt-2 fs-5">Kitchens by Mysite (inside My Company), '.$the_address.'</div>';
            if ($the_address_lat && $the_address_lng) { ?>
            <h3 class="fs-5 mt-4 mb-0 fw-semibold"><a class="fw-semibold" href="https://www.google.com/maps/search/?api=1&query=<?=$the_address_lat;?>,<?=$the_address_lng;?>" target="_blank"><svg class="align-bottom me-2" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.33268 11.9997L0.666016 14.6663V3.99967L5.33268 1.33301M5.33268 11.9997L10.666 14.6663M5.33268 11.9997V1.33301M10.666 14.6663L15.3327 11.9997V1.33301L10.666 3.99967M10.666 14.6663V3.99967M10.666 3.99967L5.33268 1.33301" stroke="#333333" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg> View on Google Maps</a></h3>
        <?php
            }
        }
        ?></div></div>
        <div class="col-12 my-5 border border-top-2"></div>
        <div class="col-12 px-5"><div class="row"><div class="col-2" style="width:28px;"><svg width="18" height="18" class="align-text-top" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M8.375 8.375L8.40917 8.35833C8.51602 8.30495 8.63594 8.2833 8.75472 8.29596C8.8735 8.30862 8.98616 8.35505 9.07937 8.42976C9.17258 8.50446 9.24242 8.60432 9.28064 8.71749C9.31885 8.83066 9.32384 8.95242 9.295 9.06833L8.705 11.4317C8.67595 11.5476 8.68078 11.6695 8.71891 11.7828C8.75704 11.8961 8.82687 11.9961 8.92011 12.071C9.01336 12.1458 9.12611 12.1923 9.245 12.205C9.36388 12.2177 9.4839 12.196 9.59083 12.1425L9.625 12.125M16.5 9C16.5 9.98491 16.306 10.9602 15.9291 11.8701C15.5522 12.7801 14.9997 13.6069 14.3033 14.3033C13.6069 14.9997 12.7801 15.5522 11.8701 15.9291C10.9602 16.306 9.98491 16.5 9 16.5C8.01509 16.5 7.03982 16.306 6.12987 15.9291C5.21993 15.5522 4.39314 14.9997 3.6967 14.3033C3.00026 13.6069 2.44781 12.7801 2.0709 11.8701C1.69399 10.9602 1.5 9.98491 1.5 9C1.5 7.01088 2.29018 5.10322 3.6967 3.6967C5.10322 2.29018 7.01088 1.5 9 1.5C10.9891 1.5 12.8968 2.29018 14.3033 3.6967C15.7098 5.10322 16.5 7.01088 16.5 9ZM9 5.875H9.00667V5.88167H9V5.875Z" stroke="#333333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div><div class="col pt-sm-1"><h3 class="fs-4 mt-0 mb-5">Got any questions? <a class="fw-semibold text-decoration-underline" href="/booking-faqs/">See our booking FAQs</a></h3></div></div></div>
    </div></div></div></div>
    <div class="col-lg-3 d-none d-lg-block">&nbsp;</div>
    </div>
    <?php
    } else { //step 1
    ?>
    <div class="row">
        <div class="col-12 mb-5 fs-3 text-start text-sm-center">Select the service that's right for you</div>
    </div>
    <div class="row g-5">
        <div class="col-sm-6 col-lg-3">
            <div>
                <a class="d-none d-sm-block" href="" data-fancybox data-src="/assets/img/my-kitchens-landingpage-shaker-matt.jpg" data-caption="Home measure service"><img src="/assets/img/my-kitchens-landingpage-shaker-matt.jpg" alt="White|#FFFFFF" style="width:100%;" /></a>
                <div class="row">
                    <div class="col">
                        <h2 class="mb-3 mt-3 mt-sm-4">Home measure service</h2>
                        <div class="mb-3 lh-md">A 2hr home visit with a specialist who will measure your kitchen, to be followed by an in-store design appointment at one of <!--<a href="/store-finder/" class="text-decoration-underline fw-semibold" target="_blank">-->our locations<!--</a>-->.</div>
                        <button type="button" ther-book-an-appointment-service-type="home-measure-service" class="btn btn-primary btn-lg active step-<?=$step;?>">Select</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div>
                <a class="d-none d-sm-block" href="" data-fancybox data-src="/assets/img/my-kitchens-landingpage-modern-slab-woodgrain.jpg" data-caption="Virtual design appointment"><img src="/assets/img/my-kitchens-landingpage-modern-slab-woodgrain.jpg" alt="White|#FFFFFF" style="width:100%;" /></a>
                <div class="row">
                    <div class="col">
                        <h2 class="mb-3 mt-3 mt-sm-4">Virtual design appointment</h2>
                        <div class="mb-3 lh-md">Plan your dream kitchen from the comfort of your own home with a 2hr video call with one of our specialists.</div>
                        <button type="button" ther-book-an-appointment-service-type="virtual-design-appointment" class="btn btn-primary btn-lg active step-<?=$step;?>">Select</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div>
                <a class="d-none d-sm-block" href="" data-fancybox data-src="/assets/img/my-kitchens-landingpage-modern-slab-matt.jpg" data-caption="In-store design appointment"><img src="/assets/img/my-kitchens-landingpage-modern-slab-matt.jpg" alt="White|#FFFFFF" style="width:100%;" /></a>
                <div class="row">
                    <div class="col">
                        <h2 class="mb-3 mt-3 mt-sm-4">In-store design appointment</h2>
                        <div class="mb-3 lh-md">Visit one of <!--<a href="/store-finder/" class="text-decoration-underline fw-semibold" target="_blank">-->our locations<!--</a>--> for a 2hr design consultation with a kitchen specialist in-store to plan your kitchen.</div>
                        <button type="button" ther-book-an-appointment-service-type="in-store-design-appointment" class="btn btn-primary btn-lg active step-<?=$step;?>">Select</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div>
                <a class="d-none d-sm-block" href="" data-fancybox data-src="/assets/img/my-kitchens-landingpage-modern-slab-gloss.jpg" data-caption="Showroom tour"><img src="/assets/img/my-kitchens-landingpage-modern-slab-gloss.jpg" alt="White|#FFFFFF" style="width:100%;" /></a>
                <div class="row">
                    <div class="col">
                        <h2 class="mb-3 mt-3 mt-sm-4">Showroom tour</h2>
                        <div class="mb-3 lh-md">A 30-minute tour at one of <!--<a href="/store-finder/" class="text-decoration-underline fw-semibold" target="_blank">-->our locations<!--</a>--> to be shown the different styles and accessories available.</div>
                        <button type="button" ther-book-an-appointment-service-type="showroom-tour" class="btn btn-primary btn-lg active step-<?=$step;?>">Select</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>
</div>
</main>
<footer class="page-footer">
   <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_footer.inc'; ?>
</footer>
<?php if ($step==1) { ?>
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    //https://fancyapps.com/fancybox/plugins/images/
    Fancybox.bind('[data-fancybox]', {
    //
    });
</script>
<?php } ?>
</body>
</html>