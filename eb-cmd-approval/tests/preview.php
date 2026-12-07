<?php
// Render the sample payloads to HTML files — no mail is sent.
//   php tests/preview.php
//     tests/payloads.json     → tests/out/application.html, advance.html, balance.html (EB CMD mail)
//     tests/billPayloads.json → tests/out/bill_rental_manager.html, bill_cmd.html (EB bill approved mail)
// Prints the subject and attachments of each mail.

require_once __DIR__ . '/../ebCmdApproval.php';
require_once __DIR__ . '/../ebBillManager.php';

$outDir = __DIR__ . '/out';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);
$names = function ($atts) { return implode(', ', array_map(function ($a) { return $a['name']; }, $atts)); };

foreach (json_decode(file_get_contents(__DIR__ . '/payloads.json'), true) as $name => $request) {
    $built   = ebBuildPayload($request['data']);
    $subject = ebBuildSubject($built['payload']['stage'], (string)$built['payload']['media_codes'], (string)$built['payload']['reference_no']);
    file_put_contents("$outDir/$name.html", renderEbCmdMail($built['payload'], __DIR__ . '/../templates/ebCmdTemplate.php'));
    $files = $names($built['attachment_urls']);
    echo "$name: $subject → tests/out/$name.html" . ($files !== '' ? " [attachments: $files]" : '') . "\n";
}

foreach (json_decode(file_get_contents(__DIR__ . '/billPayloads.json'), true) as $name => $request) {
    $built   = ebBuildBillPayload($request['data']);
    $p       = $built['payload'];
    $subject = ebBuildBillSubject((string)$p['media_codes'], (string)$p['bill']['from'], (string)$p['bill']['to']);
    file_put_contents("$outDir/$name.html", renderEbBillMail($p, __DIR__ . '/../templates/ebBillManagerTemplate.php'));
    $files = $names($built['attachment_urls']);
    echo "$name: $subject → tests/out/$name.html" . ($files !== '' ? " [attachments: $files]" : '') . "\n";
}
