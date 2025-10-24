<?php

/**
 * PAROLNI TIKLASH EMAIL FUNKSIYASI
 * Fayl joylashuvi: includes/password_functions.php
 * 
 * Bu faylda parolni tiklash emailini yuborish funksiyasi mavjud
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Parolni tiklash emailini yuborish
 * 
 * @param string $to_email Qabul qiluvchi email
 * @param string $to_name Qabul qiluvchi ismi
 * @param string $reset_token Parolni tiklash tokeni
 * @return bool true - yuborildi, false - xato
 */
function sendPasswordResetEmail($to_email, $to_name, $reset_token)
{
    // Email konfiguratsiyasini yuklash
    $config = require __DIR__ . '/../config/email_config.php';

    // PHPMailer obyektini yaratish
    $mail = new PHPMailer(true);

    try {
        // =====================================
        // SMTP SERVER SOZLAMALARI
        // =====================================
        $mail->isSMTP();
        $mail->Host = $config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_username'];
        $mail->Password = $config['smtp_password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['smtp_port'];
        $mail->CharSet = 'UTF-8';

        // Debug rejimi (kerak bo'lsa uncomment qiling)
        // $mail->SMTPDebug = 2;
        // $mail->Debugoutput = 'html';

        // =====================================
        // YUBORUVCHI VA QABUL QILUVCHI
        // =====================================
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo($config['from_email'], $config['from_name']);

        // =====================================
        // PAROLNI TIKLASH HAVOLASI
        // =====================================
        $reset_link = $config['site_url'] . '/reset_password.php?token=' . $reset_token;

        // =====================================
        // EMAIL TARKIBI (HTML FORMAT)
        // =====================================
        $mail->isHTML(true);
        $mail->Subject = 'Parolni tiklash - LMS Tizimi';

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
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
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
                    margin: 35px 0;
                }
                .button { 
                    display: inline-block; 
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                    color: white !important; 
                    padding: 18px 45px; 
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
                .warning-box {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    border-radius: 5px;
                    padding: 20px;
                    margin: 25px 0;
                }
                .warning-box strong {
                    color: #856404;
                    display: block;
                    margin-bottom: 10px;
                    font-size: 16px;
                }
                .warning-box p {
                    color: #856404;
                    margin: 5px 0;
                    font-size: 14px;
                }
                .security-box {
                    background: #e7f3ff;
                    border-left: 4px solid #0066cc;
                    border-radius: 5px;
                    padding: 20px;
                    margin: 25px 0;
                }
                .security-box h3 {
                    color: #004085;
                    margin: 0 0 15px 0;
                    font-size: 16px;
                }
                .security-box ul {
                    margin: 0;
                    padding-left: 20px;
                }
                .security-box li {
                    color: #004085;
                    margin: 8px 0;
                    font-size: 14px;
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
                    <h1>🔐 LMS Tizimi</h1>
                </div>
                
                <div class="content">
                    <h2>Salom, ' . htmlspecialchars($to_name) . '!</h2>
                    
                    <p>Biz sizning hisobingiz uchun <strong>parolni tiklash so\'rovi</strong> oldik.</p>
                    
                    <p>Agar bu so\'rovni siz yubormagan bo\'lsangiz, bu emailni e\'tiborsiz qoldiring va hisobingiz xavfsiz bo\'lib qoladi.</p>
                    
                    <div class="button-container">
                        <a href="' . $reset_link . '" class="button">
                            🔑 Parolni Tiklash
                        </a>
                    </div>
                    
                    <div class="link-box">
                        <p><strong>Agar tugma ishlamasa, quyidagi linkni brauzeringizga nusxalang:</strong></p>
                        <p><a href="' . $reset_link . '">' . $reset_link . '</a></p>
                    </div>
                    
                    <div class="warning-box">
                        <strong>⚠️ Muhim eslatma:</strong>
                        <p>• Bu havola <strong>faqat 1 soat</strong> davomida amal qiladi</p>
                        <p>• Havola faqat bir marta ishlatiladi</p>
                        <p>• Parolni tiklashdan keyin eski parol ishlamaydi</p>
                    </div>
                    
                    <div class="security-box">
                        <h3>🛡️ Xavfsizlik maslahatlari:</h3>
                        <ul>
                            <li>Kuchli va noyob parol tanlang</li>
                            <li>Parolda harflar, raqamlar va belgilar bo\'lsin</li>
                            <li>Parolni hech kim bilan baham ko\'rmang</li>
                            <li>Turli saytlar uchun turli parollar ishlating</li>
                        </ul>
                    </div>
                    
                    <p style="color: #999; font-size: 14px; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                        <strong>Shubhali faollik?</strong> Agar parolni tiklash so\'rovini siz yuboramagan bo\'lsangiz, 
                        darhol administrator bilan bog\'laning va hisobingizni tekshiring.
                    </p>
                </div>
                
                <div class="footer">
                    <p><strong>&copy; 2025 LMS Tizimi</strong></p>
                    <p>Barcha huquqlar himoyalangan</p>
                    <p style="margin-top: 15px;">
                        📧 Yordam kerakmi? <a href="mailto:support@lms-system.uz" style="color: #667eea;">support@lms-system.uz</a>
                    </p>
                </div>
            </div>
        </body>
        </html>
        ';

        // =====================================
        // TEXT VERSIYASI (HTML o'chiq bo'lsa)
        // =====================================
        $mail->AltBody = "Salom, {$to_name}!\n\n"
            . "Biz sizning hisobingiz uchun parolni tiklash so'rovi oldik.\n\n"
            . "Parolni tiklash uchun quyidagi linkni oching:\n\n"
            . $reset_link . "\n\n"
            . "⚠️ MUHIM:\n"
            . "• Bu havola 1 soat davomida amal qiladi\n"
            . "• Havola faqat bir marta ishlatiladi\n"
            . "• Agar bu so'rovni siz yuboramagan bo'lsangiz, emailni e'tiborsiz qoldiring\n\n"
            . "Xavfsizlik maslahatlari:\n"
            . "• Kuchli va noyob parol tanlang\n"
            . "• Parolda harflar, raqamlar va belgilar bo'lsin\n"
            . "• Parolni hech kim bilan baham ko'rmang\n\n"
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
        error_log("Password reset email error: {$mail->ErrorInfo}");
        error_log("To: {$to_email}, Name: {$to_name}");
        return false;
    }
}
