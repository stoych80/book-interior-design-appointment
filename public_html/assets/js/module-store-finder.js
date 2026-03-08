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
        the_this.html('Book appointment &nbsp;<span class="spinner-border spinner-border-sm" width="20" height="20">').prop('disabled', true);
        $.ajax({
            method:'POST',
            dataType:'text',
            data:{'ther-book-an-appointment-clicked':1, 'ther-pre-selected-postcode':$('#ther_book_an_appointment_enter_your_postcode_text').val(), 'ther-pre-selected-store':the_store,'nonce':step_submitted_hash},
            url: window.location.pathname,
            success: function (resp) {
                setTimeout(()=>{window.location='/?referer_internal=store-finder';},300);
            }
        });
    });
}
export default btn_submit_to_nextstep_click_event;