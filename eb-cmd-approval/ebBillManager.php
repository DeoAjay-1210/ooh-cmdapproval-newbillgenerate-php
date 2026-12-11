<?php

// ─────────────────────────────────────────
// EB Bill Approved mail — sent AFTER an EB bill is approved
// (Rental Manager for bills below 5000, CMD for 5000 and above).
// Called by the Node backend with { mailtype: "ebbillapproval", to, cc, data }.
// No header image and no CMD wording (approver role name only). Meter photo attached.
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
function sendEbBillMail($payload, $subject, $toAddresses, $ccAddresses, $attachments, $templatePath, $threadId = '') {
    $body = renderEbBillMail($payload, $templatePath);

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host     = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port     = 25;

    $mail->setFrom('noreply@adinndigital.com', 'EB Bill Approved');
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    foreach ($toAddresses as $email) {
        if (!empty(trim($email))) $mail->addAddress(trim($email));
    }
    foreach ($ccAddresses as $email) {
        if (!empty(trim($email))) $mail->addCC(trim($email));
    }

    // meter photo attachment; a failed fetch is skipped
    foreach ($attachments as $att) {
        $url = trim((string)($att['url'] ?? ''));
        if ($url === '') continue;
        $fileData = ebFetchRemoteFile($url);
        if ($fileData === null) continue;
        $mail->addStringAttachment($fileData, (string)($att['name'] ?? 'Meter Photo.jpg'), PHPMailer::ENCODING_BASE64, (string)($att['mime'] ?? 'image/jpeg'));
    }

    // NEW - same thread for every month's mail of the site
    if ($threadId !== '') {
        $mail->addCustomHeader('In-Reply-To', $threadId);
        $mail->addCustomHeader('References', $threadId);
    }

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
}

/** Validate the request, build the payload and send ONE mail. */
function processEbBillApprovalRequest(array $data): array {
    if (empty($data['mailtype']) || $data['mailtype'] !== 'ebbillapproval') {
        throw new InvalidArgumentException("mailtype must be 'ebbillapproval'");
    }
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

    $built   = ebBuildBillPayload($data['data']);
    $p       = $built['payload'];
    $subject = ebBuildBillSubject((string)$p['media_codes']); // CHANGED - no dates (one thread per site)

    sendEbBillMail($p, $subject, $toAddresses, $ccAddresses, $built['attachment_urls'], $templatePath, ebBillThreadId((string)$p['media_codes']));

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
