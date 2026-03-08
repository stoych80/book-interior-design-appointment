<?php
$ther_referer_url = 'https://www.Mysite.co.uk/en-uk/kitchens/c/h1600';
$ther_referer_text = 'Mysite.co.uk';
if (($_GET['referer'] ?? '') != '') {
    foreach (['https://www.Mysite.ie','https://www.Mysite.co.uk','https://www.mysite.co.uk','https://www.mysite.com'] as $key)
    if (substr($_GET['referer'],0,strlen($key)) == $key) {
        $ther_referer_url = htmlspecialchars($_GET['referer']);
        $ther_referer_text = str_replace('https://www.', '', $key);
        setcookie('ther_referer_url',$ther_referer_url, 0,'/');
        setcookie('ther_referer_text',$ther_referer_text, 0,'/');
        break 1;
    }
} else if (($_COOKIE['ther_referer_url'] ?? '') != '') {
    $ther_referer_url = $_COOKIE['ther_referer_url'];
    $ther_referer_text = $_COOKIE['ther_referer_text'] ?? '';
}