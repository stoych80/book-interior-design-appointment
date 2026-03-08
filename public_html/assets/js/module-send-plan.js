const all_input_events = (allowed_file_extensions)=>{
    $(document).on('mouseenter', 'svg.ther-bin-icon-file', e=>{
        $(e.currentTarget).tooltip();
    });
    $(document).on('click', 'svg.ther-bin-icon-file', e=>{
        const current_upload_file_col = $(e.currentTarget).parent('div.rounded-4').parent('div.col-12'), current_num_of_file_inputs = current_upload_file_col.parent('div.row').find('div.col-12 > label.border.border-2').parent('div.col-12').length;
        current_upload_file_col.slideUp(400,function() {
            if (current_num_of_file_inputs>=4) {
                $('#max_num_of_files_reached').slideUp(400,function() {
                    const the_this = $(this);
                    the_this.before('<div class="col-12 text-start" style="display:none;"><label class="border border-2 fw-semibold px-5 py-3"><span class="choose_file_text">Choose another file</span><input type="file" name="your_files[]" class="d-none" /></label></div>');
                    the_this.prev('div.col-12').slideDown();
                    the_this.remove();
                });
            } else if (current_num_of_file_inputs==2) {
                current_upload_file_col.next('div.col-12').find('span.choose_file_text').text('Choose file');
            }
            $(this).remove();
        });
    });
    $(document).on('change', 'input[type="file"][name="your_files[]"]', e=>{
        //If the user opens the file dialog and then cancels it, the length of the files will be 0 - in this case do not proceed (there is bin icon ability to remove selected files), here only add files if there are files selected.
        if(!e.target.files.length) return;
        if(e.target.files[0].size > 2097152) {
            $("<div></div>").html('File size is too large. Please upload a file less than 2MB.').dialog({
                title: 'File size is too large',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            e.target.value = '';
            return;
        }
        const allowed_extensions = JSON.parse(allowed_file_extensions), file_extension = e.target.files[0].name.split('.').pop().toLowerCase();
        if(!allowed_extensions.includes(file_extension)) {
            $("<div></div>").html('Invalid file type. Please upload a file with one of the following extensions: ' + allowed_extensions.join(', ')+'.').dialog({
                title: 'Invalid file type',
                modal: true,
                width:$(window).width() < 610 ? $(window).width()-40 : 600,
                buttons: {
                    Ok: function() {$(this).dialog('close');}
                }
            });
            e.target.value = '';
            return;
        }
        const current_upload_file_col = $(e.currentTarget).parent('label.border.border-2').parent('div.col-12'), current_num_of_file_inputs = current_upload_file_col.parent('div.row').find('div.col-12 > label.border.border-2').length;
        //duplicate the upload file column and add it after the current one
        current_upload_file_col.after(current_num_of_file_inputs < 4 ? '<div class="col-12 text-start"><label class="border border-2 fw-semibold px-5 py-3"><span class="choose_file_text">Choose another file</span><input type="file" name="your_files[]" class="d-none" /></label></div>' : '<div class="col-12" id="max_num_of_files_reached"><div class="rounded-4 mb-3 p-4" style="height:48px;background-color:#FFFADF;">You\'ve reached the max number of files (4)</div></div>');
        const new_file_col = current_upload_file_col.next('div.col-12');
        new_file_col.hide().slideDown();
        //after the duplicated column is sorted, in the current one add the grey rectangle with the file name and bin icon on it.
        current_upload_file_col.find('label.border.border-2').hide();
        current_upload_file_col.prepend('<div class="rounded-4 mb-3 p-4" style="height:48px;background-color:#F4F4F4;"><div class="float-start lh-sm">'+e.target.files[0].name+'</div> <svg class="float-end ther-bin-icon-file" style="cursor:pointer;" title="Remove the file" width="16" height="18" viewBox="0 0 16 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.53838 0.599609L9.46162 0.599609C9.6493 0.599609 9.81276 0.599609 9.9667 0.623826C10.2666 0.671863 10.551 0.789414 10.7973 0.967074C11.0436 1.14473 11.2449 1.37757 11.3851 1.64696C11.4577 1.78534 11.5088 1.94015 11.5684 2.11745L11.6644 2.40718C11.7307 2.64256 11.8747 2.84854 12.0731 2.99148C12.2715 3.13442 12.5125 3.20589 12.7568 3.1942H15.3514C15.5234 3.1942 15.6884 3.26254 15.81 3.38419C15.9317 3.50583 16 3.67082 16 3.84285C16 4.01488 15.9317 4.17987 15.81 4.30152C15.6884 4.42316 15.5234 4.4915 15.3514 4.4915L0.648649 4.4915C0.476616 4.4915 0.31163 4.42316 0.189985 4.30152C0.0683395 4.17987 0 4.01488 0 3.84285C0 3.67082 0.0683395 3.50583 0.189985 3.38419C0.31163 3.26254 0.476616 3.1942 0.648649 3.1942L3.32108 3.1942C3.55209 3.18866 3.77524 3.10925 3.95782 2.96761C4.14039 2.82597 4.27278 2.62956 4.33557 2.40718L4.43243 2.11745C4.49124 1.94015 4.54227 1.78534 4.61405 1.64696C4.75433 1.37747 4.95576 1.14456 5.20221 0.966896C5.44866 0.789229 5.73328 0.671737 6.0333 0.623826C6.18724 0.599609 6.3507 0.599609 6.53751 0.599609H6.53838ZM5.41232 3.1942C5.47305 3.07527 5.52368 2.95145 5.56368 2.82404L5.65016 2.56458C5.72887 2.32847 5.74703 2.28091 5.76519 2.24631C5.81188 2.15637 5.87899 2.07862 5.96115 2.0193C6.0433 1.95997 6.13821 1.92072 6.23827 1.90469C6.35101 1.89517 6.46424 1.89257 6.5773 1.89691L9.4227 1.89691C9.67178 1.89691 9.72368 1.89864 9.76173 1.90556C9.86171 1.9215 9.95656 1.96062 10.0387 2.01979C10.1209 2.07896 10.188 2.15653 10.2348 2.24631C10.253 2.28091 10.2711 2.32847 10.3498 2.56545L10.4363 2.82491L10.4701 2.92177C10.5038 3.01691 10.5436 3.10685 10.5877 3.1942L5.41232 3.1942Z" fill="#B90D0D"/><path d="M2.73755 5.962C2.72608 5.79031 2.64688 5.63021 2.51737 5.51692C2.38786 5.40362 2.21865 5.34642 2.04696 5.35789C1.87527 5.36936 1.71517 5.44856 1.60188 5.57807C1.48859 5.70758 1.43138 5.8768 1.44285 6.04848L1.84415 12.061C1.91766 13.1698 1.97734 14.0658 2.11744 14.7698C2.26361 15.5006 2.51096 16.1112 3.02296 16.5895C3.53409 17.0686 4.16026 17.2753 4.89971 17.3713C5.61063 17.4647 6.50836 17.4647 7.62058 17.4647H8.3808C9.49215 17.4647 10.3907 17.4647 11.1017 17.3713C11.8403 17.2753 12.4664 17.0686 12.9784 16.5895C13.4896 16.1112 13.7369 15.4997 13.8831 14.7698C14.0232 14.0666 14.082 13.1698 14.1564 12.061L14.5577 6.04848C14.5691 5.8768 14.5119 5.70758 14.3986 5.57807C14.2853 5.44856 14.1252 5.36936 13.9536 5.35789C13.7819 5.34642 13.6127 5.40362 13.4831 5.51692C13.3536 5.63021 13.2744 5.79031 13.263 5.962L12.8651 11.9296C12.7873 13.0945 12.7319 13.9058 12.6108 14.5155C12.4924 15.1079 12.328 15.421 12.0919 15.6424C11.855 15.8638 11.5315 16.0074 10.933 16.0852C10.3164 16.1657 9.50339 16.1674 8.33496 16.1674H7.66555C6.49798 16.1674 5.68501 16.1657 5.0675 16.0852C4.46901 16.0074 4.14555 15.8638 3.90858 15.6424C3.67247 15.421 3.50815 15.1079 3.38966 14.5164C3.26858 13.9058 3.21323 13.0945 3.13539 11.9287L2.73755 5.962Z" fill="#B90D0D"/><path d="M5.77106 7.52179C5.94216 7.50464 6.11307 7.55614 6.24622 7.66496C6.37937 7.77378 6.46386 7.93102 6.48111 8.10211L6.91355 12.4264C6.92621 12.5952 6.87245 12.7621 6.76374 12.8918C6.65502 13.0214 6.49995 13.1035 6.3316 13.1204C6.16326 13.1373 5.99496 13.0878 5.86261 12.9824C5.73026 12.877 5.64434 12.724 5.62317 12.5562L5.19073 8.23184C5.17359 8.06074 5.22509 7.88983 5.33391 7.75668C5.44273 7.62353 5.59997 7.53905 5.77106 7.52179ZM10.2251 7.52179C10.396 7.53905 10.5531 7.62342 10.6619 7.75637C10.7707 7.88933 10.8223 8.06002 10.8054 8.23098L10.373 12.5553C10.3516 12.7228 10.2656 12.8754 10.1334 12.9806C10.0012 13.0857 9.83323 13.1352 9.66515 13.1184C9.49707 13.1016 9.34217 13.0199 9.23339 12.8907C9.1246 12.7615 9.07052 12.5949 9.08263 12.4264L9.51506 8.10211C9.53232 7.93119 9.61669 7.77409 9.74964 7.66529C9.8826 7.55649 10.0542 7.50489 10.2251 7.52179Z" fill="#B90D0D"/></svg></div>');
    });

    $(document).on('mouseenter', 'svg.ther-bin-icon-url', e=>{
        $(e.currentTarget).tooltip();
    });
    $(document).on('click', 'svg.ther-bin-icon-url', e=>{
        $(e.currentTarget).parent('div.col-12').slideUp(400,function() {
            $(this).remove();
        });
        $('button.add_another_url').prop('disabled', false);
    });
    $(document).on('click', 'button.add_another_url', e=>{
        const prev_url_col = $(e.currentTarget).parent('div.col-12').prev('div.col-12');
        prev_url_col.after(prev_url_col.prop('outerHTML'));
        prev_url_col.next('div.col-12').find('div.err_msgg').remove();
        prev_url_col.next('div.col-12').find('input[type="text"][name="url_link[]"]').removeClass('border-danger-subtle');
        prev_url_col.next('div.col-12').hide().slideDown();
        prev_url_col.find('svg.ther-bin-icon-url').slideDown();
        if (prev_url_col.parent('div.row').find('div.col-12 > input[type="text"][name="url_link[]"]').parent('div.col-12').length>=2) {
            $(e.currentTarget).prop('disabled', true);
        }
    });
    $("form#send-your-plans-form").submit(function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        $.ajax({
            method: 'POST',
            dataType:'JSON',
            data: formData,
            url: window.location.pathname,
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
                    setTimeout(()=>{window.location=window.location.pathname;},9500);
                } else if (resp.is_warning==1) {
                    let f_has_warning, top_field_with_error;
                    for (const f_tovalidate of ['your_files', 'url_link', 'your_name', 'email', 'postcode']) {
                        if ((f_has_warning = f_tovalidate in resp.fields_with_error) && !top_field_with_error) {
                            top_field_with_error=f_tovalidate=='your_files' || f_tovalidate=='url_link' ? f_tovalidate+'[]' : f_tovalidate;
                        }
                        //the below "if" is for required radio/checkboxes inputs
                        if (false && $.inArray(f_tovalidate, ['i_want_to_receive_kitchen_updates_offers']) > -1) {
                            //create the err_msgg container if not there
                            if (!$('input[name="'+f_tovalidate+'"]').eq(0).parent('label').parent('div').prev('div').children('div.err_msgg').length) {
                                $('input[name="'+f_tovalidate+'"]').eq(0).parent('label').parent('div').prev('div').append('<div class="err_msgg" style="font-size:14px;"></div>');
                            }
                            $('input[name="'+f_tovalidate+'"]').eq(0).parent('label').parent('div').prev('div').children('div.err_msgg').html(f_has_warning ? resp.fields_with_error[f_tovalidate] : '');
                        } else if (f_tovalidate=='your_files') { //this and url_link are numeric array
                            $('input[type="file"][name="your_files[]"]').each((kk,el)=>{
                                if (f_has_warning && kk in resp.fields_with_error[f_tovalidate]) {
                                    $(el).parent('label.border.border-2').prev('div.rounded-4').addClass('border-danger-subtle');
                                    //create the err_msgg container if not there
                                    if (!$(el).parent('label.border.border-2').parent('div.col-12').children('div.err_msgg').length) {
                                        $(el).parent('label.border.border-2').parent('div.col-12').append('<div class="err_msgg" style="font-size:14px;"></div>');
                                    }
                                    $(el).parent('label.border.border-2').parent('div.col-12').children('div.err_msgg').html(resp.fields_with_error[f_tovalidate][kk]);
                                } else {
                                    $(el).parent('label.border.border-2').prev('div.rounded-4').removeClass('border-danger-subtle');
                                    $(el).parent('label.border.border-2').parent('div.col-12').children('div.err_msgg').html('');
                                }
                            });
                        } else if (f_tovalidate=='url_link') {
                            $('input[type="text"][name="url_link[]"]').each((kk,el)=>{
                                if (f_has_warning && kk in resp.fields_with_error[f_tovalidate]) {
                                    $(el).addClass('border-danger-subtle');
                                    //create the err_msgg container if not there
                                    if (!$(el).parent('div.col-12').children('div.err_msgg').length) {
                                        $(el).parent('div.col-12').append('<div class="err_msgg" style="font-size:14px;"></div>');
                                    }
                                    $(el).parent('div.col-12').children('div.err_msgg').html(resp.fields_with_error[f_tovalidate][kk]);
                                } else {
                                    $(el).removeClass('border-danger-subtle');
                                    $(el).parent('div.col-12').children('div.err_msgg').html('');
                                }
                            });
                        } else {
                            if (f_has_warning)  {
                                $('#'+f_tovalidate).addClass('border-danger-subtle');
                            } else {
                                $('#'+f_tovalidate).removeClass('border-danger-subtle');
                            }
                            //create the err_msgg container if not there
                            if (!$('#'+f_tovalidate).parent('div.col-12').children('div.err_msgg').length) {
                                $('#'+f_tovalidate).parent('div.col-12').append('<div class="err_msgg" style="font-size:14px;text-align:left;"></div>');
                            }
                            $('#'+f_tovalidate).parent('div.col-12').children('div.err_msgg').html(f_has_warning ? resp.fields_with_error[f_tovalidate] : '');
                        }
                    }
                    if (Object.keys(resp.fields_with_error).length)
                    $([document.documentElement, document.body]).animate({
                        scrollTop: $('input[name="'+top_field_with_error+'"]').offset().top-40
                    }, 700);
                    $('button#send-your-plans-but').html('Send your plans').prop('disabled', false);
                } else {
                    setTimeout(()=>{window.location='?ther-send-plan-submitted=1';},300);
                }
            },
            cache: false,
            contentType: false,
            processData: false
        });
    });
    $(document).on('click', 'button#send-your-plans-but', e=>{
        $(e.currentTarget).html($(e.currentTarget).text()+'&nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">').prop('disabled', true);
        $("form#send-your-plans-form").submit();
    });
}
export default all_input_events;