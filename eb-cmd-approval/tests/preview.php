<?php
// Render the sample payloads (tests/payloads.json) to HTML files — no mail is sent.
//   php tests/preview.php   → tests/out/<payload name>.html (application.html, advance.html, balance.html)
// Prints the subject and attachments of each mail.

require_once __DIR__ . '/../ebCmdApproval.php';

$payloads = json_decode(file_get_contents(__DIR__ . '/payloads.json'), true);
$outDir   = __DIR__ . '/out';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);

foreach ($payloads as $name => $request) {
    $built   = ebBuildPayload($request['data']);
    $subject = ebBuildSubject($built['payload']['stage'], (string)$built['payload']['media_codes'], (string)$built['payload']['reference_no']);
    $html    = renderEbCmdMail($built['payload'], __DIR__ . '/../templates/ebCmdTemplate.php');
    file_put_contents("$outDir/$name.html", $html);
    $files = implode(', ', array_map(function ($a) { return $a['name']; }, $built['attachment_urls']));
    echo "$name: $subject → tests/out/$name.html" . ($files !== '' ? " [attachments: $files]" : '') . "\n";
}
