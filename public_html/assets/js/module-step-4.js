const btn_submit_to_nextstep_click_event = (step_submitted_hash, all_fields2)=>{
    $('.container .row .col-12 .btn.btn-primary').click(function() {
        const the_this = $(this), all_fields = JSON.parse(all_fields2);
        the_this.prop('disabled', true);
        the_this.html('Finish & book your appointment &nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">');
        let the_data = {'ther-book-an-appointment-step-submitted':4,'ther-book-an-appointment-step-submitted-hash':step_submitted_hash};
        for (const i in all_fields) {
            if ($.inArray(all_fields[i], ['when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest', 'i_want_to_receive_kitchen_updates_offers']) !== -1) {
                the_data[all_fields[i]]=$('input[name="'+all_fields[i]+'"]:checked').val();
            } else
            the_data[all_fields[i]]=$('#'+all_fields[i]).val();
        }
        $.ajax({
            method:'POST',
            dataType:'JSON',
            data:the_data,
            url: "/",
            success: function (resp) {
                if (resp.is_error==1 || (resp.is_warning==1 && !Object.keys(resp.fields_with_error).length))
                $("<div></div>").html(resp.msg).dialog({
                    title: resp.is_error ? 'Error' : 'Warning',
                    modal: true,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {
                        Ok: function() {$(this).dialog('close');}
                    }
                });
                if (resp.is_error==1) {
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},2500);
                } else if (resp.is_warning==1) {
                    let f_has_warning, top_field_with_error;
                    for (const i in all_fields) {
                        if ((f_has_warning = all_fields[i] in resp.fields_with_error) && !top_field_with_error) {
                            top_field_with_error=all_fields[i];
                        }
                        if (all_fields[i]=='address_lookup_selected') {
                            all_fields[i]='address_lookup'; //show the validation on this one
                            if (f_has_warning) {
                                resp.fields_with_error['address_lookup'] = resp.fields_with_error['address_lookup_selected'];
                                delete resp.fields_with_error['address_lookup_selected'];
                                if (top_field_with_error == 'address_lookup_selected') top_field_with_error='address_lookup';
                            }
                        }
                        //the below "if" is for required radio/checkboxes inputs
                        if (false && $.inArray(all_fields[i], ['when_are_you_looking_to_change_your_kitchen', 'how_much_are_you_looking_to_invest']) > -1) {
                            //create the err_msgg container if not there
                            if (!$('input[name="'+all_fields[i]+'"]').eq(0).parent('label').parent('div').prev('div').children('div.err_msgg').length) {
                                $('input[name="'+all_fields[i]+'"]').eq(0).parent('label').parent('div').prev('div').append('<div class="err_msgg" style="font-size:14px;"></div>');
                            }
                            $('input[name="'+all_fields[i]+'"]').eq(0).parent('label').parent('div').prev('div').children('div.err_msgg').html(f_has_warning ? resp.fields_with_error[all_fields[i]] : '');
                        } else {
                            if (f_has_warning)  {
                                $('#'+all_fields[i]).addClass('border-danger-subtle');
                            } else {
                                $('#'+all_fields[i]).removeClass('border-danger-subtle');
                            }
                            //create the err_msgg container if not there
                            if (!$('#'+all_fields[i]).parent('div').children('div.err_msgg').length) {
                                $('#'+all_fields[i]).parent('div').append('<div class="err_msgg" style="font-size:14px;text-align:left;"></div>');
                            }
                            $('#'+all_fields[i]).parent('div').children('div.err_msgg').html(f_has_warning ? resp.fields_with_error[all_fields[i]] : '');
                        }
                    }
                    if (Object.keys(resp.fields_with_error).length)
                    $([document.documentElement, document.body]).animate({
                        scrollTop: $('input[name="'+top_field_with_error+'"]').offset().top-40
                    }, 700);
                    the_this.html('Finish & book your appointment');the_this.prop('disabled', false);
                } else {
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=1&step=5';},300);
                }
            }
        });
    });
}
const ther_setup_address_click_events = (address_lookup_nonce)=>{
    $('#enter-my-address-manual').click(function(e) {
        e.preventDefault();
        $(this).slideUp();
        $('#is_address_lookup').val(0);
        $('#address_lookup').parent('div').slideUp(400, ()=>{
            $('#address_lookup').parent('div').prev('div').slideUp(400, ()=>{
                $('#address_manual_house_number_or_name').parent('div').prev('div').slideDown(400, ()=>{
                    $('#address_manual_house_number_or_name').parent('div').slideDown(400, ()=>{
                        $('#address_manual_line1').parent('div').prev('div').slideDown(400, ()=>{
                            $('#address_manual_line1').parent('div').slideDown(400, ()=>{
                                $('#address_manual_line2').parent('div').prev('div').slideDown(400, ()=>{
                                    $('#address_manual_line2').parent('div').slideDown(400, ()=>{
                                        $('#address_manual_town').parent('div').prev('div').slideDown(400, ()=>{
                                            $('#address_manual_town').parent('div').slideDown(400, ()=>{
                                                $('#address_manual_postcode').parent('div').prev('div').slideDown(400, ()=>{
                                                    $('#address_manual_postcode').parent('div').slideDown(400, ()=>{
                                                        $('#back-to-address-finder').slideDown();
                                                    });
                                                });
                                            });
                                        });
                                    });
                                });
                            });
                        });
                    });
                });
            });
        });
    });
    $('#back-to-address-finder').click(function(e) {
        e.preventDefault();
        $(this).slideUp();
        $('#is_address_lookup').val(1);
        $('#address_manual_postcode').parent('div').slideUp(400, ()=>{
            $('#address_manual_postcode').parent('div').prev('div').slideUp(400, ()=>{
                $('#address_manual_town').parent('div').slideUp(400, ()=>{
                    $('#address_manual_town').parent('div').prev('div').slideUp(400, ()=>{
                        $('#address_manual_line2').parent('div').slideUp(400, ()=>{
                            $('#address_manual_line2').parent('div').prev('div').slideUp(400, ()=>{
                                $('#address_manual_line1').parent('div').slideUp(400, ()=>{
                                    $('#address_manual_line1').parent('div').prev('div').slideUp(400, ()=>{
                                        $('#address_manual_house_number_or_name').parent('div').slideUp(400, ()=>{
                                            $('#address_manual_house_number_or_name').parent('div').prev('div').slideUp(400, ()=>{
                                                $('#address_lookup').parent('div').prev('div').slideDown(400, ()=>{
                                                    $('#address_lookup').parent('div').slideDown(400, ()=>{
                                                        $('#enter-my-address-manual').slideDown();
                                                    });
                                                });
                                            });
                                        });
                                    });
                                });
                            });
                        });
                    });
                });
            });
        });
    });
    $('#address_manual_postcode').on('blur', function() {
        let the_html = $('#address_manual_house_number_or_name').val().trim(), the_val;
        the_html += (the_val=$('#address_manual_line1').val().trim()) ? (the_html ? ', ' : '')+the_val : '';
        the_html += (the_val=$('#address_manual_line2').val().trim()) ? (the_html ? ', ' : '')+the_val : '';
        the_html += (the_val=$('#address_manual_town').val().trim()) ? (the_html ? ', ' : '')+the_val : '';
        the_html += (the_val=$('#address_manual_postcode').val().trim()) ? (the_html ? ', ' : '')+the_val : '';
        the_html += (the_val=$(this).html()) ? (the_html ? ', ' : '')+the_val : '';
        $('#ther-book-an-appointment-summary-addressfull').html(the_html);
    });
    $('#address_lookup').on('keyup', (e)=>{
        if (e.keyCode == 13) { //on pressing Enter click the magnifier icon
            $('#address_lookup-magnifier').click();
        }
    });
    $('#address_lookup-magnifier').click((e)=>{
        e.preventDefault();
        if ($('#address_lookup').val().length < 5) {
            $("<div></div>").html('Please enter at least 5 characters postcode.').dialog({
                title: 'Error',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            return;
        }
        $('#address_lookup-resp').html('<div style="text-align:center;"><div class="spinner-border spinner-border-sm mt-5" style="width:4rem;height:4rem;"></div></div>');
        $('#address_lookup-magnifier').hide();
        $('#address_lookup-magnifier-spinner').show();
        $('#address_lookup-resp').slideDown(400,()=>{
            $.ajax({
                method:'POST',
                dataType:'html',
                data:{'ther-book-an-appointment-address_lookup':1, 'q':$('#address_lookup').val(),'nonce':address_lookup_nonce},
                url: "/",
                success: (resp)=>{
                    $('#address_lookup-resp').html(resp);
                    $('#address_lookup').addClass('mb-0');
                    if (resp.indexOf('Your session to Book an appointment has expired')!==-1) {
                        setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},2500);
                        return;
                    }
                    $('#address_lookup-magnifier-spinner').hide();
                    $('#address_lookup-magnifier').show();
                }
            });
        });
    });
    $(document).on('click','#address_lookup-resp ul li', function() {
        const the_html = $(this).html();
        $('#ther-book-an-appointment-summary-addressfull').html(the_html);
        $('#address_lookup_selected').val(the_html);
        $('#address_lookup-preview').html(the_html+'<div class="mt-3"><a class="fw-semibold text-decoration-underline" href="" id="address_lookup-edit">Edit address</a></div>');
        $('#address_lookup-resp').html('');
        $('#enter-my-address-manual').hide();
        $('#address_lookup-resp').hide();
        $('#address_lookup').removeClass('mb-0');
        $('#address_lookup-magnifier').hide();
        $('#address_lookup').hide();
        $('#address_lookup').parent('div').prev('div').hide();
        $('#address_lookup-preview').show();
        $('#address_lookup-resp').parent('div.col-12').children('div.err_msgg').html('');
    });
    $(document).on('click','#address_lookup-edit', function(e) {
        e.preventDefault();
        $('#ther-book-an-appointment-summary-addressfull').html('-');
        $('#address_lookup_selected').val('');
        $('#address_lookup-preview').html('');
        $('#address_lookup-preview').hide();
        $('#address_lookup').parent('div').prev('div').show();
        $('#address_lookup-magnifier').show();
        $('#address_lookup').show();
        $('#enter-my-address-manual').show();
    });
}
const ther_setup_other_htmlinputs_events = ()=>{
    $('#full_name, #email, #contact_number').on('blur', function() {
        $('#ther-book-an-appointment-summary-'+$(this).attr('id')).html($(this).val());
    });
    $('input[type="radio"][name="when_are_you_looking_to_change_your_kitchen"], input[type="radio"][name="how_much_are_you_looking_to_invest"]').click(function(e) {
        const the_name = $(this).attr('name');
        $('#clear_'+the_name).fadeIn();
        $('#ther-book-an-appointment-summary-'+the_name).html($(this).val());
    });
    $('#clear_when_are_you_looking_to_change_your_kitchen, #clear_how_much_are_you_looking_to_invest').click(function(e) {
        e.preventDefault();const the_name = $(this).attr('id').replace('clear_','');
        $('input[type="radio"][name="'+the_name+'"]').prop('checked', false);
        $('#ther-book-an-appointment-summary-'+the_name).html('-');
        $(this).fadeOut();
    });
}
export {btn_submit_to_nextstep_click_event, ther_setup_address_click_events, ther_setup_other_htmlinputs_events};