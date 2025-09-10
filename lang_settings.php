<?php
// lang_settings.php


$supported_langs = ['ar', 'en'];


$default_lang = 'ar';


if (isset($_GET['lang']) && in_array($_GET['lang'], $supported_langs)) {
    $_SESSION['lang'] = $_GET['lang'];
    
    
    setcookie('lang', $_GET['lang'], time() + (30 * 24 * 60 * 60), '/');
}


if (isset($_SESSION['lang'])) {
    $current_lang = $_SESSION['lang'];
} elseif (isset($_COOKIE['lang'])) {
    $current_lang = $_COOKIE['lang'];
} else {
    $current_lang = $default_lang;
}


$translations = [
    'ar' => [
        'switch_lang' => 'English',
        'dir' => 'rtl'
    ],
    'en' => [
        'switch_lang' => 'العربية',
        'dir' => 'ltr'
    ]
];


function getLangSwitchUrl($current_lang) {
    $url = $_SERVER['PHP_SELF'];
    $query = $_GET;
    $query['lang'] = $current_lang == 'ar' ? 'en' : 'ar';
    return $url . '?' . http_build_query($query);
}
?>