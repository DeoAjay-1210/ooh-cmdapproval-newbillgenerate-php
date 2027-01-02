<?php

// ─────────────────────────────────────────
// CMD Approved – UTR Pending Report mail — sent by the Node backend cron on the 5th of
// every month (bills the CMD has approved whose rent / GST UTR is not entered yet).
// Called with { mailtype: "cmdapprovedunpaidreport", to, cc, data, attachment: { name, content (base64), mime } }.
// The Excel ("Rent Pending" / "GST Pending" sheets) is attached as is.
// ─────────────────────────────────────────

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/cmdApprovedUnpaidReportHelpers.php';

// Render the mail body (also used by tests/preview.php).
function renderCmdApprovedUnpaidMail(array $payload, string $templatePath): string {
    ob_start();
    include $templatePath;
    return ob_get_clean();
}

// Render + send the report mail with the Excel attached.
function sendCmdApprovedUnpaidMail($payload, $subject, $toAddresses, $ccAddresses, $attachment, $templatePath) {
    $body = renderCmdApprovedUnpaidMail($payload, $templatePath);
    [$fileName, $fileBytes, $fileMime] = $attachment;

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host     = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port     = 25;

    $mail->setFrom('noreply@adinndigital.com', 'CMD Approved'); // same sender name as the EB / License mails
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    foreach ($toAddresses as $email) $mail->addAddress($email);
    foreach ($ccAddresses as $email) $mail->addCC($email);

    $mail->addStringAttachment($fileBytes, $fileName, PHPMailer::ENCODING_BASE64, $fileMime);

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
}

/** Validate the request, build the payload and send ONE mail. */
function processCmdApprovedUnpaidRequest(array $data): array {
    if (empty($data['mailtype']) || $data['mailtype'] !== CAU_MAIL_TYPE) {
        throw new InvalidArgumentException("mailtype must be '" . CAU_MAIL_TYPE . "'");
    }
    $toAddresses = cauAddressList($data['to'] ?? []);
    $ccAddresses = cauAddressList($data['cc'] ?? []);
    if (!$toAddresses) {
        throw new InvalidArgumentException("'to' address is required");
    }
    if (empty($data['data']) || !is_array($data['data'])) {
        throw new InvalidArgumentException("'data' object is required");
    }

    $templatePath = __DIR__ . '/templates/cmdApprovedUnpaidReportTemplate.php';
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Template file not found");
    }

    $attachment = cauAttachment($data['attachment'] ?? null);
    $payload    = cauBuildPayload($data['data']);
    $subject    = cauBuildSubject($payload['as_on']);

    sendCmdApprovedUnpaidMail($payload, $subject, $toAddresses, $ccAddresses, $attachment, $templatePath);

    return ["status" => "success", "message" => "Mail sent successfully", "mailCount" => 1];
}

// ─────────────────────────────────────────
// HTTP Direct Request Handling Bootstrap
// ─────────────────────────────────────────
if (isset($_SERVER['REQUEST_METHOD'])) {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Content-Type: application/json");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Only POST allowed"]);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);

    try {
        echo json_encode(processCmdApprovedUnpaidRequest(is_array($data) ? $data : []));
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
