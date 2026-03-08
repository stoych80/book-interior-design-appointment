const btn_submit_to_nextstep_click_event = (step_submitted_hash)=>{
    $('.container .row .col-12 .btn.btn-primary').click(function() {
        const the_this = $(this);
        the_this.html('Confirm date & time &nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">');
        the_this.prop('disabled', true);
        $.ajax({
            method:'POST',
            dataType:'JSON',
            data:{'ther-book-an-appointment-step-submitted':3,'ther-book-an-appointment-selected-date':$('#ther-book-an-appointment-selected-date2').val(),'ther-book-an-appointment-step-submitted-hash':step_submitted_hash},
            url: "/",
            success: (resp)=>{
                if (resp.is_error==1 || resp.is_warning==1)
                $("<div></div>").html(resp.msg).dialog({
                    title: resp.is_error ? 'Error' : 'Warning',
                    modal: true,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {
                        Ok: function() {$(this).dialog('close');}
                    }
                });
                if (resp.is_error==1) {
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},4000);
                } else if (resp.is_warning==1) {
                    the_this.html('Confirm date & time');
                    the_this.prop('disabled', false);
                    the_this.slideUp();
                    const the_this2 = $('.xdsoft_calendar > table td.xdsoft_date.xdsoft_current');
                    const cal_date = new Date();
                    cal_date.setFullYear(the_this2.attr('data-year'), the_this2.attr('data-month'), the_this2.attr('data-date'));
                    dates_remaining_slots_cache[cal_date.toLocaleDateString('en-GB')+' 00:00'] = 0;
                    the_this2.removeClass('xdsoft_current').addClass('xdsoft_disabled');
                    $('.xdsoft_time_variant > .xdsoft_time.xdsoft_current').removeClass('xdsoft_current');
                    $('.xdsoft_time_variant > .xdsoft_time').addClass('xdsoft_disabled');
                } else {
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=1&step=4';},300);
                }
            }
        });
    });
}
const ther_setup_calendar_fetch = (cal_event_time_slots_count, fetch_unavailable_time_slots_nonce)=>{
    const uk_bank_holidays_url = 'https://www.gov.uk/bank-holidays.json';
    let dates_remaining_slots_cache={};
    fetch(uk_bank_holidays_url).then(res => res.json()).then((bank_holidays_data) => {
        let minDate=new Date(), minDate_y_m_d, maxDate, days_added=0, is_bank_holiday, disabledDates_bankholidays=[], tooearly_days=[], bankholidays_tobe_excluded=['Good Friday', 'Easter Monday', 'Christmas Day', 'Boxing Day']; //minDate starts in 2 working days excluding only these UK bank holidays
        minDate.setHours(0);minDate.setMinutes(0);minDate.setSeconds(0);
        for (let i = 0; i < bank_holidays_data['england-and-wales']['events'].length; i++) {
            if ($.inArray(bank_holidays_data['england-and-wales']['events'][i]['title'], bankholidays_tobe_excluded) > -1)
            disabledDates_bankholidays.push((new Date(bank_holidays_data['england-and-wales']['events'][i]['date'])).toLocaleDateString('en-GB'));
        }
        while (days_added < 3) {
            minDate.setDate(minDate.getDate() + 1);
            minDate_y_m_d = minDate.toISOString().slice(0, 10);
            //check if it is not a bank holiday
            is_bank_holiday=false;
            for (let i = 0; i < bank_holidays_data['england-and-wales']['events'].length && !is_bank_holiday; i++) {
                if (bank_holidays_data['england-and-wales']['events'][i]['date']==minDate_y_m_d && $.inArray(bank_holidays_data['england-and-wales']['events'][i]['title'], bankholidays_tobe_excluded) > -1) {
                    is_bank_holiday=true;
                }
            }
            if (!is_bank_holiday) {
                if (days_added<2)
                tooearly_days.push(minDate_y_m_d);
                days_added++;
            }
        }
        maxDate = new Date(minDate);
        maxDate.setMonth(maxDate.getMonth() + 6); // ending in 6 months
        maxDate.setHours(23);maxDate.setMinutes(59);maxDate.setSeconds(59);
        let is_monthoryear_lastselected = true, is_date_lastselected=false, selecteddate_unavailable_slots=[];
        $('#ther-book-an-appointment-the-calendar').datetimepicker({
            onGenerate: async function(ct) {
                let i, the_this, cal_date, off_day_text, cal_current_page_weekdays=[];
                $(this).find('.xdsoft_calendar > table td.xdsoft_date').each(function(ii, obj) {
                    the_this = $(this);off_day_text=null;
                    cal_date = new Date();
                    cal_date.setFullYear(the_this.attr('data-year'), the_this.attr('data-month'), the_this.attr('data-date'));
                    if ($.inArray(cal_date.toLocaleDateString('en-GB'), disabledDates_bankholidays) > -1) {
                        off_day_text='Bank Holiday';
                    }
                    if (!off_day_text && $.inArray(cal_date.toISOString().slice(0, 10), tooearly_days) > -1)
                        off_day_text='Too early';

                    if (off_day_text) {
                        //the_this.append('<div class="d-none d-sm-block">'+off_day_text+'</div>');
                    } else if (cal_date >= minDate && cal_date <= maxDate) {
                        cal_current_page_weekdays.push(cal_date);
                        the_this.children('div').addClass('ther-xdsoft_date-innerwrap');
                        the_this.children('div').addClass('position-relative');
                        the_this.children('div.ther-xdsoft_date-innerwrap').html('<div class="position-absolute"><span class="spinner-border spinner-border-sm" width="20" height="20"></span></div>');
                        the_this.addClass('xdsoft_disabled');
                    }
                });
                the_this = $(this);
                if (is_monthoryear_lastselected)
                    the_this.find('.xdsoft_calendar > table td.xdsoft_date.xdsoft_current').removeClass('xdsoft_current');
                if (is_date_lastselected || is_monthoryear_lastselected)
                    the_this.find('.xdsoft_time_variant > .xdsoft_time.xdsoft_current').removeClass('xdsoft_current');
                else if (selecteddate_unavailable_slots.length) {
                    the_this.find('.xdsoft_time_variant > .xdsoft_time').filter(function() {
                        const the_this2 = $(this);
                        return $.inArray((the_this2.attr('data-hour')<10 ? '0' : '')+the_this2.attr('data-hour')+':'+(the_this2.attr('data-minute')<10 ? '0' : '')+the_this2.attr('data-minute'), selecteddate_unavailable_slots) > -1;
                    }).addClass('xdsoft_disabled').remove();
                }

                //If no date is selected disable all time slots
                if (!the_this.find('.xdsoft_calendar > table td.xdsoft_date').hasClass('xdsoft_current'))
                the_this.find('.xdsoft_time_variant > .xdsoft_time').addClass('xdsoft_disabled');

                //Change the text in each time slot to show it our format i.e. 1pm
                the_this.find('.xdsoft_time_variant > .xdsoft_time').each(function(ii, obj) {
                    the_this = $(this);
                    const datee = new Date();
                    datee.setHours(the_this.attr('data-hour'));
                    datee.setMinutes(the_this.attr('data-minute'));
                    the_this.text(datee.toLocaleTimeString("en-GB", {hour12: true, hour:'numeric'}).replace(' ',''));
                });

                if ($('#ther-book-an-appointment-the-calendar-spinner').length)
                $('#ther-book-an-appointment-the-calendar-spinner').remove();
                for (let k of cal_current_page_weekdays) {
                    off_day_text=null;
                    the_this=$('.xdsoft_calendar > table td.xdsoft_date[data-date="'+k.getDate()+'"][data-month="'+k.getMonth()+'"][data-year="'+k.getFullYear()+'"]' );
                    if (!the_this.length) continue;
                    i=k.toLocaleDateString('en-GB')+' 00:00';
                    if (!(i in dates_remaining_slots_cache)) {
                        const resp = await ther_book_an_appointment_fetch_unavailable_time_slots(i, fetch_unavailable_time_slots_nonce);
                        dates_remaining_slots_cache[i]=cal_event_time_slots_count - resp.unavailable_slots.length;
                        if (resp.is_error || resp.is_warning) {
                            //off_day_text=resp.is_warning && dates_remaining_slots_cache[i] == 0 ? '0 <span class="d-none d-sm-inline">Slots</span>' : resp.msg;
                            dates_remaining_slots_cache[i] = 0;
                        }
                    }
                    // if (!off_day_text)
                    // off_day_text=dates_remaining_slots_cache[i]+' <span class="d-none d-sm-inline">Slot'+(dates_remaining_slots_cache[i]!=1 ? 's' : '')+'</span>';
                    the_this.children('div.ther-xdsoft_date-innerwrap').children('div').html(the_this.attr('data-date')/*+'<div>'+off_day_text+'</div>'*/);
                    if (dates_remaining_slots_cache[i]>0) {
                        the_this.removeClass('xdsoft_disabled');
                    }
                }
            },
            onSelectDate: async function(ct,$i) {
                $('<div id="spinner-dialogg"></div>').html('<div class="spinner-border spinner-border-md" style="width:4rem;height:4rem;"></div>').dialog({
                    title: 'Fetching available time slots...',
                    modal: true,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {}
                });
                $('.container .row .col-12 .btn.btn-primary').slideUp();
                selecteddate_unavailable_slots=[];
                is_date_lastselected = true;
                is_monthoryear_lastselected=false;
                const resp = await ther_book_an_appointment_fetch_unavailable_time_slots($i.val(), fetch_unavailable_time_slots_nonce);
                $('#spinner-dialogg').remove();
                const dateParts = $i.val().split(' ')[0].split('/');
                $('#ther-book-an-appointment-selected-date').text(new Date(+dateParts[2], dateParts[1] - 1, +dateParts[0]).toLocaleDateString('en-GB', {weekday:'short', day:'numeric', month:'short'}));
                if (resp.is_error || resp.is_warning)
                $("<div></div>").html(resp.msg).dialog({
                    title: resp.is_error ? 'Error' : (resp.is_warning ? 'Warning' : 'Now select time slot.'),
                    modal: true,
                    width:$(window).width() < 610 ? $(window).width()-40 : 600,
                    buttons: {
                        Ok: function() {$(this).dialog('close');}
                    }
                });
                if (resp.is_error==1) {
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},2000);return;
                }
                if (resp.is_warning==1) {
                    let the_this = $(this);
                    the_this.find('.xdsoft_time_variant > .xdsoft_time.xdsoft_current').removeClass('xdsoft_current');
                    the_this.find('.xdsoft_time_variant > .xdsoft_time').addClass('xdsoft_disabled');
                    the_this = the_this.find('.xdsoft_calendar > table td.xdsoft_date.xdsoft_current');
                    const cal_date = new Date();
                    cal_date.setFullYear(the_this.attr('data-year'), the_this.attr('data-month'), the_this.attr('data-date'));
                    dates_remaining_slots_cache[cal_date.toLocaleDateString('en-GB')+' 00:00'] = 0;
                    the_this.removeClass('xdsoft_current').addClass('xdsoft_disabled');return;
                }
                selecteddate_unavailable_slots=resp.unavailable_slots;
                if (resp.unavailable_slots.length) {
                    $(this).find('.xdsoft_time_variant > .xdsoft_time').filter(function() {
                        const the_this2 = $(this);
                        return $.inArray((the_this2.attr('data-hour')<10 ? '0' : '')+the_this2.attr('data-hour')+':'+(the_this2.attr('data-minute')<10 ? '0' : '')+the_this2.attr('data-minute'), selecteddate_unavailable_slots) > -1;
                    }).addClass('xdsoft_disabled').remove();
                }
                if (!$('.xdsoft_datetimepicker .xdsoft_timepicker.active').prev('#ther-xdsoft_date-available-time-slots').length)
                $('.xdsoft_datetimepicker .xdsoft_timepicker.active').before('<div class="row mt-5 mb-4" id="ther-xdsoft_date-available-time-slots" style="float:left;width:100%;display:none;"><div class="col-7 col-sm-6 fw-semibold text-start"><span class="fs-1 d-none d-sm-block">Available time slots</span><span class="fs-2 d-sm-none">Available time slots</span></div><div class="col-5 col-sm-6 text-end"><svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.99961 2.79935V5.99935L8.13294 7.06602M11.3329 5.99935C11.3329 8.94487 8.94513 11.3327 5.99961 11.3327C3.05409 11.3327 0.666276 8.94487 0.666276 5.99935C0.666276 3.05383 3.05409 0.666016 5.99961 0.666016C8.94513 0.666016 11.3329 3.05383 11.3329 5.99935Z" stroke="#333333" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg> <span class="d-none d-sm-inline-block">Approx 2 hours</span><span class="d-sm-none fs-5">Approx 2 hours</span></div></div>');
                $('.xdsoft_datetimepicker .xdsoft_timepicker.active').prev('#ther-xdsoft_date-available-time-slots').slideDown(400, ()=>{
                    $('.xdsoft_datetimepicker .xdsoft_timepicker.active').slideDown(400, ()=>{
                        $([document.documentElement, document.body]).animate({
                            scrollTop: $('.xdsoft_datetimepicker .xdsoft_timepicker.active').offset().top-50
                        }, 1500);
                    });
                });
            },
            onSelectTime:function(current_time,$input) {
                const dateParts3 = $input.val().split(' '), dateParts2 = dateParts3[1].split(':'), dateParts = dateParts3[0].split('/'), date_obj = new Date(+dateParts[2], dateParts[1] - 1, +dateParts[0], dateParts2[0], dateParts2[1], 0);
                $('#ther-book-an-appointment-selected-date').text(date_obj.toLocaleDateString('en-GB', {weekday:'short', day:'numeric', month:'short'})+' at '+date_obj.toLocaleTimeString("en-GB", {hour12: true, hour:'numeric'}).replace(' ',''));
                $('#ther-book-an-appointment-selected-date2').val($input.val());
                $('.container .row .col-12 .btn.btn-primary').slideDown(400, ()=>{
                    $([document.documentElement, document.body]).animate({
                        scrollTop: $('.container .row .col-12 .btn.btn-primary').offset().top-50
                    }, 1500);
                });
                is_date_lastselected = false;
                is_monthoryear_lastselected=false;
            },
            onChangeMonth:function(current_time,$input) {
                $('#ther-book-an-appointment-selected-date').text('');
                $('.container .row .col-12 .btn.btn-primary').slideUp();
                selecteddate_unavailable_slots=[];
                $('.xdsoft_datetimepicker .xdsoft_timepicker.active').slideUp(400, ()=>{
                    $('.xdsoft_datetimepicker .xdsoft_timepicker.active').prev('#ther-xdsoft_date-available-time-slots').slideUp();
                });
                is_date_lastselected = false;
                is_monthoryear_lastselected=true;
            },
            onChangeYear:function(current_time,$input) {
                $('#ther-book-an-appointment-selected-date').text('');
                $('.container .row .col-12 .btn.btn-primary').slideUp();
                selecteddate_unavailable_slots=[];
                $('.xdsoft_datetimepicker .xdsoft_timepicker.active').slideUp(400, ()=>{
                    $('.xdsoft_datetimepicker .xdsoft_timepicker.active').prev('#ther-xdsoft_date-available-time-slots').slideUp();
                });
                is_date_lastselected = false;
                is_monthoryear_lastselected=true;
            },
            yearStart:minDate.getFullYear(),
            yearEnd:maxDate.getFullYear(),
            // startDate:minDate,
            minDate:minDate,
            maxDate:maxDate,
            disabledDates:disabledDates_bankholidays,
            minTime:'09:00',
            maxTime:'19:00',
            todayButton:false,
            defaultSelect:false,
            closeOnDateSelect:false,
            validateOnBlur:false,
            closeOnWithoutClick :false,
            scrollMonth:false,
            scrollTime:false,
            scrollInput:false,
            timepickerScrollbar:false,
            inline:true,
            dayOfWeekStart:1,
            format:'d/m/Y H:i',
            formatTime:'H:i',
            formatDate:'d/m/Y'
        });
    }).catch(res=>{
        $("<div></div>").html(res+' from '+uk_bank_holidays_url+'. Please try again later.').dialog({
            modal: true,
            width:$(window).width() < 610 ? $(window).width()-40 : 600,
            buttons: {
                Ok: function() {$(this).dialog('close');}
            }
        });
    });
}

const ther_book_an_appointment_fetch_unavailable_time_slots = (the_date, nonce)=>{
    return new Promise((resolve)=>{
        $.ajax({
            method:'POST',
            dataType:'JSON',
            data:{'ther-book-an-appointment-fetch-unavailable-time-slots':1,'the-date':the_date,'nonce':nonce},
            url: "/",
            success: (resp)=>{
                resolve(resp);
            }
        });
    });
}
export {btn_submit_to_nextstep_click_event, ther_setup_calendar_fetch};