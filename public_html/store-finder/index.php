<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
require_once '../../private/include/client/vendor/autoload.php'; //load all namespaces/classes as per the client composer.json
use TheR\DB\KitchensDatabase;
use TheR\Kitchens\Bookings;

if (($_POST['ther-book-an-appointment-clicked'] ?? 0) == 1) {
    $post_stripped = array_map(function($v) {return stripslashes(trim($v));},$_POST);
    if (($post_stripped['nonce'] ?? '')==hash('sha256', NONCE6_SALT.'-'.date('Y-m-d')) && ($post_stripped['ther-pre-selected-postcode'] ?? '')!='' && ($post_stripped['ther-pre-selected-store'] ?? '')!='') {
        setcookie('ther-pre-selected-postcode',stripslashes(trim($post_stripped['ther-pre-selected-postcode'])), 0,'/');
        setcookie('ther-pre-selected-store',stripslashes(trim($post_stripped['ther-pre-selected-store'])), 0,'/');
    }
}
if (($_POST['ther-all-stores-list-and-user-address-lat-lng'] ?? 0) == 1) {
    Bookings::ther_all_stores_list_and_user_address_lat_lng();
}
include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/before_html.inc';
?>
<!doctype html>
<html lang="en">
<head>
   <title>Store Finder | Kitchens by Mysite</title>
   <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'html_head.inc'; ?>
   <script src="https://maps.googleapis.com/maps/api/js?key=<?=Bookings::GMAP_API_KEY;?>&loading=async&callback=ther_book_an_appointment_initMap&libraries=places,marker&v=weekly" async></script>
   <link type="text/css" rel="stylesheet" href="/assets/css/store-finder.css?ver=1.0.0">
   <script type="module">
    import btn_submit_to_nextstep_click_event from "../assets/js/module-store-finder.js?ver=1.0.0";
    import {ther_book_an_appointment_use_my_location_click_event, ther_load_more_stores_button_click_event, ther_setup_stores_search_click_events} from "../assets/js/module-step-2.js?ver=1.0.0";
    btn_submit_to_nextstep_click_event('<?=hash('sha256', NONCE6_SALT.'-'.date('Y-m-d'));?>');
    ther_book_an_appointment_use_my_location_click_event();
    ther_load_more_stores_button_click_event();
    ther_setup_stores_search_click_events(false, '<?=hash('sha256', NONCE2_SALT.'-'.date('Y-m-d-H'));?>');
   </script>
   <script>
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
                    ther_book_an_appointment_addMarker({lat:ther_all_stores_list_ordered.records_all[i].lat, lng:ther_all_stores_list_ordered.records_all[i].lng}, map, ther_all_stores_list_ordered.records_all[i].store_name, ther_all_stores_list_ordered.records_all[i].the_address+'<button type="button" ther-book-an-appointment-selected-store="'+ther_all_stores_list_ordered.records_all[i].store_name+'" class="btn btn-primary btn-lg active mt-3 ther-book-an-appointment-storebutton" style="max-width:170px;max-height:42px;">Book appointment</button>',false, is_current_page_index);
                    if (!the_user_input_address_lat_lng || is_current_page_index)
                    bounds.extend({lat:ther_all_stores_list_ordered.records_all[i].lat, lng:ther_all_stores_list_ordered.records_all[i].lng});
                }
                //populate the list of stores on the left hand side of the map
                if (generate_list_or_map == 'list' && the_user_input_address_lat_lng && is_current_page_index)
                list_of_stores_left_hand_side_of_the_map_html+='<div class="mb-4 p-4" style="border-radius:14px;box-shadow:1px 3px 12px hsl(0deg 0% 0% / 0.13);">\
                <div class="row">\
                    <div class="col-12"><h3 class="mt-0 mb-3 fw-semibold">'+ther_all_stores_list_ordered.records_all[i].store_name+'</h3></div>\
                    <div class="col-12 fs-5">'+ther_all_stores_list_ordered.records_all[i].the_address_clean+'</div>\
                    <div class="col-12 mt-4"><div class="row gy-4"><div class="col-sm-6"><div class="mb-2"><svg class="me-2" width="15" height="17" viewBox="0 0 15 17" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.6 7.3C13.6 11.8 7.3 16 7.3 16C7.3 16 1 11.8 1 7.3C1 5.62914 1.66375 4.02671 2.84523 2.84523C4.02671 1.66375 5.62914 1 7.3 1C8.97086 1 10.5733 1.66375 11.7548 2.84523C12.9363 4.02671 13.6 5.62914 13.6 7.3Z" stroke="#222222" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M7.30078 8.7998C8.12921 8.7998 8.80078 8.12823 8.80078 7.2998C8.80078 6.47138 8.12921 5.7998 7.30078 5.7998C6.47235 5.7998 5.80078 6.47138 5.80078 7.2998C5.80078 8.12823 6.47235 8.7998 7.30078 8.7998Z" fill="#222222" stroke="#222222" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg> '+ther_all_stores_list_ordered.records_all[i].distance_in_mi+' miles away</div><div><svg class="align-text-bottom me-2" width="15" height="15" viewBox="0 0 8 8" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="4" cy="4" r="4" fill="'+ther_all_stores_list_ordered.records_all[i].open_hours_color+'"/></svg> '+ther_all_stores_list_ordered.records_all[i].open_hours_text+'</div></div><div class="col-sm-6 text-sm-end"><button type="button" ther-book-an-appointment-selected-store="'+ther_all_stores_list_ordered.records_all[i].store_name+'" class="btn btn-primary btn-lg active ther-book-an-appointment-storebutton">Book appointment</button>'+(ther_all_stores_list_ordered.records_all[i].page_url ? '<div style="font-size:16px;font-weight:600;color:#2D2F8B;"><a href="/'+ther_all_stores_list_ordered.records_all[i].page_url+'" target="_blank"><span style="cursor:pointer;">Store Details <svg width="22" height="22" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.47206 5.52827C4.21171 5.26792 3.7896 5.26792 3.52925 5.52827C3.2689 5.78862 3.2689 6.21073 3.52925 6.47108L7.52925 10.4711C7.7896 10.7314 8.21171 10.7314 8.47206 10.4711L12.4721 6.47108C12.7324 6.21073 12.7324 5.78862 12.4721 5.52827C12.2117 5.26792 11.7896 5.26792 11.5292 5.52827L8.00065 9.05687L4.47206 5.52827Z" fill="#280071"/></svg></span></a></div>' : '')+'</div></div></div>\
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
   </script>
</head>
<body data-container="body" id="html-body" class="cms-store-finder cms-page-view page-layout-1column">
<div class="ambanners ambanner-10" data-position="10" data-bannerid="" data-role="amasty-banner-container"></div>
<div class="page-wrapper">
<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_header.inc'; ?>
<main id="maincontent" class="page-main">
<div class="container text-center">
    <div class="row gy-4">
        <div class="col-12"><h1 class="my-3 my-sm-5 fw-semibold text-start text-sm-center" id="page-titlee">Find your nearest showroom</h1></div>
    </div>
    <div class="row g-5">
        <div class="col-12 mt-2 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-3 d-none d-lg-block">&nbsp;</div>
        <div class="col-lg-6 text-start">
            <h3 class="mt-1">Search postcode, town/city or county</h3>
            <div class="row">
            <div class="col-12 position-relative">
                <input id="ther_book_an_appointment_enter_your_postcode_text" name="ther_book_an_appointment_enter_your_postcode_text" type="text" autocomplete="off" tabindex="1" placeholder="Enter your postcode" class="border border-2 rounded-4 mb-2" /><input type="hidden" id="the_page_num" value="1" /> <svg id="ther-book-an-appointment-magnifier" style="position: absolute;top:16px;right:25px;cursor:pointer;" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="20" height="20" rx="6" fill="#fff"><title>Search</title></rect><path fill-rule="evenodd" clip-rule="evenodd" d="M3.5 9.16667C3.5 6.03705 6.03705 3.5 9.16667 3.5C12.2963 3.5 14.8333 6.03705 14.8333 9.16667C14.8333 10.689 14.2331 12.0711 13.2563 13.0892C13.2256 13.1134 13.1961 13.1396 13.1678 13.1679C13.1395 13.1962 13.1133 13.2257 13.0891 13.2564C12.071 14.2331 10.6889 14.8333 9.16667 14.8333C6.03705 14.8333 3.5 12.2963 3.5 9.16667ZM13.8346 15.2489C12.5418 16.2426 10.9232 16.8333 9.16667 16.8333C4.93248 16.8333 1.5 13.4008 1.5 9.16667C1.5 4.93248 4.93248 1.5 9.16667 1.5C13.4008 1.5 16.8333 4.93248 16.8333 9.16667C16.8333 10.9233 16.2426 12.5419 15.2489 13.8347L18.207 16.7929C18.5975 17.1834 18.5975 17.8166 18.207 18.2071C17.8165 18.5976 17.1833 18.5976 16.7928 18.2071L13.8346 15.2489Z" fill="#292737"/></svg><span id="ther-book-an-appointment-magnifier-spinner" class="spinner-border spinner-border-md" style="display:none;position: absolute;top:16px;right:25px;" width="20" height="20"></span>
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
        <div class="col-lg-3 d-none d-lg-block">&nbsp;</div>
    </div>
</div>
</main>
<footer class="page-footer"> <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_footer.inc'; ?></footer>
</body>
</html>