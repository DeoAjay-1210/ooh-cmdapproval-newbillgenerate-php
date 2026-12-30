<?php
// ─────────────────────────────────────────
// Pure business-logic helpers for the EB CMD Approval mail
// (three stages: "application" / "advance" / "balance" approved by CMD).
// No PHPMailer / HTTP / header() calls in this file on purpose — it is
// required by ebCmdApproval.php for the live mail flow, and can also be
// required standalone (tests/preview.php).
//
// Function names are prefixed "eb" so this file never clashes with the
// license / new bill / advance bill helpers when deployed in the same folder.
// ─────────────────────────────────────────

$EB_STAGES = ['application', 'advance', 'balance'];

function ebText($v, $empty = '–') {
    $v = trim((string)($v ?? ''));
    return $v === '' ? $empty : $v;
}

// Indian number format: 1234567 → 12,34,567
function ebFmtAmount($n) {
    if ($n === null || $n === '') return '0';
    $n = (float)$n;
    $isNegative = $n < 0;
    $numStr = number_format(abs($n), 0, '.', '');
    $len = strlen($numStr);
    if ($len <= 3) {
        $formatted = $numStr;
    } else {
        $lastThree = substr($numStr, -3);
        $remaining = substr($numStr, 0, $len - 3);
        $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
        $formatted = $remaining . ',' . $lastThree;
    }
    return ($isNegative ? '-' : '') . $formatted;
}

function ebFetchRemoteFile($url, $timeoutSec = 15) {
    $context = stream_context_create([
        'http'  => ['timeout' => $timeoutSec, 'header' => "User-Agent: eb-cmd-mail\r\n"],
        'https' => ['timeout' => $timeoutSec, 'header' => "User-Agent: eb-cmd-mail\r\n"],
    ]);
    $data = @file_get_contents($url, false, $context);
    return $data === false ? null : $data;
}

// file extension / mime of an attachment URL (applicant photo is an image, the rest PDFs)
function ebFileExt(string $url): string {
    $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
    return in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $ext : 'pdf';
}
function ebMimeOf(string $ext): string {
    $map = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    return $map[$ext] ?? 'application/octet-stream';
}

// Template per stage: application has the license mail layout (see ebApplicationTemplate.php)
function ebTemplateFile(string $stage): string {
    return strtolower(trim($stage)) === 'application' ? 'ebApplicationTemplate.php' : 'ebCmdTemplate.php';
}

// Mail heading per stage (also used in the subject).
function ebStageTitle(string $stage): string {
    if ($stage === 'advance') return 'EB Other Amount Approved';
    if ($stage === 'balance') return 'EB Balance Amount Approved';
    return 'EB Application Approved';
}

// Subject:
//   application → "CMD EB Application Approved - <Media Codes> - <Application Ref No>"
//   advance     → "CMD EB Other Amount Approved - <Media Codes>"
//   balance     → "CMD EB Balance Amount Approved - <Media Codes>"
// Empty parts are skipped.
function ebBuildSubject(string $stage, string $mediaCodes, string $referenceNo = ''): string {
    $parts = [trim($mediaCodes)];
    if ($stage === 'application') $parts[] = trim($referenceNo);
    $parts = array_filter($parts, function ($p) { return $p !== ''; });
    return 'CMD ' . ebStageTitle($stage) . ($parts ? ' - ' . implode(' - ', $parts) : '');
}

// Only uploaded documents with an http(s) URL
function ebDocuments($docs): array {
    if (!is_array($docs)) return [];
    $out = [];
    foreach ($docs as $d) {
        if (!is_array($d)) continue;
        $url = trim((string)($d['url'] ?? ''));
        if ($url === '' || !preg_match('#^https?://#i', $url)) continue;
        $label = trim((string)($d['label'] ?? ''));
        $out[] = ['label' => $label !== '' ? $label : 'Document ' . (count($out) + 1), 'url' => $url];
    }
    return $out;
}

// ─────────────────────────────────────────
// data (from Node) → template payload. Throws InvalidArgumentException on an
// invalid stage or a missing advance / balance object.
// Returns ['payload', 'attachment_urls']: stage application → uploaded documents
// as attachments (['url', 'name', 'mime']); other stages → none.
// ─────────────────────────────────────────
function ebBuildPayload(array $data): array {
    global $EB_STAGES;

    $stage = strtolower(trim((string)($data['stage'] ?? '')));
    if (!in_array($stage, $EB_STAGES, true)) {
        throw new InvalidArgumentException("data.stage must be 'application', 'advance' or 'balance'");
    }

    $site = is_array($data['site'] ?? null) ? $data['site'] : [];
    $app  = is_array($data['application'] ?? null) ? $data['application'] : [];
    $adv  = is_array($data['advance'] ?? null) ? $data['advance'] : null;
    $bal  = is_array($data['balance'] ?? null) ? $data['balance'] : null;
    $ovr  = is_array($data['overall'] ?? null) ? $data['overall'] : null;
    $rec  = is_array($data['receipt'] ?? null) ? $data['receipt'] : null;

    if ($stage === 'advance' && !$adv) throw new InvalidArgumentException("'data.advance' object is required for stage 'advance'");
    if ($stage === 'balance' && !$bal) throw new InvalidArgumentException("'data.balance' object is required for stage 'balance'");

    // ── faces ──
    $faces = [];
    foreach ((is_array($site['faces'] ?? null) ? $site['faces'] : []) as $f) {
        if (!is_array($f)) continue;
        $faces[] = [
            'code'     => ebText($f['mediaCode'] ?? ''),
            'name'     => ebText($f['mediaName'] ?? ''),
            'type'     => ebText($f['mediaType'] ?? ''),
            'location' => ebText($f['location'] ?? ''),
        ];
    }

    // ── balance items ──
    $items = [];
    if ($bal) {
        foreach ((is_array($bal['items'] ?? null) ? $bal['items'] : []) as $it) {
            if (!is_array($it)) continue;
            $amt = (float)($it['amount'] ?? 0);
            // CHANGED - + percent (share of the balance when split by percentage; '' when not)
            $pct = (float)($it['percent'] ?? 0);
            $items[] = ['name' => ebText($it['name'] ?? '', 'Item ' . (count($items) + 1)), 'amount' => ebFmtAmount($amt), 'percent' => $pct > 0 ? rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') . '%' : ''];
        }
    }

    $payload = [
        'stage'          => $stage,
        'mail_title'     => ebStageTitle($stage),
        'media_name'     => trim((string)($site['mediaName'] ?? '')),
        'media_codes'    => trim((string)($site['mediaCodes'] ?? '')),
        'city'           => trim((string)($site['city'] ?? '')),
        'address'        => trim((string)($site['fullAddress'] ?? '')),
        'faces'          => $faces,
        'reference_no'   => trim((string)($app['applicationReferenceNo'] ?? '')),
        'application'    => [
            'applicant_name' => ebText($app['applicantName'] ?? ''),
            'address'        => ebText($app['address'] ?? ''),
            'date'           => ebText($app['applicationDate'] ?? ''),
            'reference_no'   => ebText($app['applicationReferenceNo'] ?? ''),
            'supply_type'    => ebText($app['supplyType'] ?? ''), // CHANGED - was category + tariff
            'load'           => ebText($app['loadApplied'] ?? ''),
            'phase'          => ebText($app['phase'] ?? ''),
            'fee'            => ebFmtAmount($app['applicationFee'] ?? 0),
            'documents'      => ebDocuments($app['documents'] ?? []),
        ],
        'receipt'        => $rec ? [
            'receipt_no'   => ebText($rec['receiptNo'] ?? ''),
            'receipt_date' => ebText($rec['receiptDate'] ?? ''),
            'amount'       => ebFmtAmount($rec['receiptAmount'] ?? 0),
        ] : null,
        'advance'        => $adv ? [
            'payee_name'  => ebText($adv['payeeName'] ?? ''),
            'payee_phone' => ebText($adv['payeePhone'] ?? ''),
            'amount'      => ebFmtAmount($adv['amount'] ?? 0),
        ] : null,
        'balance'        => $bal ? [
            'payee_name'     => ebText($bal['payeeName'] ?? ''),
            'payee_phone'    => ebText($bal['payeePhone'] ?? ''),
            'items'          => $items,
            // NEW - split entered in percentages (every item has a %) -> the table shows the % only; else the amount (Rs) only
            'pct_mode'       => !empty($items) && count(array_filter($items, function ($i) { return $i['percent'] === ''; })) === 0,
            'advance_paid'   => (float)($bal['advancePaid'] ?? 0) > 0 ? ebFmtAmount($bal['advancePaid']) : '', // only when it is taken off the items
            'balance_amount' => ebFmtAmount($bal['balanceAmount'] ?? 0),
        ] : null,
        'overall'        => ($stage === 'balance' && $ovr) ? [
            'application_fee' => ebFmtAmount($ovr['applicationFee'] ?? 0),
            'advance_amount'  => ebFmtAmount($ovr['advanceAmount'] ?? 0),
            'balance_amount'  => ebFmtAmount($ovr['balanceAmount'] ?? 0),
            'grand_total'     => ebFmtAmount($ovr['grandTotal'] ?? 0),
        ] : null,
        'requested_by'       => trim((string)($data['requestedBy'] ?? '')),
        'requested_at'       => trim((string)($data['requestedAt'] ?? '')),
        'approved_by'        => trim((string)($data['approvedBy'] ?? '')),
        'approved_at'        => trim((string)($data['approvedAt'] ?? '')),
        'remark'             => trim((string)($data['remark'] ?? '')),
        'cmd_remark'         => trim((string)($data['cmdRemark'] ?? '')),
        'resubmit_count'     => max(0, (int)($data['resubmitCount'] ?? 0)),
        'last_reject_reason' => trim((string)($data['lastRejectReason'] ?? '')),
    ];

    // application documents → attachments (application stage only); balance → the meter invoice
    $attachments = [];
    foreach (ebDocuments([['label' => 'Meter Invoice', 'url' => $stage === 'balance' ? ($bal['meterInvoiceUrl'] ?? '') : '']]) as $doc) {
        $ext = ebFileExt($doc['url']);
        $attachments[] = ['url' => $doc['url'], 'name' => $doc['label'] . '.' . $ext, 'mime' => ebMimeOf($ext)];
    }
    if ($stage === 'application') {
        foreach ($payload['application']['documents'] as $doc) {
            $ext  = ebFileExt($doc['url']);
            $name = trim(preg_replace('/[^A-Za-z0-9 ._-]+/', '', (string)$doc['label']));
            $attachments[] = ['url' => $doc['url'], 'name' => ($name !== '' ? $name : 'document') . '.' . $ext, 'mime' => ebMimeOf($ext)];
        }
    }
    $payload['attachment_count'] = count($attachments);

    return ['payload' => $payload, 'attachment_urls' => $attachments];
}

// ─────────────────────────────────────────
// ✅ NEW — EB bill approved mail (mailtype "ebbillapproval").
// Approved by Rental Manager (< 5000) or CMD (≥ 5000). No CMD wording unless the
// approver is the CMD; the bill summary PDF is the only attachment.
// ─────────────────────────────────────────

// Subject: "EB Bill Approved - <Media Codes>"
// CHANGED - no bill dates in the subject: every month's mail of a site has the SAME subject,
// so the mail app can group them (the bill period is shown in the mail body).
function ebBuildBillSubject(string $mediaCodes, string $title = 'EB Bill Approved'): string {
    $codes = trim($mediaCodes);
    return $title . ($codes !== '' ? ' - ' . $codes : '');
}

// Summary PDF sent by Node inside the request: ['fileName' => ..., 'contentBase64' => ...].
// → ['name', 'data', 'mime'], or null when it is missing or not a PDF.
function ebBillPdfAttachment($pdf): ?array {
    if (!is_array($pdf)) return null;
    $data = base64_decode((string)($pdf['contentBase64'] ?? ''), true);
    if ($data === false || strncmp($data, '%PDF-', 5) !== 0) return null;
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string)($pdf['fileName'] ?? '')));
    if (!preg_match('/\.pdf$/i', $name)) $name = 'EB_Bill_Summary.pdf';
    return ['name' => $name, 'data' => $data, 'mime' => 'application/pdf'];
}

// data (from Node) → template payload + attachments (bill summary PDF). Throws on a missing bill.
function ebBuildBillPayload(array $data): array {
    $site = is_array($data['site'] ?? null) ? $data['site'] : [];
    $conn = is_array($data['connection'] ?? null) ? $data['connection'] : [];
    $bill = is_array($data['bill'] ?? null) ? $data['bill'] : null;
    if (!$bill) throw new InvalidArgumentException("'data.bill' object is required");

    $faces = [];
    foreach ((is_array($site['faces'] ?? null) ? $site['faces'] : []) as $f) {
        if (!is_array($f)) continue;
        $faces[] = [
            'code'     => ebText($f['mediaCode'] ?? ''),
            'name'     => ebText($f['mediaName'] ?? ''),
            'type'     => ebText($f['mediaType'] ?? ''),
            'location' => ebText($f['location'] ?? ''),
        ];
    }
    $approver = trim((string)($data['approvedByRole'] ?? ''));
    $owner = is_array($data['landowner'] ?? null) ? $data['landowner'] : null; // landowner payment only

    $payload = [
        'mail_title'      => $owner ? 'Landowner EB Payment Approved' : 'EB Bill Approved',
        'landowner'       => $owner ? [
            'name'       => ebText($owner['name'] ?? ''),
            'phone'      => ebText($owner['phone'] ?? ''),
            'bank_name'  => ebText($owner['bankName'] ?? ''),
            'account_no' => ebText($owner['accountNumber'] ?? ''),
            'ifsc'       => ebText(strtoupper((string)($owner['ifsc'] ?? ''))),
            'last_month' => ebText($data['lastBillMonth'] ?? ''),
            'current_month' => ebText($data['currentBillMonth'] ?? ''),
            'approver'   => ebText($data['approvedByName'] ?? ''),
            'approved_on' => ebText($data['approvedOn'] ?? ''),
            'executive'  => ebText($data['executiveName'] ?? ''),
        ] : null,
        'approved_by'     => $approver,
        'media_name'      => trim((string)($site['mediaName'] ?? '')),
        'media_codes'     => trim((string)($site['mediaCodes'] ?? '')),
        'city'            => trim((string)($site['city'] ?? '')),
        'address'         => trim((string)($site['fullAddress'] ?? '')),
        'faces'           => $faces,
        'connection'      => [
            'sc_no'          => ebText($conn['serviceConnectionNumber'] ?? ''),
            'meter_no'       => ebText($conn['meterNumber'] ?? ''),
            'account_holder' => ebText($conn['accountHolderName'] ?? ''),
            // NEW - bank details
            'bank_name'      => ebText($conn['bankName'] ?? ''),
            'account_no'     => ebText($conn['accountNumber'] ?? ''),
            'ifsc'           => ebText(strtoupper((string)($conn['ifsc'] ?? ''))),
        ],
        'bill'            => [
            'from'   => trim((string)($bill['billFromDate'] ?? '')),
            'to'     => trim((string)($bill['billToDate'] ?? '')),
            'days'   => (int)($bill['billDays'] ?? 0),
            'units'  => rtrim(rtrim(number_format((float)($bill['units'] ?? 0), 2, '.', ''), '0'), '.'),
            'amount' => ebFmtAmount($bill['amount'] ?? 0),
        ],
        'remark'          => trim((string)($bill['remark'] ?? '')),
        'approval_remark' => trim((string)($data['approvalRemark'] ?? '')),
    ];

    $pdf = ebBillPdfAttachment($bill['billPdf'] ?? null);
    $attachments = $pdf === null ? [] : [$pdf];
    $payload['attachment_count'] = count($attachments);

    return ['payload' => $payload, 'attachments' => $attachments];
}
