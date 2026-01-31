<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/src/Exception.php';
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';
require __DIR__ . '/email_config.php';

function sendEnquiryEmailsSMTP(
    string $adminEmail,
    string $userEmail,
    string $userName,
    string $phone,
    string $carLabel,
    string $message
): void {
    if (!filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $safeUserName = trim($userName) !== '' ? $userName : 'Customer';

    $subjectUser = 'Car Showroom - Enquiry received';
    $bodyUser = "Hi {$safeUserName},\n\n"
        . "Thank you for your enquiry at Car Showroom.\n\n"
        . "Details:\n"
        . "Car: {$carLabel}\n"
        . "Phone: {$phone}\n\n"
        . "Your message:\n{$message}\n\n"
        . "We will contact you as soon as possible.\n\n"
        . "Car Showroom";

    $subjectAdmin = "New enquiry from {$safeUserName}";
    $bodyAdmin = "A new enquiry was submitted on Car Showroom.\n\n"
        . "Name: {$safeUserName}\n"
        . "Email: {$userEmail}\n"
        . "Phone: {$phone}\n"
        . "Car: {$carLabel}\n\n"
        . "Message:\n{$message}\n";

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($userEmail, $safeUserName);
        $mail->addReplyTo($adminEmail);

        $mail->Subject = $subjectUser;
        $mail->Body    = $bodyUser;

        $mail->send();
    } catch (Exception $e) {
    }

    $mailAdmin = new PHPMailer(true);

    try {
        $mailAdmin->isSMTP();
        $mailAdmin->Host       = SMTP_HOST;
        $mailAdmin->SMTPAuth   = true;
        $mailAdmin->Username   = SMTP_USERNAME;
        $mailAdmin->Password   = SMTP_PASSWORD;
        $mailAdmin->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mailAdmin->Port       = SMTP_PORT;

        $mailAdmin->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mailAdmin->addAddress($adminEmail);
        $mailAdmin->addReplyTo($userEmail, $safeUserName);

        $mailAdmin->Subject = $subjectAdmin;
        $mailAdmin->Body    = $bodyAdmin;

        $mailAdmin->send();
    } catch (Exception $e) {
    }
}
