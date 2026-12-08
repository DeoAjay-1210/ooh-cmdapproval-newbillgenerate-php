<?php
// Render the sample payload to HTML — no mail is sent.
//   php tests/preview.php   → tests/out/cmd_approved_unpaid_report.html
// Prints the subject and the attachment name.

require_once __DIR__ . '/../cmdApprovedUnpaidReport.php';

$outDir = __DIR__ . '/out';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);

$request = json_decode(file_get_contents(__DIR__ . '/payload.json'), true);
[$name] = cauAttachment($request['attachment']);
$payload = cauBuildPayload($request['data']);
$subject = cauBuildSubject($payload['as_on']);
file_put_contents("$outDir/cmd_approved_unpaid_report.html", renderCmdApprovedUnpaidMail($payload, __DIR__ . '/../templates/cmdApprovedUnpaidReportTemplate.php'));
echo "$subject → tests/out/cmd_approved_unpaid_report.html [attachment: $name]\n";
