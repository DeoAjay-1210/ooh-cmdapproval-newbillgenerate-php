<?php

// ─────────────────────────────────────────
// License CMD Approval mail — sent AFTER the CMD approves (notification only).
// Two stages: data.stage = "application" (application approved) or
// "amount" (license amount approved, requestType First / Renewal).
// ✅ NEW — data.stage = "otheramount": Other Amount approved (main or additional
// request), own template templates/licenseOtherAmountTemplate.php.
// Called by the Node backend with { mailtype: "licensecmdapproval", to, cc, data }.
// Same design as newBillCmdApproval.php (same header image, cards, footer).
// ─────────────────────────────────────────

// ─────────────────────────────────────────
// Dependencies (vendor/ next to this file, or one folder up)
// ─────────────────────────────────────────
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
require_once __DIR__ . '/licenseCmdApprovalHelpers.php';

// ─────────────────────────────────────────
// Render the mail body (also used by tests/preview.php).
// ─────────────────────────────────────────
function renderLicenseCmdMail(array $payload, string $templatePath): string {
    ob_start();
    include $templatePath;
    return ob_get_clean();
}

// ─────────────────────────────────────────
// Render + send one License CMD approval email.
// ─────────────────────────────────────────
function sendLicenseCmdMail($payload, $subject, $toAddresses, $ccAddresses, $attachmentUrls, $templatePath) {
    $body = renderLicenseCmdMail($payload, $templatePath);

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host     = 'localhost';
    $mail->SMTPAuth = false;
    $mail->Port     = 25;

    $mail->setFrom('noreply@adinndigital.com', 'CMD Approved');
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    foreach ($toAddresses as $email) {
        if (!empty(trim($email))) {
            $mail->addAddress(trim($email));
        }
    }

    foreach ($ccAddresses as $email) {
        if (!empty(trim($email))) {
            $mail->addCC(trim($email));
        }
    }

    // PDF attachments: application documents (['url', 'name'] or a plain URL).
    // A failed fetch is skipped, not fatal.
    foreach ($attachmentUrls as $att) {
        $pdfUrl = trim((string)(is_array($att) ? ($att['url'] ?? '') : $att));
        if ($pdfUrl === '') continue;
        $pdfData = lcFetchRemoteFile($pdfUrl);
        if ($pdfData === null) continue;
        $filename = (is_array($att) && trim((string)($att['name'] ?? '')) !== '')
            ? trim((string)$att['name'])
            : (basename(parse_url($pdfUrl, PHP_URL_PATH) ?: '') ?: 'document.pdf');
        $mail->addStringAttachment($pdfData, $filename, PHPMailer::ENCODING_BASE64, 'application/pdf');
    }

    $mail->Subject = $subject;
    $mail->Body    = $body;
    $mail->send();
}

/**
 * Validate the request, build the payload and send ONE mail.
 * Reused by the HTTP call below and by tests.
 */
function processLicenseCmdApprovalRequest(array $data): array {
    if (empty($data['mailtype']) || $data['mailtype'] !== 'licensecmdapproval') {
        throw new InvalidArgumentException("mailtype must be 'licensecmdapproval'");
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

    // ✅ NEW — stage "otheramount": own payload / subject / template (other stages unchanged)
    if (lcIsOtherAmountStage($data['data']['stage'] ?? '')) {
        $templatePath = __DIR__ . '/templates/licenseOtherAmountTemplate.php';
        if (!file_exists($templatePath)) {
            throw new RuntimeException("Template file not found");
        }
        $built   = lcBuildOtherAmountPayload($data['data']);
        $subject = lcBuildOtherAmountSubject($built['payload']['is_additional'], (string)$built['payload']['media_code']);
        sendLicenseCmdMail($built['payload'], $subject, $toAddresses, $ccAddresses, $built['attachment_urls'], $templatePath);
        return ["status" => "success", "message" => "Mail sent successfully", "mailCount" => 1];
    }

    $templatePath = __DIR__ . '/templates/licenseCmdTemplate.php';
    if (!file_exists($templatePath)) {
        throw new RuntimeException("Template file not found");
    }

    $built   = lcBuildPayload($data['data']);
    $subject = lcBuildSubject(
        $built['payload']['stage'],
        $built['payload']['is_renewal'],
        (string)($built['payload']['media_code'] ?? ''),
        (string)($built['payload']['application_number'] ?? '')
    );

    sendLicenseCmdMail($built['payload'], $subject, $toAddresses, $ccAddresses, $built['attachment_urls'], $templatePath);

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

    if (!empty($_POST)) {
        $data = $_POST;
    } else {
        $data = json_decode(file_get_contents("php://input"), true);
    }

    try {
        $result = processLicenseCmdApprovalRequest($data ?? []);
        echo json_encode($result);
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
