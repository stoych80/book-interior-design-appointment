const btn_submit_to_nextstep_click_event = (step_submitted_hash)=>{
    $('.container .row .col .btn.btn-primary').click(function() {
        const the_this = $(this);the_this.html(the_this.text()+'&nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">').prop('disabled', true);
        $.ajax({
            method:'POST',
            dataType:'text',
            data:{'ther-book-an-appointment-step-submitted':1, 'ther-book-an-appointment-service-type':the_this.attr('ther-book-an-appointment-service-type'),'ther-book-an-appointment-step-submitted-hash':step_submitted_hash},
            url: "/",
            success: (resp)=>{
                if (resp.indexOf('Your session to Book an appointment has expired')!==-1) {
                    $("<div></div>").html(resp).dialog({
                        title: 'Session Expired',
                        modal: true,
                        width:$(window).width() < 610 ? $(window).width()-40 : 600,
                        buttons: {
                            Ok: function() {$(this).dialog('close');}
                        }
                    });
                    setTimeout(()=>{window.location='?ther-book-an-appointment-next-step=0';},2500);
                    return;
                }
                window.location='?ther-book-an-appointment-next-step=1&step=2';
            }
        });
    });
}
export {btn_submit_to_nextstep_click_event};