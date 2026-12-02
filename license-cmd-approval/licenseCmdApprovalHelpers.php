<?php
// ─────────────────────────────────────────
// Pure business-logic helpers for the License CMD Approval mail
// (license request NEW / RENEWAL). No PHPMailer / HTTP / header() calls in
// this file on purpose — it is required by licenseCmdApproval.php for the live
// mail flow, and can also be required standalone (tests/preview.php).
//
// Function names are prefixed "lc" so this file never clashes with
// cmdApprovalHelpers.php / newBillCmdApprovalHelpers.php when they are
// deployed in the same folder.
// ─────────────────────────────────────────

$LC_REQUEST_TYPE = [
    'NEW'     => 'New License',
    'RENEWAL' => 'License Renewal',
];

function lcText($v, $empty = '–') {
    $v = trim((string)($v ?? ''));
    return $v === '' ? $empty : $v;
}

// Indian number format: 1234567 → 12,34,567
function lcFmtAmount($n) {
    if ($n === null || $n === '') return '';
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

function lcFmtNumber($n) {
    if ($n === null || $n === '') return '';
    $n = (float)$n;
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

function lcFetchRemoteFile($url, $timeoutSec = 15) {
    $context = stream_context_create([
        'http'  => ['timeout' => $timeoutSec, 'header' => "User-Agent: license-cmd-mail\r\n"],
        'https' => ['timeout' => $timeoutSec, 'header' => "User-Agent: license-cmd-mail\r\n"],
    ]);
    $data = @file_get_contents($url, false, $context);
    return $data === false ? null : $data;
}

// Subject: "CMD License Approved - <Media Code> - <Bill No>"
//          "CMD License Renewal Approved - <Media Code> - <Bill No>"
function lcBuildSubject(bool $isRenewal, string $mediaCode, string $billNo = ''): string {
    $parts = array_filter([trim($mediaCode), trim($billNo)], function ($p) { return $p !== ''; });
    $title = $isRenewal ? 'CMD License Renewal Approved' : 'CMD License Approved';
    return $title . ($parts ? ' - ' . implode(' - ', $parts) : '');
}

// ─────────────────────────────────────────
// data (from Node) → template payload. Throws InvalidArgumentException when
// requestType / license is missing. Returns ['payload', 'attachment_urls'].
// ─────────────────────────────────────────
function lcBuildPayload(array $data): array {
    global $LC_REQUEST_TYPE;

    $requestType = strtoupper(trim((string)($data['requestType'] ?? '')));
    if (!in_array($requestType, ['NEW', 'RENEWAL'], true)) {
        throw new InvalidArgumentException("data.requestType must be 'NEW' or 'RENEWAL'");
    }
    $l = is_array($data['license'] ?? null) ? $data['license'] : null;
    if (!$l) throw new InvalidArgumentException("'data.license' object is required");

    $isRenewal = $requestType === 'RENEWAL';
    $media     = is_array($data['media'] ?? null) ? $data['media'] : [];

    $address = trim((string)($media['fullAddress'] ?? ''));
    if ($address === '') {
        $address = implode(', ', array_filter([$media['location'] ?? '', $media['city'] ?? '', $media['state'] ?? '']));
    }

    $length = (float)($l['length'] ?? 0);
    $width  = (float)($l['width'] ?? 0);
    $sqft   = isset($l['totalSqFt']) ? (float)$l['totalSqFt'] : $length * $width;
    $size   = ($length > 0 && $width > 0)
        ? lcFmtNumber($length) . ' x ' . lcFmtNumber($width) . ' ft (' . lcFmtNumber($sqft) . ' sq.ft)'
        : '';

    $ya       = is_array($l['yearAmounts'] ?? null) ? $l['yearAmounts'] : [];
    $year1    = (float)($ya['year1'] ?? 0);
    $year2    = (float)($ya['year2'] ?? 0);
    $year3    = (float)($ya['year3'] ?? 0);
    // financial year label per year ("2025-2026"); none → "Year 1" / "Year 2" / "Year 3"
    $fy       = is_array($l['financialYears'] ?? null) ? $l['financialYears'] : [];
    $fyLabel  = function ($key, $n) use ($fy) { $v = trim((string)($fy[$key] ?? '')); return $v !== '' ? $v : 'Year ' . $n; };
    $total    = isset($l['totalAmount']) ? (float)$l['totalAmount'] : $year1 + $year2 + $year3;
    $gst      = (float)($l['gstAmount'] ?? 0);
    $gstPct   = (float)($l['gstPercentage'] ?? 0);
    $withGst  = isset($l['totalAmountWithGst']) ? (float)$l['totalAmountWithGst'] : $total + $gst;
    $appAmt   = (float)($l['applicationAmount'] ?? 0);
    // "Other Charges" in the mail = bribeAmount in the request
    $other    = (float)($l['bribeAmount'] ?? ($l['otherCharges'] ?? 0));
    $grand    = isset($l['grandTotal']) ? (float)$l['grandTotal'] : $withGst + $appAmt + $other;

    $cur = is_array($data['currentLicense'] ?? null) ? $data['currentLicense'] : null;

    $quotationUrl = trim((string)($data['quotationUrl'] ?? ''));
    $label = trim((string)($data['label'] ?? ''));
    if ($label === '') {
        $label = $LC_REQUEST_TYPE[$requestType] ?? '';
    }

    $payload = [
        'is_renewal'       => $isRenewal,
        'request_type'     => $LC_REQUEST_TYPE[$requestType],
        'bill_no'          => trim((string)($data['billNo'] ?? '')), // ADINN OOH bill number (CMD approval)
        'label'            => $label,
        'media_code'       => trim((string)($media['mediaCode'] ?? '')),
        'media_name'       => trim((string)($media['mediaName'] ?? '')),
        'media_type'       => trim((string)($media['mediaType'] ?? '')),
        'media_address'    => $address,
        'media_size'       => $size,
        'lighting_type'    => trim((string)($l['lightingType'] ?? '')),
        'requested_by'     => trim((string)($data['requestedBy'] ?? '')),
        'requested_at'     => trim((string)($data['requestedAt'] ?? '')),
        'current_license'  => ($isRenewal && $cur) ? [
            'license_number' => lcText($cur['licenseNumber'] ?? ''),
            'valid_till'     => lcText($cur['licenseValidTill'] ?? ''),
            'status'         => lcText($cur['licenseStatusName'] ?? ''),
        ] : null,
        'years'            => [
            ['label' => $fyLabel('year1', 1), 'amount' => lcFmtAmount($year1)],
            ['label' => $fyLabel('year2', 2), 'amount' => lcFmtAmount($year2)],
            ['label' => $fyLabel('year3', 3), 'amount' => lcFmtAmount($year3)],
        ],
        'total_amount'     => lcFmtAmount($total),
        'has_gst'          => $gst > 0,
        'gst_pct'          => $gstPct > 0 ? lcFmtNumber($gstPct) : '',
        'gst_amount'       => lcFmtAmount($gst),
        'total_with_gst'   => lcFmtAmount($withGst),
        'application_amount' => lcFmtAmount($appAmt),
        'other_charges'    => lcFmtAmount($other),
        'grand_total'      => lcFmtAmount($grand),
        'request_remark'   => trim((string)($data['requestRemark'] ?? '')),
        'cmd_remark'       => trim((string)($data['cmdRemark'] ?? '')),
        'quotation_attached' => $quotationUrl !== '',
    ];

    return [
        'payload'         => $payload,
        'attachment_urls' => $quotationUrl !== '' ? [$quotationUrl] : [],
    ];
}
