const btn_submit_to_nextstep_click_event = (step_submitted_hash)=>{
    $(document).on('click','.ther-book-an-appointment-storebutton',function(e) {
        e.preventDefault();
        let the_store;
        const the_this=$(this);
        if (!(the_store=the_this.attr('ther-book-an-appointment-selected-store'))) {
            $("<div></div>").html('No store found.').dialog({
                title: 'No store',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            return;
        }
        the_this.html('Select store &nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">');the_this.prop('disabled', true);
        $.ajax({
            method:'POST',
            dataType:'JSON',
            data:{'ther-book-an-appointment-step-submitted':2, 'ther-book-an-appointment-selected-store':the_store,'ther-book-an-appointment-step-submitted-hash':step_submitted_hash},
            url: "/",
            success: function (resp) {
                if (resp.is_error==1)
                $("<div></div>").html(resp.msg).dialog({
                    modal: true,
                    draggable: false,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {}
                });
                setTimeout(()=>{window.location='?ther-book-an-appointment-next-step='+(resp.is_error==1 ? 0 : '1&step=3');},resp.is_error==1 ? 5000 : 300);
            }
        });
    });
}
const ther_book_an_appointment_use_my_location_click_event = ()=>{
    $(document).on('click','#ther-book-an-appointment-use-my-location',(e)=>{
        e.preventDefault();
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition((position)=>{
                const latlng = new google.maps.LatLng(position.coords.latitude, position.coords.longitude);
                const geocoder = new google.maps.Geocoder();
                geocoder.geocode({'latLng': latlng}, (results, status)=>{
                    if (status == google.maps.GeocoderStatus.OK) {
                        if (results[0]) {
                            //get the last component - normally the postcode
                            document.querySelector("#ther_book_an_appointment_enter_your_postcode_text").value=results[0].address_components[results[0].address_components.length-1].long_name;
                        }
                    } else {
                        alert("Geocoder failed due to: " + status);
                    }
                });
            }, ()=>{
                alert(location.protocol!='https:' ? 'A Geolocation request can only be fulfilled in a secure context (https).' : 'Geolocation is not allowed in your browser.');
            });
        } else {
            alert("Geolocation is not supported by this browser.");
        }
    });
}
const ther_load_more_stores_button_click_event = ()=>{
    $(document).on('click','#ther-load-more-stores-button',e => {
        e.preventDefault();
        $('#the_page_num').val(Number($('#the_page_num').val())+1);
        document.getElementById('ther-book-an-appointment-magnifier').dispatchEvent(new Event('click'));
    });
}
const ther_setup_stores_search_click_events = (thereis_pre_selected_postcode, ther_all_stores_list_nonce)=>{
    document.getElementById('ther_book_an_appointment_enter_your_postcode_text').focus();
    document.getElementById('ther_book_an_appointment_enter_your_postcode_text').addEventListener('keyup', (e)=>{
        if (e.keyCode == 13) { //on pressing Enter click the magnifier icon
            document.getElementById('the_page_num').value=1;
            document.getElementById('ther-book-an-appointment-magnifier').dispatchEvent(new Event('click'));
        }
    });
    let resp, regenerate_map_when_clicked;
    //List view clicked
    document.getElementsByName('ther_all_stores_view_type')[0].addEventListener("click", async (e)=>{
        document.getElementById('mapp').style.height='0px';
        document.getElementById('ther_all_stores_list_html').style.display='block';
        if(e.isTrusted)
        document.getElementById('ther-load-more-stores-button-wrapper').style.display='block';
        document.getElementById('mapp').style.display='none';
    });
    //Map view clicked
    document.getElementsByName('ther_all_stores_view_type')[1].addEventListener("click", async (e)=>{
        document.getElementById('mapp').style.height='650px';
        document.getElementById('mapp').style.padding='0px';
        document.getElementById('ther_all_stores_list_html').style.display='none';
        document.getElementById('ther-load-more-stores-button-wrapper').style.display='none';
        document.getElementById('mapp').style.display='block';
        if (regenerate_map_when_clicked) {
            document.getElementById('mapp').innerHTML='<div class="spinner-border spinner-border-md" style="width:15rem;height:15rem;"></div>';
            ther_book_an_appointment_initMap(resp.ther_all_stores_list_ordered, resp.the_user_input_address_lat_lng, 'map');
            regenerate_map_when_clicked=false;
        }
    });
    if (thereis_pre_selected_postcode) {
    setTimeout(()=>{document.getElementById('ther-book-an-appointment-magnifier').dispatchEvent(new Event('click'));},300);
    }
    document.getElementById('ther-book-an-appointment-magnifier').addEventListener("click", async e=>{
        if(e.isTrusted) { //the magnifier button was clicked by the user i.e. new search is being performed, start from page 1
            document.getElementById('the_page_num').value=1;
        }
        if (document.getElementById('ther_book_an_appointment_enter_your_postcode_text').value.length < 3) {
            document.getElementById('ther_book_an_appointment_enter_your_postcode_text').blur();
            jQuery("<div></div>").html('Please enter at least 3 characters.').dialog({
                title: 'Error',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            return;
        }
        document.getElementById('ther_all_stores_list_view_controllers').style.display='flex';
        document.getElementsByName('ther_all_stores_view_type')[0].checked=true;
        document.getElementsByName('ther_all_stores_view_type')[0].dispatchEvent(new Event('click'));
        document.getElementById('ther-book-an-appointment-magnifier').style.display='none'; //hide the magnifier and show spinner
        document.getElementById('ther-book-an-appointment-magnifier-spinner').style.display='block';
        if (document.getElementById('the_page_num').value==1) {
            document.getElementById('ther-load-more-stores-button-wrapper').style.display='none';
            document.getElementById('ther_all_stores_list_html').innerHTML='<div style="text-align:center;"><div class="spinner-border spinner-border-md" style="width:8rem;height:8rem;"></div></div>';
        } else {
            document.getElementById('ther-load-more-stores-button').innerHTML=document.getElementById('ther-load-more-stores-button').innerHTML+' <span class="spinner-border spinner-border-sm" width="20" height="20">';
            document.getElementById('ther-load-more-stores-button').disabled=true;
        }
        resp = await ther_all_stores_list_and_user_address_lat_lng(ther_all_stores_list_nonce);
        document.getElementById('ther_book_an_appointment_enter_your_postcode_text').blur();
        document.getElementById('ther-book-an-appointment-magnifier').style.display='block'; //hide the spinner and show magnifier
        document.getElementById('ther-book-an-appointment-magnifier-spinner').style.display='none';
        if (document.getElementById('the_page_num').value==1)
            document.getElementById('ther-load-more-stores-button-wrapper').style.display='block';
        if (resp.the_user_input_address_lat_lng.is_error==1) {
            document.getElementById('ther_all_stores_list_html').innerHTML='';
            jQuery("<div></div>").html(resp.the_user_input_address_lat_lng.msg).dialog({
                title: 'Error',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            if (resp.the_user_input_address_lat_lng.msg.indexOf('Your session to Book an appointment has expired')!==-1) {
                setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},2500);
            }
        } else {
            regenerate_map_when_clicked=true;
            ther_book_an_appointment_initMap(resp.ther_all_stores_list_ordered, resp.the_user_input_address_lat_lng);
        }
    });
}

const ther_all_stores_list_and_user_address_lat_lng = (nonce)=>{
    return new Promise(resolve=>{
        jQuery.ajax({
            method:'POST',
            dataType:'JSON',
            data:{'ther-all-stores-list-and-user-address-lat-lng':1, 'the_user_input_address':document.getElementById('ther_book_an_appointment_enter_your_postcode_text').value, 'the_page_num':document.getElementById('the_page_num').value,'nonce':nonce},
            url: "/",
            success: (resp)=>{
                resolve(resp);
            }
        });
    });
}
export {btn_submit_to_nextstep_click_event, ther_book_an_appointment_use_my_location_click_event, ther_load_more_stores_button_click_event, ther_setup_stores_search_click_events};