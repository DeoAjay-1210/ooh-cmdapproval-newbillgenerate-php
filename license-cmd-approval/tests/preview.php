<?php
// Render the sample payloads (tests/payloads.json) to HTML files — no mail is sent.
//   php tests/preview.php            → tests/out/<payload name>.html
//   (application.html, amount_first.html, amount_renewal.html)
// Prints the subject of each mail.

require_once __DIR__ . '/../licenseCmdApproval.php';

$payloads = json_decode(file_get_contents(__DIR__ . '/payloads.json'), true);
$outDir   = __DIR__ . '/out';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);

foreach ($payloads as $name => $request) {
    // ✅ NEW — Other Amount payloads use their own builder / template
    if (lcIsOtherAmountStage($request['data']['stage'] ?? '')) {
        $built   = lcBuildOtherAmountPayload($request['data']);
        $subject = lcBuildOtherAmountSubject($built['payload']['is_additional'], (string)$built['payload']['media_code']);
        $html    = renderLicenseCmdMail($built['payload'], __DIR__ . '/../templates/licenseOtherAmountTemplate.php');
        file_put_contents("$outDir/$name.html", $html);
        echo "$name: $subject → tests/out/$name.html\n";
        continue;
    }
    $built   = lcBuildPayload($request['data']);
    $subject = lcBuildSubject(
        $built['payload']['stage'],
        $built['payload']['is_renewal'],
        (string)$built['payload']['media_code'],
        (string)$built['payload']['application_number']
    );
    $html    = renderLicenseCmdMail($built['payload'], __DIR__ . '/../templates/licenseCmdTemplate.php');
    file_put_contents("$outDir/$name.html", $html);
    echo "$name: $subject → tests/out/$name.html\n";
}
