<?php
// Render the sample payload to HTML — no mail is sent.
//   php tests/preview.php   → tests/out/ledger_monthly_report.html
// Prints the subject and the attachment name.

require_once __DIR__ . '/../ledgerMonthlyReport.php';

$outDir = __DIR__ . '/out';
if (!is_dir($outDir)) mkdir($outDir, 0777, true);

$request = json_decode(file_get_contents(__DIR__ . '/payload.json'), true);
[$name] = lmrAttachment($request['attachment']);
$payload = lmrBuildPayload($request['data']);
$subject = lmrBuildSubject($payload['report_month']);
file_put_contents("$outDir/ledger_monthly_report.html", renderLedgerMonthlyMail($payload, __DIR__ . '/../templates/ledgerMonthlyReportTemplate.php'));
echo "$subject → tests/out/ledger_monthly_report.html [attachment: $name]\n";
