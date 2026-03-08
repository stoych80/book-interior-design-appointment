<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
header('Cache-Control: private, max-age=0, no-cache, no-store, must-revalidate');
require_once '../../private/include/client/vendor/autoload.php'; //load all namespaces/classes as per the client composer.json
use TheR\Kitchens\SendPlan;

if (($_POST['send-your-plans-submit'] ?? 0)==1) {
    SendPlan::send_your_plans_submit();
}
if (($_GET['get_s3_upload'] ?? '') != '' && ($_GET['key'] ?? '') != '' && ($_GET['nonce'] ?? '') != '') {
    SendPlan::get_s3_upload();
}

$is_the_page_submitted = ($_GET['ther-send-plan-submitted'] ?? 0)==1 && ($_COOKIE['ther-send-plan-submitted'] ?? 0)==1;
include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/before_html.inc';
?>
<!doctype html>
<html lang="eng">
<head>
   <title>Send Us Your Kitchen Plan | Kitchens by Mysite</title>
   <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'html_head.inc'; ?>
    <script>
        //https://developers.google.com/tag-platform/tag-manager/datalayer
        window.dataLayer = window.dataLayer || [];
        dataLayer.push({
            'event': '<?=!$is_the_page_submitted ? 'view_booking_form' : 'submit_booking_form';?>',
            'pagePath': 'https://www.googleanalytics.dev/send-plan',
            'pageTitle': 'Send Us Your Kitchen Plan | Kitchens by Mysite',
            'dbid_hashed': '<?=$_COOKIE['ther-send-plan-dbid_hashed'] ?? '';?>',
            'visitorType': 'customer',
            'fields_submitted':{'marketing_opt_in':'<?=$_COOKIE['ther-send-plan-i_want_to_receive_kitchen_updates_offers'] ?? '';?>'},
            'booking_form_error':<?=!empty($_COOKIE['ther-send-plan-booking_form_error']) ? $_COOKIE['ther-send-plan-booking_form_error'] : '{}';?>
        });
    </script>
   <!-- Google Tag Manager -->
   <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0], j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f); })(window,document,'script','dataLayer','<?=SendPlan::GTM_CONTAINER_KEY;?>');</script>
   <!-- End Google Tag Manager -->
   <link type="text/css" rel="stylesheet" href="/assets/css/send-plan.css?ver=1.0.0">
   <script type="module">
    import all_input_events from "../assets/js/module-send-plan.js?ver=1.0.0";
    all_input_events('<?=json_encode(SendPlan::ALLOWED_FILE_EXTENSIONS);?>');
   </script>
</head>
<body data-container="body" id="html-body" class="cms-delivery cms-page-view page-layout-1column">
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?=SendPlan::GTM_CONTAINER_KEY;?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<div class="page-wrapper">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_header.inc'; ?>
    <main id="maincontent" class="page-main"><a id="contentarea" tabindex="-1"></a>
    <form id="send-your-plans-form" method="post" enctype="multipart/form-data">
    <div class="container text-center">
        <div class="row">
            <div class="col-12"><h1 class="fw-semibold mt-5 mb-3 text-start text-md-center" style="font-size: 32px;"><?=$is_the_page_submitted ? 'Your plans have been sent!' : 'Send your plans';?></h1></div>
            <div class="col-12 fw-normal text-start text-md-center" style="font-size:16px;"><?=$is_the_page_submitted ? 'Thank you for sending your designs. One of our kitchen specialists will be in touch to discuss the next steps!' : "If you've already got a plan for your kitchen, you can share the designs and measurements here and a kitchen specialist will be in touch.";?></div>
            <?php if (!$is_the_page_submitted) { ?>
            <div class="col-12 mt-4 text-start"><h3 class="fw-semibold mt-5 mb-4" style="font-size:24px;">Add your files <span class="fw-light fs-4">(provide at least 1 file or 1 url)</span></h3></div>
            <div class="col-12 my-3 text-start fw-normal" style="font-size:16px;">Upload files or images <span class="fw-light" style="font-size:12px;">(<?=implode(', ', SendPlan::ALLOWED_FILE_EXTENSIONS);?>. Max 2MB each, Max 4 files.)</span></div>
            <div class="col-12 text-start"><label class="border border-2 fw-semibold px-5 py-3"><span class="choose_file_text">Choose file</span><input type="file" name="your_files[]" class="d-none" /></label></div>
            <div class="col-12 mt-5 mb-3 text-start fw-normal" style="font-size:16px;">Add a URL link</div>
            <div class="col-12 mb-3 text-start position-relative"><input type="text" name="url_link[]" class="border border-1 rounded-4 w-100 mb-1" placeholder="https://www.website.com" /><svg class="float-end ther-bin-icon-url position-absolute" style="cursor:pointer;top:15px;right:26px;display:none;" title="Remove the URL" width="16" height="18" viewBox="0 0 16 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.53838 0.599609L9.46162 0.599609C9.6493 0.599609 9.81276 0.599609 9.9667 0.623826C10.2666 0.671863 10.551 0.789414 10.7973 0.967074C11.0436 1.14473 11.2449 1.37757 11.3851 1.64696C11.4577 1.78534 11.5088 1.94015 11.5684 2.11745L11.6644 2.40718C11.7307 2.64256 11.8747 2.84854 12.0731 2.99148C12.2715 3.13442 12.5125 3.20589 12.7568 3.1942H15.3514C15.5234 3.1942 15.6884 3.26254 15.81 3.38419C15.9317 3.50583 16 3.67082 16 3.84285C16 4.01488 15.9317 4.17987 15.81 4.30152C15.6884 4.42316 15.5234 4.4915 15.3514 4.4915L0.648649 4.4915C0.476616 4.4915 0.31163 4.42316 0.189985 4.30152C0.0683395 4.17987 0 4.01488 0 3.84285C0 3.67082 0.0683395 3.50583 0.189985 3.38419C0.31163 3.26254 0.476616 3.1942 0.648649 3.1942L3.32108 3.1942C3.55209 3.18866 3.77524 3.10925 3.95782 2.96761C4.14039 2.82597 4.27278 2.62956 4.33557 2.40718L4.43243 2.11745C4.49124 1.94015 4.54227 1.78534 4.61405 1.64696C4.75433 1.37747 4.95576 1.14456 5.20221 0.966896C5.44866 0.789229 5.73328 0.671737 6.0333 0.623826C6.18724 0.599609 6.3507 0.599609 6.53751 0.599609H6.53838ZM5.41232 3.1942C5.47305 3.07527 5.52368 2.95145 5.56368 2.82404L5.65016 2.56458C5.72887 2.32847 5.74703 2.28091 5.76519 2.24631C5.81188 2.15637 5.87899 2.07862 5.96115 2.0193C6.0433 1.95997 6.13821 1.92072 6.23827 1.90469C6.35101 1.89517 6.46424 1.89257 6.5773 1.89691L9.4227 1.89691C9.67178 1.89691 9.72368 1.89864 9.76173 1.90556C9.86171 1.9215 9.95656 1.96062 10.0387 2.01979C10.1209 2.07896 10.188 2.15653 10.2348 2.24631C10.253 2.28091 10.2711 2.32847 10.3498 2.56545L10.4363 2.82491L10.4701 2.92177C10.5038 3.01691 10.5436 3.10685 10.5877 3.1942L5.41232 3.1942Z" fill="#B90D0D"/><path d="M2.73755 5.962C2.72608 5.79031 2.64688 5.63021 2.51737 5.51692C2.38786 5.40362 2.21865 5.34642 2.04696 5.35789C1.87527 5.36936 1.71517 5.44856 1.60188 5.57807C1.48859 5.70758 1.43138 5.8768 1.44285 6.04848L1.84415 12.061C1.91766 13.1698 1.97734 14.0658 2.11744 14.7698C2.26361 15.5006 2.51096 16.1112 3.02296 16.5895C3.53409 17.0686 4.16026 17.2753 4.89971 17.3713C5.61063 17.4647 6.50836 17.4647 7.62058 17.4647H8.3808C9.49215 17.4647 10.3907 17.4647 11.1017 17.3713C11.8403 17.2753 12.4664 17.0686 12.9784 16.5895C13.4896 16.1112 13.7369 15.4997 13.8831 14.7698C14.0232 14.0666 14.082 13.1698 14.1564 12.061L14.5577 6.04848C14.5691 5.8768 14.5119 5.70758 14.3986 5.57807C14.2853 5.44856 14.1252 5.36936 13.9536 5.35789C13.7819 5.34642 13.6127 5.40362 13.4831 5.51692C13.3536 5.63021 13.2744 5.79031 13.263 5.962L12.8651 11.9296C12.7873 13.0945 12.7319 13.9058 12.6108 14.5155C12.4924 15.1079 12.328 15.421 12.0919 15.6424C11.855 15.8638 11.5315 16.0074 10.933 16.0852C10.3164 16.1657 9.50339 16.1674 8.33496 16.1674H7.66555C6.49798 16.1674 5.68501 16.1657 5.0675 16.0852C4.46901 16.0074 4.14555 15.8638 3.90858 15.6424C3.67247 15.421 3.50815 15.1079 3.38966 14.5164C3.26858 13.9058 3.21323 13.0945 3.13539 11.9287L2.73755 5.962Z" fill="#B90D0D"/><path d="M5.77106 7.52179C5.94216 7.50464 6.11307 7.55614 6.24622 7.66496C6.37937 7.77378 6.46386 7.93102 6.48111 8.10211L6.91355 12.4264C6.92621 12.5952 6.87245 12.7621 6.76374 12.8918C6.65502 13.0214 6.49995 13.1035 6.3316 13.1204C6.16326 13.1373 5.99496 13.0878 5.86261 12.9824C5.73026 12.877 5.64434 12.724 5.62317 12.5562L5.19073 8.23184C5.17359 8.06074 5.22509 7.88983 5.33391 7.75668C5.44273 7.62353 5.59997 7.53905 5.77106 7.52179ZM10.2251 7.52179C10.396 7.53905 10.5531 7.62342 10.6619 7.75637C10.7707 7.88933 10.8223 8.06002 10.8054 8.23098L10.373 12.5553C10.3516 12.7228 10.2656 12.8754 10.1334 12.9806C10.0012 13.0857 9.83323 13.1352 9.66515 13.1184C9.49707 13.1016 9.34217 13.0199 9.23339 12.8907C9.1246 12.7615 9.07052 12.5949 9.08263 12.4264L9.51506 8.10211C9.53232 7.93119 9.61669 7.77409 9.74964 7.66529C9.8826 7.55649 10.0542 7.50489 10.2251 7.52179Z" fill="#B90D0D"/></svg></div>
            <div class="col-12 mt-1 text-md-start"><button type="button" class="btn btn-primary btn-lg active border border-2 px-5 add_another_url">Add another URL</button></div>

            <div class="col-12 mt-4 text-start"><h3 class="fw-semibold mt-5 mb-0" style="font-size:24px;">Your details</h3></div>
            <div class="col-12 text-start mt-5 mb-2 fw-normal" style="font-size:16px;"><label for="your_name">Name</label></div>
            <div class="col-12 text-start"><input type="text" name="your_name" id="your_name" required class="border border-1 rounded-4 w-100 mb-1" /></div>
            <div class="col-12 text-start mt-5 mb-2 fw-normal" style="font-size:16px;"><label for="email">Email address</label> <span class="fw-light" style="font-size:12px;">(where we will send your quote)</span></div>
            <div class="col-12 text-start"><input type="email" name="email" id="email" required class="border border-1 rounded-4 w-100 mb-1" /></div>
            <div class="col-12 text-start mt-5 mb-2 fw-normal" style="font-size:16px;"><label for="phone_number">Phone number</label> <span class="fw-light" style="font-size:12px;">(optional)</span></div>
            <div class="col-12 text-start"><input type="text" name="phone_number" id="phone_number" pattern="^\+?[0-9\s]*$" class="border border-1 rounded-4 w-100 mb-1" /></div>
            <div class="col-12 text-start mt-5 mb-2 fw-normal" style="font-size:16px;"><label for="postcode">Postcode</label> <span class="fw-light" style="font-size:12px;">(to find your nearest kitchen design expert)</span></div>
            <div class="col-12 text-start"><input type="text" name="postcode" id="postcode" class="border border-1 rounded-4 w-100 mb-1" /></div>
            <div class="col-12 text-start mt-5 mb-2 fw-normal" style="font-size:16px;"><label for="share_details_about_your_project">Share details about your project</label> <span class="fw-light" style="font-size:12px;">(optional)</span></div>
            <div class="col-12 text-start"><textarea rows="7" class="border border-1 rounded-4 w-100" name="share_details_about_your_project" id="share_details_about_your_project"></textarea></div>

            <div class="col-12 text-start my-5">
                <div class="row">
                    <div class="col-2 pe-0" style="max-width:42px;"><input type="checkbox" class="border border-2 rounded-4 w-100 mt-0" name="i_want_to_receive_kitchen_updates_offers" id="i_want_to_receive_kitchen_updates_offers" value="1" style="width:25px !important;" /></div>
                    <div class="col-10 ps-0 fw-normal" style="font-size:14px;"><label for="i_want_to_receive_kitchen_updates_offers">I want to receive kitchen updates, offers and inspiration by email.</label><div class="mt-2 fw-light" style="color:#666666;font-size:12px;">Unsubscribe at any time. For information on how we use your data please see our <a class="fw-semibold text-decoration-underline" href="/privacy-policy/" target="_blank">privacy</a> and <a class="fw-semibold text-decoration-underline" href="/cookies/" target="_blank">cookie policy</a>.</div></div>
                </div>
            </div>
            <div class="col-12 text-md-start"><button type="button" class="btn btn-primary btn-lg active" id="send-your-plans-but">Send your plans</button><input type="hidden" name="nonce" value="<?=hash('sha256', NONCE5_SALT.'-'.date('Y-m-d-H'));?>" /><input type="hidden" name="send-your-plans-submit" value="1" /></div>
            <?php } ?>
        </div>
    </div>
    </form>
    </main>
    <footer class="page-footer">
       <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/inc/' . 'page_footer.inc'; ?>
    </footer>
</div>
</body>
</html>