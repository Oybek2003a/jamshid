<?php

/**
 * EMAIL KONFIGURATSIYA FAYLI
 * Fayl joylashuvi: config/email_config.php
 * 
 * Bu faylda email yuborish uchun SMTP sozlamalari mavjud
 */

// GMAIL UCHUN SOZLAMALAR
$email_config = [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_username' => 'ahmedovoybekulugbekovich@gmail.com',        // BU YERGA O'Z EMAILINGIZNI YOZING
    'smtp_password' => 'ssjm vloc mdil vvnr',             // BU YERGA GMAIL APP PASSWORD NI YOZING
    'from_email' => 'ahmedovoybekulugbekovich@gmail.com',            // BU YERGA O'Z EMAILINGIZNI YOZING
    'from_name' => 'LMS Tizimi',
    'encryption' => 'tls',
    'site_url' => 'https://jamshidacademy.uz/'                  // Production da: https://yoursite.com
];

// AGAR YANDEX ISHLATMOQCHI BO'LSANGIZ:
/*
$email_config = [
    'smtp_host' => 'smtp.yandex.com',
    'smtp_port' => 587,
    'smtp_username' => 'sizning_email@yandex.com',
    'smtp_password' => 'oddiy_parol',                     // Yandex da oddiy parol ishlaydi
    'from_email' => 'sizning_email@yandex.com',
    'from_name' => 'LMS Tizimi',
    'encryption' => 'tls',
    'site_url' => 'https://jamshidacademy.uz/'
];
*/

// AGAR MAIL.RU ISHLATMOQCHI BO'LSANGIZ:
/*
$email_config = [
    'smtp_host' => 'smtp.mail.ru',
    'smtp_port' => 587,
    'smtp_username' => 'sizning_email@mail.ru',
    'smtp_password' => 'oddiy_parol',
    'from_email' => 'sizning_email@mail.ru',
    'from_name' => 'LMS Tizimi',
    'encryption' => 'tls',
    'site_url' => 'https://jamshidacademy.uz/'
];
*/

return $email_config;
