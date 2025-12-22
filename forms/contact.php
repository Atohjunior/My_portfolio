<?php
// forms/contact.php - PHPMailer SMTP handler

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method Not Allowed';
    exit;
}

// Load Composer autoloader
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    echo 'Dependencies not installed. Run composer require phpmailer/phpmailer';
    exit;
}
require $autoload;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- Configure these ---
$smtpHost     = 'smtp.example.com';
$smtpUsername = 'your_smtp_username@example.com';
$smtpPassword = 'your_smtp_password';
$smtpPort     = 587;           // 587 (TLS) or 465 (SSL)
$smtpSecure   = 'tls';         // 'tls' or 'ssl'
$toEmail      = 'atohjunior065@gmail.com';
$fromEmail    = $smtpUsername; // common to set From as your SMTP identity
$fromName     = 'Website Contact';
// --- end config ---

// Helper
function post($k) {
    return isset($_POST[$k]) ? trim($_POST[$k]) : '';
}

// Gather + sanitize
$name    = strip_tags(post('name'));
$email   = post('email');
$subject = strip_tags(post('subject') ?: 'New contact form submission');
$message = strip_tags(post('message'));
$phone   = strip_tags(post('phone'));

// Basic validation
if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo 'Please complete the form correctly.';
    exit;
}

// Prevent header injection
$injection_pattern = "/(\\r|\\n|%0a|%0d)/i";
if (preg_match($injection_pattern, $name) || preg_match($injection_pattern, $email) || preg_match($injection_pattern, $subject)) {
    http_response_code(400);
    echo 'Invalid input.';
    exit;
}

// Build message body (plain & HTML)
$plainBody = "Name: {$name}\nEmail: {$email}\nPhone: {$phone}\n\nMessage:\n{$message}\n";
$htmlBody  = "<p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>"
           . "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>"
           . "<p><strong>Phone:</strong> " . htmlspecialchars($phone) . "</p>"
           . "<p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($message)) . "</p>";

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = $smtpHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtpUsername;
    $mail->Password   = $smtpPassword;
    $mail->SMTPSecure = $smtpSecure;
    $mail->Port       = $smtpPort;
    $mail->CharSet    = 'UTF-8';

    // Recipients
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress($toEmail);
    $mail->addReplyTo($email, $name);

    // Content
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $htmlBody;
    $mail->AltBody = $plainBody;

    $mail->send();

    // Many front-end templates expect plain "OK"
    echo 'OK';
} catch (Exception $e) {
    http_response_code(500);
    // For debugging set $debug = true to include error details in response.
    $debug = false;
    if ($debug) {
        echo 'Mailer Error: ' . $mail->ErrorInfo;
    } else {
        echo 'Failed to send message.';
    }
}
?>
