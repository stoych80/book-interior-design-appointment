<?php include_once 'header.inc'; ?>
<div style="padding:24px;font-size:16px;">
    <div style="margin-bottom:24px;"><h1 style="font-size:24px;font-weight:600;margin-bottom:0px;">You're all booked in!</h1></div>
    <div style="margin-bottom:24px;"><div>We're looking forward to seeing you for an in-store design appointment at the location below.</div><div style="margin-top:15px;">We'll give you a call beforehand to discuss finer details. See you soon!</div></div>
    <div style="margin-bottom:24px;"><div>Date & time</div><div style="font-size:20px;font-weight:600;margin-top:10px;">{{date-time}}</div></div>
    <div style="margin-bottom:24px;border-top:solid 1px #E6E6E6;"></div>
    <div style="margin-bottom:24px;"><div>In-store appointment at:</div><div style="font-size:20px;font-weight:600;margin-top:10px;">{{in-store-appointment-at}}</div><div>Kitchens by Mysite (inside My Company), {{in-store-appointment-at-address}}</div></div>
    <div style="{{view-on-google-maps-display}}margin-bottom:24px;"><a style="font-weight:600;text-decoration:underline;" href="{{view-on-google-maps-url}}">View on Google Maps</a></div>
    <div style="margin-bottom:24px;border-top:solid 1px #E6E6E6;"></div>
    <div style="margin-bottom:24px;">Got any questions? <a style="font-weight:600;text-decoration:underline;" href="{{site_url}}/booking-faqs/">See our booking FAQs</a></div>
    <div>See you soon!<br>The Kitchens by Mysite team</div>
</div>
<?php include_once 'footer.inc'; ?>