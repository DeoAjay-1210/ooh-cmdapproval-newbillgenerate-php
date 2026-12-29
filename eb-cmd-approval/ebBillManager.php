<?php

// ─────────────────────────────────────────
// EB Bill Approved mail — sent AFTER an EB bill is approved
// (Rental Manager for bills below 5000, CMD for 5000 and above).
// Called by the Node backend with { mailtype: "ebbillapproval", to, cc, data }.
// mailtype "eblandownerpayment": the fixed EB amount paid to a landowner (data.landowner), own sender name and subject.
// No header image and no CMD wording (approver role name only). Bill summary PDF attached.
// ─────────────────────────────────────────

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/ebCmdApprovalHelpers.php';

// Render the mail body (also used by tests/preview.php).
function renderEbBillMail(array $payload, string $templatePath): string {
    ob_start();
    include $templatePath;
    return ob_get_clean();
}

// Render + send one EB bill approved email.
function sendEbBillMail($payload, $subject, $toAddresses, $ccAddresses, $attachments, $templatePath, $fromName = 'EB Bill Approved') {
    $body = renderEbBillMail($payload, $templatePath);

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host     = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port     = 25;

    $mail->setFrom('noreply@adinndigital.com', $fromName);
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    foreach ($toAddresses as $email) {
        if (!empty(trim($email))) $mail->addAddress(trim($email));
    }
    foreach ($ccAddresses as $email) {
        if (!empty(trim($email))) $mail->addCC(trim($email));
    }

    // bill summary PDF (its bytes come inside the request)
    foreach ($attachments as $att) {
        $mail->addStringAttachment($att['data'], $att['name'], PHPMailer::ENCODING_BASE64, $att['mime']);
    }

    // no In-Reply-To / References: they pointed to a mail that was never sent, which can look like phishing to Gmail

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
}

/** Validate the request, build the payload and send ONE mail. */
function processEbBillApprovalRequest(array $data): array {
    $mailType = $data['mailtype'] ?? '';
    if (!in_array($mailType, ['ebbillapproval', 'eblandownerpayment'], true)) {
        throw new InvalidArgumentException("mailtype must be 'ebbillapproval' or 'eblandownerpayment'");
    }
    $isLandowner = $mailType === 'eblandownerpayment';
    if (empty($data['to'])) {
        throw new InvalidArgumentException("'to' address is required");
    }
    if (empty($data['data']) || !is_array($data['data'])) {
        throw new InvalidArgumentException("'data' object is required");
    }

    $toAddresses = $data['to'] ?? [];
    $ccAddresses = $data['cc'] ?? [];
    if (is_string($toAddresses)) $toAddresses = explode(',', $toAddresses);
    if (is_string($ccAddresses)) $ccAddresses = explode(',', $ccAddresses);

    $templatePath = __DIR__ . '/templates/ebBillManagerTemplate.php';
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Template file not found");
    }

    if ($isLandowner && (empty($data['data']['landowner']) || !is_array($data['data']['landowner']))) {
        throw new InvalidArgumentException("'data.landowner' object is required");
    }

    $built   = ebBuildBillPayload($data['data']);
    $p       = $built['payload'];
    $subject = ebBuildBillSubject((string)$p['media_codes'], (string)$p['mail_title']); // CHANGED - no dates (same subject every month)

    sendEbBillMail($p, $subject, $toAddresses, $ccAddresses, $built['attachments'], $templatePath, (string)$p['mail_title']);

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

    $data = !empty($_POST) ? $_POST : json_decode(file_get_contents("php://input"), true);

    try {
        echo json_encode(processEbBillApprovalRequest($data ?? []));
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
