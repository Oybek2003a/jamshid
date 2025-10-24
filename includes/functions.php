<?php

/**
 * YORDAMCHI FUNKSIYALAR
 * Fayl joylashuvi: includes/functions.php
 * 
 * Bu faylda email yuborish funksiyalari mavjud
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// PHPMailer kutubxonasini yuklash
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Email tasdiqlash havolasini yuborish
 * 
 * @param string $to_email Qabul qiluvchi email
 * @param string $to_name Qabul qiluvchi ismi
 * @param string $verification_token Tasdiqlash tokeni
 * @return bool true - yuborildi, false - xato
 */
function sendVerificationEmail($to_email, $to_name, $verification_token)
{
    // Email konfiguratsiyasini yuklash
    $config = require __DIR__ . '/../config/email_config.php';

    // PHPMailer obyektini yaratish
    $mail = new PHPMailer(true);

    try {
        // =====================================
        // SMTP SERVER SOZLAMALARI
        // =====================================
        $mail->isSMTP();                                      // SMTP ishlatish
        $mail->Host = $config['smtp_host'];                   // SMTP server
        $mail->SMTPAuth = true;                               // Authentication yoqish
        $mail->Username = $config['smtp_username'];           // SMTP username
        $mail->Password = $config['smtp_password'];           // SMTP password
        $mail->SMTPSecure = $config['encryption'];            // Encryption: tls yoki ssl
        $mail->Port = $config['smtp_port'];                   // SMTP port
        $mail->CharSet = 'UTF-8';                             // UTF-8 encoding

        // Debug rejimi (agar muammo bo'lsa bu qatorni uncomment qiling)
        // $mail->SMTPDebug = 2;
        // $mail->Debugoutput = 'html';

        // =====================================
        // YUBORUVCHI VA QABUL QILUVCHI
        // =====================================
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo($config['from_email'], $config['from_name']);

        // =====================================
        // TASDIQLASH HAVOLASI
        // =====================================
        $verification_link = $config['site_url'] . '/verify_email.php?token=' . $verification_token;

        // =====================================
        // EMAIL TARKIBI (HTML FORMAT)
        // =====================================
        $mail->isHTML(true);
        $mail->Subject = 'Email manzilingizni tasdiqlang - LMS Tizimi';

        $mail->Body = '
        <!DOCTYPE html>
        <html lang="uz">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    line-height: 1.6; 
                    color: #333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f4f4f4;
                }
                .email-wrapper {
                    max-width: 600px;
                    margin: 20px auto;
                    background: #ffffff;
                }
                .header { 
                    (135deg, #667eea 0%, #fff 100%); 
                    color: white; 
                    padding: 40px 30px; 
                    text-align: center; 
                }
                .header h1 {
                    margin: 0;
                    font-size: 32px;
                    font-weight: bold;
                }
                .content { 
                    padding: 40px 30px; 
                    background: #ffffff;
                }
                .content h2 {
                    color: #333;
                    font-size: 24px;
                    margin-bottom: 20px;
                }
                .content p {
                    font-size: 16px;
                    line-height: 1.8;
                    margin-bottom: 20px;
                    color: #555;
                }
                .button-container {
                    text-align: center;
                    margin: 30px 0;
                }
                .button { 
                    display: inline-block; 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                    color: white !important; 
                    padding: 16px 40px; 
                    text-decoration: none; 
                    border-radius: 50px; 
                    font-weight: bold;
                    font-size: 16px;
                    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
                }
                .button:hover {
                    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
                }
                .link-box {
                    background: #f8f9fa;
                    border: 1px solid #dee2e6;
                    border-radius: 8px;
                    padding: 15px;
                    margin: 20px 0;
                    word-break: break-all;
                }
                .link-box p {
                    margin: 5px 0;
                    font-size: 14px;
                    color: #666;
                }
                .link-box a {
                    color: #667eea;
                    text-decoration: none;
                }
                .alert {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    border-radius: 5px;
                    padding: 15px;
                    margin: 20px 0;
                }
                .alert strong {
                    color: #856404;
                }
                .footer { 
                    text-align: center; 
                    padding: 30px; 
                    background: #f8f9fa;
                    color: #6c757d; 
                    font-size: 14px; 
                    border-top: 1px solid #dee2e6;
                }
                .footer p {
                    margin: 5px 0;
                }
            </style>
        </head>
        <body>
            <div class="email-wrapper">
                <div class="header">
                    <h1>🎓 LMS Tizimi</h1>
                </div>
                
                <div class="content">
                    <h2>Assalomu alaykum, ' . htmlspecialchars($to_name) . '!</h2>
                    
                    <p>Bizning ta\'lim platformamizga <strong>ro\'yxatdan o\'tganingiz</strong> uchun katta rahmat! 🎉</p>
                    
                    <p>Hisobingizni aktivlashtirish va barcha imkoniyatlardan foydalanish uchun email manzilingizni tasdiqlashingiz kerak.</p>
                    
                    <div class="button-container">
                        <a href="' . $verification_link . '" class="button">
                            ✅ Email ni Tasdiqlash
                        </a>
                    </div>
                    
                    <div class="link-box">
                        <p><strong>Agar tugma ishlamasa, quyidagi linkni brauzeringizga nusxalang:</strong></p>
                        <p><a href="' . $verification_link . '">' . $verification_link . '</a></p>
                    </div>
                    
                    <div class="alert">
                        <p><strong>⏰ Muhim eslatma:</strong></p>
                        <p>Bu tasdiqlash havolasi <strong>24 soat</strong> davomida amal qiladi. Shundan keyin yangi havola so\'rashingiz kerak bo\'ladi.</p>
                    </div>
                    
                    <p style="color: #999; font-size: 14px; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                        <strong>Xavfsizlik:</strong> Agar siz ro\'yxatdan o\'tmagan bo\'lsangiz, bu emailni e\'tiborsiz qoldiring. Sizning hisobingizga hech qanday o\'zgarish kiritilmaydi.
                    </p>
                </div>
                
                <div class="footer">
                    <p><strong>&copy; 2025 LMS Tizimi</strong></p>
                    <p>Barcha huquqlar himoyalangan</p>
                    <p style="margin-top: 15px;">
                        📧 Savol-javoblar uchun: <a href="mailto:support@lms-system.uz" style="color: #667eea;">support@lms-system.uz</a>
                    </p>
                </div>
            </div>
        </body>
        </html>
        ';

        // =====================================
        // TEXT VERSIYASI (HTML o'chiq bo'lsa)
        // =====================================
        $mail->AltBody = "Assalomu alaykum, {$to_name}!\n\n"
            . "Bizning platformamizga ro'yxatdan o'tganingiz uchun rahmat!\n\n"
            . "Email manzilingizni tasdiqlash uchun quyidagi linkni oching:\n\n"
            . $verification_link . "\n\n"
            . "⏰ MUHIM: Bu havola 24 soat davomida amal qiladi.\n\n"
            . "Agar siz ro'yxatdan o'tmagan bo'lsangiz, bu emailni e'tiborsiz qoldiring.\n\n"
            . "Hurmat bilan,\n"
            . "LMS Tizimi\n"
            . "support@lms-system.uz";

        // =====================================
        // EMAIL YUBORISH
        // =====================================
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Xatoni log faylga yozish
        error_log("Email yuborishda xato: {$mail->ErrorInfo}");
        error_log("To: {$to_email}, Name: {$to_name}");
        return false;
    }
}

/**
 * Parolni tiklash emailini yuborish (keyingi versiya uchun)
 */
function sendPasswordResetEmail($to_email, $to_name, $reset_token)
{
    // Bu funksiyani keyinroq qo'shishingiz mumkin
    // sendVerificationEmail ga o'xshash tarzda
}
