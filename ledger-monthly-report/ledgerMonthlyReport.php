<?php

// ─────────────────────────────────────────
// Monthly Approved Bills Report mail — sent by the Node backend cron on the 1st of
// every month (bills CMD-approved in the previous month: Bill / New Bill / Advance).
// Called with { mailtype: "ledgermonthlyreport", to, cc, data, attachment: { name, content (base64), mime } }.
// The Excel ("Approved Bills" sheet) is attached as is.
// ─────────────────────────────────────────

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/ledgerMonthlyReportHelpers.php';

// Render the mail body (also used by tests/preview.php).
function renderLedgerMonthlyMail(array $payload, string $templatePath): string {
    ob_start();
    include $templatePath;
    return ob_get_clean();
}

// Render + send the report mail with the Excel attached.
function sendLedgerMonthlyMail($payload, $subject, $toAddresses, $ccAddresses, $attachment, $templatePath) {
    $body = renderLedgerMonthlyMail($payload, $templatePath);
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
function processLedgerMonthlyReportRequest(array $data): array {
    if (empty($data['mailtype']) || $data['mailtype'] !== LMR_MAIL_TYPE) {
        throw new InvalidArgumentException("mailtype must be '" . LMR_MAIL_TYPE . "'");
    }
    $toAddresses = lmrAddressList($data['to'] ?? []);
    $ccAddresses = lmrAddressList($data['cc'] ?? []);
    if (!$toAddresses) {
        throw new InvalidArgumentException("'to' address is required");
    }
    if (empty($data['data']) || !is_array($data['data'])) {
        throw new InvalidArgumentException("'data' object is required");
    }

    $templatePath = __DIR__ . '/templates/ledgerMonthlyReportTemplate.php';
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Template file not found");
    }

    $attachment = lmrAttachment($data['attachment'] ?? null);
    $payload    = lmrBuildPayload($data['data']);
    $subject    = lmrBuildSubject($payload['report_month']);

    sendLedgerMonthlyMail($payload, $subject, $toAddresses, $ccAddresses, $attachment, $templatePath);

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
        echo json_encode(processLedgerMonthlyReportRequest(is_array($data) ? $data : []));
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
