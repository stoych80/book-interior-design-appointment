<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
require_once '../../private/include/client/classes/Kitchens/AbstractKitchensInterface.php';
use TheR\Kitchens\AbstractKitchensInterface;

include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/before_html.inc';
?><!doctype html>
<html lang="en">
<head>
   <title>Booking FAQs | Kitchens by Mysite</title>
   <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'html_head.inc'; ?>
    <script>
        //https://developers.google.com/tag-platform/tag-manager/datalayer
        const utmParameters = {};
        let device_type;
        const TheRSendToGTMdataLayer = (event, question_section_label=null, question_label=null)=>{
            window.dataLayer = window.dataLayer || []
            if (!device_type) {
                const width = (window.innerWidth > 0) ? window.innerWidth : screen.width;
                if (width>=992) {
                    device_type = 'desktop';
                } else if (width>=576) {
                    device_type = 'tablet';
                } else {
                    device_type = 'mobile';
                }
            }
            dataLayer.push({
                'event': event,
                'pagePath': 'https://www.googleanalytics.dev/booking-faqs',
                'pageTitle': 'Booking FAQs | Kitchens by Mysite',
                'device_type': device_type,
                'OS_version': '<?=$_SERVER['HTTP_USER_AGENT'] ?? '';?>',
                'user_type': 'visitor',
                'timestamp': Math.floor(Date.now() / 1000),
                ...(question_section_label && question_label ? {
                    'question_section_label': question_section_label,
                    'question_label': question_label
                } : {}),
                ...utmParameters
            });
        }
        <?php 
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $param) {
        if (($_GET[$param] ?? '')!='' && is_string($_GET[$param])) { ?>
            utmParameters.<?=$param;?> = '<?=htmlspecialchars(strip_tags($_GET[$param]));?>';
        <?php } } ?>
        if (Object.keys(utmParameters).length)
        TheRSendToGTMdataLayer('utm_parameters');
    </script>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0], j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f); })(window,document,'script','dataLayer','<?=AbstractKitchensInterface::GTM_CONTAINER_KEY;?>');</script>
    <!-- End Google Tag Manager -->
   <script>
    jQuery(($)=>{
        $(document).on("click",".ui-accordion > h3.ui-accordion-header:not(.ui-corner-all)",function() {
            const the_this = $(this);
            TheRSendToGTMdataLayer('booking_faqs_question_expanded', the_this.parent('.ui-accordion').prev('h3.mb-4').text().trim(), the_this.text().trim());
        });
        $(".ther-accordion").accordion({
            active:false,
            collapsible:true,
            heightStyle:'content',
            activate: (event, ui)=>{
                if(!$.isEmptyObject(ui.newHeader.offset()) && ui.newHeader.offset().top < $(document).scrollTop()) {
                    $('html:not(:animated), body:not(:animated)').animate({scrollTop: ui.newHeader.offset().top}, 'slow');
                }
            },
            beforeActivate: function(event, ui) { // The accordion remains open if the user clicks on another accordion
                // The accordion believes a panel is being opened
                let currHeader, currContent;
                if (ui.newHeader[0]) {
                    currHeader  = ui.newHeader;
                    currContent = currHeader.next('.ui-accordion-content');
                // The accordion believes a panel is being closed
                } else {
                    currHeader  = ui.oldHeader;
                    currContent = currHeader.next('.ui-accordion-content');
                }
                // Since we've changed the default behavior, this detects the actual status
                const isPanelSelected = currHeader.attr('aria-selected') == 'true';

                // Toggle the panel's header
                currHeader.toggleClass('ui-corner-all',isPanelSelected).toggleClass('accordion-header-active ui-state-active ui-corner-top',!isPanelSelected).attr('aria-selected',((!isPanelSelected).toString()));

                // Toggle the panel's icon
                currHeader.children('.ui-icon').toggleClass('ui-icon-triangle-1-e',isPanelSelected).toggleClass('ui-icon-triangle-1-s',!isPanelSelected);

                // Toggle the panel's content
                currContent.toggleClass('accordion-content-active',!isPanelSelected)    
                if (isPanelSelected) { currContent.slideUp(); }  else { currContent.slideDown(); }

                return false; // Cancels the default action
            }
        });
    });
   </script>
   <style>
        #maincontent .container {
            max-width:595px;
        }
        .ui-icon, .ui-widget-content .ui-icon, .ui-state-active .ui-icon, .ui-state-focus .ui-icon, .ui-state-hover .ui-icon {
            background-image: url("data:image/svg+xml,%3Csvg%20width%3D%2214%22%20height%3D%228%22%20viewBox%3D%220%200%2014%208%22%20fill%3D%22none%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Cpath%20d%3D%22M0.851402%200.601597C1.02004%200.432954%201.21972%200.348632%201.45042%200.348632C1.68068%200.348632%201.88012%200.432954%202.04877%200.601597L6.99001%205.54284L11.9481%200.584733C12.1055%200.427333%2012.3023%200.348633%2012.5384%200.348633C12.7745%200.348633%2012.9768%200.432954%2013.1455%200.601597C13.3141%200.77024%2013.3984%200.969913%2013.3984%201.20062C13.3984%201.43087%2013.3141%201.63032%2013.1455%201.79896L7.46221%207.46537C7.39475%207.53282%207.32167%207.58072%207.24297%207.60905C7.16427%207.63693%207.07995%207.65087%206.99%207.65087C6.90006%207.65087%206.81574%207.63693%206.73704%207.60905C6.65834%207.58072%206.58526%207.53282%206.5178%207.46537L0.834537%201.7821C0.677137%201.6247%200.598437%201.43087%200.598437%201.20062C0.598437%200.969913%200.682759%200.77024%200.851402%200.601597Z%22%20fill%3D%22black%22%2F%3E%3C%2Fsvg%3E");
            background-repeat: no-repeat;
            background-position: bottom;
        }
        .ui-state-active .ui-icon {
            transform: rotate(180deg);
            background-position: top;
        }
        .ui-accordion .ui-accordion-header {
            font-size: 14px;
            background: none !important;
            color: #333 !important;
            padding: 16px;
            border-color: #e6e6e6;
            margin-top:0px;
        }
        .ui-accordion > .ui-accordion-header, .ui-accordion .ui-accordion-content {
            border-radius:0px;
        }
        .ui-accordion > .ui-accordion-header:first-child {
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        .ui-accordion > .ui-accordion-header:not(.last-childd.ui-corner-all), .ui-accordion > .ui-accordion-content:not(.last-childd) {
            border-bottom: none;
        }

        .ui-accordion .ui-accordion-content {
            font-size: 14px;
            padding: 2px 16px 16px 16px;
            border-color: #e6e6e6;
        }
        .ui-accordion .ui-accordion-header.last-childd:not(.accordion-header-active), .ui-accordion .ui-accordion-content.last-childd {
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
        }
        .ui-accordion .ui-icon {
            float: right;
        }
        #page-titlee {
            font-size: 24px;
        }
        div.col-12 h3.fw-semibold {
            font-size: 20px;
        }
        @media only screen and (min-width: 576px) {
            #page-titlee {
                font-size: 32px;
            }
            .ui-accordion .ui-accordion-header, .ui-accordion .ui-accordion-content {
                font-size: 16px;
            }
            div.col-12 h3.fw-semibold {
                font-size: 24px;
            }
        }
   </style>
</head>
<body data-container="body" id="html-body" class="cms-page-view">
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?=AbstractKitchensInterface::GTM_CONTAINER_KEY;?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_header.inc'; ?>
<main id="maincontent" class="page-main">
<div class="container">
    <div class="row gy-4">
        <div class="col-12"><h1 class="mt-3 mt-sm-5 mb-0 fw-semibold text-start text-sm-center" id="page-titlee">Booking FAQs</h1></div>
        <div class="col-12"><h3 class="mb-4 fw-semibold text-start text-sm-center">General queries</h3>
            <div class="ther-accordion">
                <h3>How do I edit or cancel my booking?</h3>
                <div>You should have been sent an email that should have added the appointment in your email calendar. In your calendar you can edit or cancel the event.</div>
                <h3>How can I check where my nearest Mysite kitchen showroom is?</h3>
                <div>Use our <a href="/store-finder/" class="fw-semibold text-decoration-underline">Store Locator</a> online to find your nearest showroom based on your postcode or town.</div>
                <h3 class="last-childd">Do you offer a full kitchen installation service?</h3>
                <div class="last-childd">No, we offer a referral service via <a href="https://protectmyinstall.co.uk/" class="fw-semibold text-decoration-underline" target="_blank">Protect My Install</a>, which is a fully protected installation platform or alternatively you can choose your own installer.</div>
            </div>
        </div>
        <div class="col-12"><h3 class="mb-4 fw-semibold text-start text-sm-center">Home Kitchen Measure Service</h3>
            <div class="ther-accordion">
                <h3>What is the Home Measure Service?</h3>
                <div>A <span class="fw-semibold">free in-home visit</span> where a kitchen specialist discusses your needs and takes accurate measurements to support your kitchen design.</div>
                <h3>What happens during the appointment?</h3>
                <div>The specialist measures your kitchen, discusses your ideas, and provides initial estimated pricing based on selected products.</div>
                <h3>How long does the appointment take?</h3>
                <div>Typically <span class="fw-semibold">45-90 minutes</span>, depending on the kitchen's size and complexity.</div>
                <h3>How should I prepare?</h3>
                <div>Ensure the space is accessible and clutter-free. Having a basic idea of your preferred style or layout is helpful.</div>
                <h3 class="last-childd">What happens after the visit?</h3>
                <div class="last-childd">Your measurements are used to create a detailed kitchen plan and <span class="fw-semibold">3D design</span>, ready to review at your in-store appointment.</div>
            </div>
        </div>
        <div class="col-12"><h3 class="mb-4 fw-semibold text-start text-sm-center">Virtual Kitchen Design Service</h3>
            <div class="ther-accordion">
                <h3>What is a virtual design appointment?</h3>
                <div>It's an online video call with one of our kitchen designers where you'll discuss your needs and preferences, and begin creating your dream kitchen.</div>
                <h3>How long does the virtual consultation last?</h3>
                <div>Typically, the consultation lasts between 60 and 90 minutes.</div>
                <h3>What do I need to prepare before my consultation?</h3>
                <div>It's helpful to have rough measurements of your kitchen, some photos of the space, and any inspiration or ideas you've collected.</div>
                <h3>What software or device do I need for the consultation?</h3>
                <div>You'll need a computer, tablet, or smartphone with a stable internet connection and video calling capabilities.</div>
                <h3>Do you create 3D designs during the call?</h3>
                <div>Yes, in most cases your designer can start creating a 3D kitchen plan live during the call and will follow up with a detailed design afterwards.</div>
                <h3>Do I need to provide exact measurements for my kitchen space?</h3>
                <div>Rough measurements are fine for the initial consultation. We'll take precise measurements later if you choose to proceed.</div>
                <h3>Can I book a follow-up consultation?</h3>
                <div>Yes, absolutely. You can book a follow-up with your designer to make changes or finalise your design.</div>
                <h3 class="last-childd">Can I order the kitchen after the consultation?</h3>
                <div class="last-childd">Yes. Once you're happy with your design, your designer will guide you through placing an order.</div>
            </div>
        </div>
        <div class="col-12"><h3 class="mb-4 fw-semibold text-start text-sm-center">In-Store Design Appointment</h3>
            <div class="ther-accordion">
                <h3>What is an in-store design appointment?</h3>
                <div>It's a face-to-face session with a kitchen designer at your local Kitchens by Mysite Showroom, inside My Company, where you'll work together to create a kitchen that suits your space and lifestyle.</div>
                <h3>How can I check if there is a store near me?</h3>
                <div>Use our <a href="/store-finder/" class="fw-semibold text-decoration-underline">Store Locator</a> online to find the closest Kitchens by Mysite Showroom.</div>
                <h3>How long does this appointment take?</h3>
                <div>Appointments typically take 60-90 minutes.</div>
                <h3>Do I need to prepare anything to take to the appointment?</h3>
                <div>Bring your kitchen's rough measurements, photos of the space, and any design ideas or inspiration you've gathered.</div>
                <h3>Can I bring someone with me to the appointment?</h3>
                <div>Yes, you're welcome to bring a family member, partner or friend.</div>
                <h3 class="last-childd">What happens after the appointment?</h3>
                <div class="last-childd">You'll receive a tailored 3D kitchen design and a quote. Your designer will then support you with the next steps, whether that's a follow-up, ordering, or discussing installation.</div>
            </div>
        </div>
        <div class="col-12"><h3 class="mb-4 fw-semibold text-start text-sm-center">Showroom Tour</h3>
            <div class="ther-accordion">
                <h3>What is a showroom tour?</h3>
                <div>A guided tour of our kitchen showroom where you can explore different styles, materials, appliances, and layout options with help from a team member.</div>
                <h3>How can I check if there is a showroom near me?</h3>
                <div>Use the <a href="/store-finder/" class="fw-semibold text-decoration-underline">Store Locator</a> on our website to find showrooms in your area.</div>
                <h3>How long does this appointment take?</h3>
                <div>A typical showroom tour takes 30-60 minutes.</div>
                <h3>Do I need to prepare anything to take to the appointment?</h3>
                <div>It's helpful to bring any notes, measurements, or design inspiration, but it's not essential.</div>
                <h3>Can I bring someone with me to the appointment?</h3>
                <div>Yes, feel free to bring a friend, family member or partner to help with the decision-making process.</div>
                <h3 class="last-childd">What happens after the appointment?</h3>
                <div class="last-childd">After your tour, you can book a design consultation, arrange a home measure, or continue exploring options at your own pace.</div>
            </div>
        </div>
    </div>
</div>
</main>
<footer class="page-footer"> <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_footer.inc'; ?></footer>
</body>
</html>