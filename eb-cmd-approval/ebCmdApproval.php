<?php

// ─────────────────────────────────────────
// EB CMD Approval mail — sent AFTER the CMD approves (notification only).
// Three stages: data.stage = "application" (EB application approved, documents attached),
// "advance" (advance approved) or "balance" (balance approved, overall summary).
// Called by the Node backend with { mailtype: "ebcmdapproval", to, cc, data }.
// Same design as licenseCmdApproval.php (same header image, cards, footer).
// ─────────────────────────────────────────

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/ebCmdApprovalHelpers.php';

// ─────────────────────────────────────────
// Render the mail body (also used by tests/preview.php).
// ─────────────────────────────────────────
function renderEbCmdMail(array $payload, string $templatePath): string {
    ob_start();
    include $templatePath;
    return ob_get_clean();
}

// ─────────────────────────────────────────
// Render + send one EB CMD approval email.
// ─────────────────────────────────────────
function sendEbCmdMail($payload, $subject, $toAddresses, $ccAddresses, $attachments, $templatePath) {
    $body = renderEbCmdMail($payload, $templatePath);

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host     = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port     = 25;

    $mail->setFrom('noreply@adinndigital.com', 'CMD Approved');
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    foreach ($toAddresses as $email) {
        if (!empty(trim($email))) $mail->addAddress(trim($email));
    }
    foreach ($ccAddresses as $email) {
        if (!empty(trim($email))) $mail->addCC(trim($email));
    }

    // attachments: application documents (PDF / applicant photo). A failed fetch is skipped.
    foreach ($attachments as $att) {
        $url = trim((string)($att['url'] ?? ''));
        if ($url === '') continue;
        $fileData = ebFetchRemoteFile($url);
        if ($fileData === null) continue;
        $mail->addStringAttachment($fileData, (string)($att['name'] ?? 'document.pdf'), PHPMailer::ENCODING_BASE64, (string)($att['mime'] ?? 'application/pdf'));
    }

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
}

/**
 * Validate the request, build the payload and send ONE mail.
 */
function processEbCmdApprovalRequest(array $data): array {
    if (empty($data['mailtype']) || $data['mailtype'] !== 'ebcmdapproval') {
        throw new InvalidArgumentException("mailtype must be 'ebcmdapproval'");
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

    $templatePath = __DIR__ . '/templates/' . ebTemplateFile((string)($data['data']['stage'] ?? ''));
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Template file not found");
    }

    $built   = ebBuildPayload($data['data']);
    $subject = ebBuildSubject($built['payload']['stage'], (string)$built['payload']['media_codes'], (string)$built['payload']['reference_no']);

    sendEbCmdMail($built['payload'], $subject, $toAddresses, $ccAddresses, $built['attachment_urls'], $templatePath);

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
        echo json_encode(processEbCmdApprovalRequest($data ?? []));
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
