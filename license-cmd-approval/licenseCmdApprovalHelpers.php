<?php
// ─────────────────────────────────────────
// Pure business-logic helpers for the License CMD Approval mail
// (two stages: "application" approved / "amount" approved, First or Renewal).
// No PHPMailer / HTTP / header() calls in this file on purpose — it is
// required by licenseCmdApproval.php for the live mail flow, and can also be
// required standalone (tests/preview.php).
//
// Function names are prefixed "lc" so this file never clashes with
// cmdApprovalHelpers.php / newBillCmdApprovalHelpers.php when they are
// deployed in the same folder.
// ─────────────────────────────────────────

$LC_STAGES = ['application', 'amount'];

$LC_REQUEST_TYPE = [
    'FIRST'   => 'First License',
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

// Mail heading per stage (also used in the template intro line).
function lcStageTitle(string $stage, bool $isRenewal): string {
    if ($stage === 'application') return 'License Application Approved';
    return $isRenewal ? 'License Renewal Amount Approved' : 'License Amount Approved';
}

// Subject:
//   application     → "CMD License Application Approved - <Media Code> - <Application No>"
//   amount, first   → "CMD License Amount Approved - <Media Code>"
//   amount, renewal → "CMD License Renewal Amount Approved - <Media Code>"
// Empty parts are skipped (no trailing " - ").
function lcBuildSubject(string $stage, bool $isRenewal, string $mediaCode, string $applicationNumber = ''): string {
    $parts = [trim($mediaCode)];
    if ($stage === 'application') {
        $parts[] = trim($applicationNumber);
    }
    $parts = array_filter($parts, function ($p) { return $p !== ''; });
    $title = 'CMD ' . lcStageTitle($stage, $isRenewal);
    return $title . ($parts ? ' - ' . implode(' - ', $parts) : '');
}

// "L x B ft (sqft sq.ft)" — '' when length / breadth missing.
function lcSizeText($length, $breadth, $totalSqFt = null): string {
    $length  = (float)($length ?? 0);
    $breadth = (float)($breadth ?? 0);
    if ($length <= 0 || $breadth <= 0) return '';
    $sqft = ($totalSqFt !== null && $totalSqFt !== '') ? (float)$totalSqFt : $length * $breadth;
    return lcFmtNumber($length) . ' x ' . lcFmtNumber($breadth) . ' ft (' . lcFmtNumber($sqft) . ' sq.ft)';
}

// ✅ NEW — Hoarding Boundary Details: { zone, ward, area, location, street } → trimmed
// strings ('' when missing). 'has_any' tells the template whether to show the block.
function lcHoardingBoundary($hb): array {
    $hb  = is_array($hb) ? $hb : [];
    $out = [];
    foreach (['zone', 'ward', 'area', 'location', 'street'] as $k) {
        $out[$k] = trim((string)($hb[$k] ?? ''));
    }
    $out['has_any'] = implode('', $out) !== '';
    return $out;
}

// Only uploaded documents with an http(s) URL; label falls back to "Document N".
function lcDocuments($docs): array {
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
// invalid stage / requestType or a missing application / amount object.
// Returns ['payload', 'attachment_urls']: stage application → the uploaded documents as
// mail attachments (['url', 'name'] — name "<Label>.pdf"); stage amount → none.
// ─────────────────────────────────────────
function lcBuildPayload(array $data): array {
    global $LC_STAGES, $LC_REQUEST_TYPE;

    $stage = strtolower(trim((string)($data['stage'] ?? '')));
    if (!in_array($stage, $LC_STAGES, true)) {
        throw new InvalidArgumentException("data.stage must be 'application' or 'amount'");
    }

    $app    = is_array($data['application'] ?? null) ? $data['application'] : null;
    $amount = is_array($data['amount'] ?? null) ? $data['amount'] : null;

    if ($stage === 'application') {
        if (!$app) throw new InvalidArgumentException("'data.application' object is required for stage 'application'");
        $requestType = 'FIRST';
    } else {
        if (!$amount) throw new InvalidArgumentException("'data.amount' object is required for stage 'amount'");
        $requestType = strtoupper(trim((string)($data['requestType'] ?? '')));
        if (!isset($LC_REQUEST_TYPE[$requestType])) {
            throw new InvalidArgumentException("data.requestType must be 'First' or 'Renewal'");
        }
    }
    $isRenewal = $requestType === 'RENEWAL';

    // ── Media ──
    $media   = is_array($data['media'] ?? null) ? $data['media'] : [];
    $address = trim((string)($media['fullAddress'] ?? ''));
    if ($address === '') {
        $address = implode(', ', array_filter([
            trim((string)($media['location'] ?? '')),
            trim((string)($media['city'] ?? '')),
            trim((string)($media['state'] ?? '')),
        ]));
    }

    // ✅ NEW — Chennai vs other cities (amount rows / payment block differ)
    $isChennai = stripos((string)($media['city'] ?? ''), 'chennai') !== false;

    // ── Application ──
    $application = null;
    if ($app) {
        $width  = (float)($app['width'] ?? 0);
        $owners = $app['propertyOwners'] ?? [];
        if (is_string($owners)) $owners = explode(',', $owners);
        $owners = is_array($owners)
            ? array_values(array_filter(array_map(function ($o) { return trim((string)$o); }, $owners), function ($o) { return $o !== ''; }))
            : [];
        $appAmt = $app['applicationAmount'] ?? null;

        $application = [
            'number'        => trim((string)($app['applicationNumber'] ?? '')),
            'type'          => trim((string)($app['applicationTypeName'] ?? '')),
            'amount'        => lcFmtAmount(($appAmt === null || $appAmt === '') ? 0 : $appAmt),
            'property_id'   => trim((string)($app['propertyId'] ?? '')),
            'lighting_type' => trim((string)($app['lightingType'] ?? '')),
            'size'          => lcSizeText($app['length'] ?? 0, $app['breadth'] ?? 0, $app['totalSqFt'] ?? null),
            'width'         => $width > 0 ? lcFmtNumber($width) . ' ft' : '',
            'owners'        => implode(', ', $owners),
            'no_of_years'   => lcFmtNumber($app['noOfYears'] ?? null),
            'documents'     => lcDocuments($app['documents'] ?? []),
            'boundary'      => lcHoardingBoundary($app['hoardingBoundary'] ?? null), // ✅ NEW
            // ✅ NEW — Chennai application fee payment option (DD → beneficiary name)
            'payment_type'  => $isChennai ? trim((string)($app['paymentType'] ?? '')) : '',
            'dd_beneficiary'=> $isChennai && strtoupper(trim((string)($app['paymentType'] ?? ''))) === 'DD'
                ? trim((string)($app['ddBeneficiaryName'] ?? '')) : '',
        ];
    }

    // ── Amount (stage "amount" only) ──
    $amountOut = null;
    if ($stage === 'amount') {
        $years = [];
        $yearSum = 0.0;
        foreach ((is_array($amount['years'] ?? null) ? $amount['years'] : []) as $y) {
            if (!is_array($y)) continue;
            $label = trim((string)($y['year'] ?? ''));
            $amt   = (float)($y['amount'] ?? 0);
            $yearSum += $amt;
            $years[] = ['label' => $label !== '' ? $label : 'Year ' . (count($years) + 1), 'amount' => lcFmtAmount($amt)];
        }
        $license     = isset($amount['licenseAmount']) && $amount['licenseAmount'] !== '' ? (float)$amount['licenseAmount'] : $yearSum;
        $other       = (float)($amount['otherAmount'] ?? 0);
        $flagEnabled = (int)($amount['flagAmountEnabled'] ?? 0) === 1;
        $flag        = $flagEnabled ? (float)($amount['flagAmount'] ?? 0) : 0.0;
        $total       = isset($amount['totalAmount']) && $amount['totalAmount'] !== '' ? (float)$amount['totalAmount'] : $license + $other + $flag;

        // ✅ NEW — GST / LWF / application fee + payment option (DD → beneficiary names)
        $gstEnabled  = (int)($amount['gstEnabled'] ?? 0) === 1;
        $gst         = (float)($amount['gstAmount'] ?? 0);
        $lwf         = (float)($amount['lwfAmount'] ?? 0);
        $appFee      = (float)($amount['applicationFeeAmount'] ?? 0);
        $payType     = trim((string)($amount['paymentType'] ?? ''));
        $ddRaw       = is_array($amount['ddBeneficiaries'] ?? null) ? $amount['ddBeneficiaries'] : [];
        $dd          = [];
        if (strtoupper($payType) === 'DD') {
            foreach ([
                'licenseLwf'     => $isChennai ? 'License Fee' : 'License Fee + LWF',
                'gst'            => 'GST',
                'applicationFee' => 'Application Fee',
            ] as $k => $lbl) {
                if ($isChennai && $k === 'applicationFee') continue;
                $name = trim((string)($ddRaw[$k] ?? ''));
                if ($name !== '') $dd[] = ['label' => $lbl, 'name' => $name];
            }
        }

        $amountOut = [
            'years'          => $years,
            'license_amount' => lcFmtAmount($license),
            'other_amount'   => lcFmtAmount($other),
            'flag_enabled'   => $flagEnabled,
            'flag_amount'    => lcFmtAmount($flag),
            'is_chennai'     => $isChennai,
            'show_gst'       => $gstEnabled || $gst > 0,
            'gst_amount'     => lcFmtAmount($gst),
            'show_lwf'       => !$isChennai || $lwf > 0,
            'lwf_amount'     => lcFmtAmount($lwf),
            'show_app_fee'   => !$isChennai,
            'app_fee_amount' => lcFmtAmount($appFee),
            'payment_type'   => $payType,
            'dd_beneficiaries' => $dd,
            // ✅ NEW — flag amount payment option + DD beneficiary
            'flag_payment_type'   => $flagEnabled ? trim((string)($amount['flagPaymentType'] ?? '')) : '',
            'flag_dd_beneficiary' => $flagEnabled ? trim((string)($amount['flagDdBeneficiary'] ?? '')) : '',
            'total_amount'   => lcFmtAmount($total),
        ];
    }

    // ── Current license (renewal only) ──
    $cur = is_array($data['currentLicense'] ?? null) ? $data['currentLicense'] : null;

    // Media size / lighting come from the application when present.
    $payload = [
        'stage'              => $stage,
        'is_renewal'         => $isRenewal,
        'request_type'       => $LC_REQUEST_TYPE[$requestType],
        'mail_title'         => lcStageTitle($stage, $isRenewal),
        'application_number' => $application ? $application['number'] : '',
        'media_code'         => trim((string)($media['mediaCode'] ?? '')),
        'media_name'         => trim((string)($media['mediaName'] ?? '')),
        'media_type'         => trim((string)($media['mediaType'] ?? '')),
        'media_address'      => $address,
        'media_size'         => $application ? $application['size'] : '',
        'media_width'        => $application ? $application['width'] : '',
        'lighting_type'      => $application ? $application['lighting_type'] : '',
        'application'        => $application,
        'amount'             => $amountOut,
        'current_license'    => ($isRenewal && $cur) ? [
            'license_number' => lcText($cur['licenseNumber'] ?? ''),
            'valid_till'     => lcText($cur['licenseValidTill'] ?? ''),
            'status'         => lcText($cur['licenseStatusName'] ?? ''),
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

    // application documents → attachments (application stage only; not shown as links)
    $attachments = [];
    if ($stage === 'application' && is_array($payload['application'] ?? null)) {
        foreach (($payload['application']['documents'] ?? []) as $doc) {
            $name = trim(preg_replace('/[^A-Za-z0-9 ._-]+/', '', (string)$doc['label']));
            $attachments[] = ['url' => $doc['url'], 'name' => ($name !== '' ? $name : 'document') . '.pdf'];
        }
    }
    $payload['attachment_count'] = count($attachments);

    return [
        'payload'         => $payload,
        'attachment_urls' => $attachments,
    ];
}

// ─────────────────────────────────────────
// ✅ NEW — Other Amount CMD approval (data.stage = "otheramount", own template
// templates/licenseOtherAmountTemplate.php). Sent when the CMD approves an
// Other Amount request — the main request and every additional (extra) request
// approved later. The existing "application" / "amount" stages are unchanged.
// ─────────────────────────────────────────
function lcIsOtherAmountStage($stage): bool {
    return strtolower(trim((string)$stage)) === 'otheramount';
}

function lcOtherAmountTitle(bool $isAdditional): string {
    return $isAdditional ? 'License Additional Other Amount Approved' : 'License Other Amount Approved';
}

// "CMD License Other Amount Approved - <Media Code>"
// "CMD License Additional Other Amount Approved - <Media Code>"
function lcBuildOtherAmountSubject(bool $isAdditional, string $mediaCode): string {
    $mediaCode = trim($mediaCode);
    return 'CMD ' . lcOtherAmountTitle($isAdditional) . ($mediaCode !== '' ? ' - ' . $mediaCode : '');
}

/**
 * data (from Node) → Other Amount template payload. Throws InvalidArgumentException
 * when data.otherAmount or its persons are missing. No attachments.
 */
function lcBuildOtherAmountPayload(array $data): array {
    $oa = is_array($data['otherAmount'] ?? null) ? $data['otherAmount'] : null;
    if (!$oa) throw new InvalidArgumentException("'data.otherAmount' object is required for stage 'otheramount'");
    $rawPersons = is_array($oa['persons'] ?? null) ? $oa['persons'] : [];

    $persons = [];
    $named   = 0;
    $sum = 0.0;
    foreach ($rawPersons as $p) {
        if (!is_array($p)) continue;
        $name = trim((string)($p['name'] ?? ''));
        if ($name === '') continue;
        $named++;
        $amt  = (float)($p['amount'] ?? 0);
        if ($amt <= 0) continue; // ✅ CHANGED — a person with amount 0 is not shown in the mail
        $sum += $amt;
        $persons[] = ['name' => $name, 'amount' => lcFmtAmount($amt)];
    }
    if (!$named) throw new InvalidArgumentException("'data.otherAmount.persons' must have at least one person");

    $isAdditional = !empty($oa['isAdditional']);
    $total        = (isset($oa['totalAmount']) && $oa['totalAmount'] !== '') ? (float)$oa['totalAmount'] : $sum;
    $previous     = (float)($oa['previousApprovedTotal'] ?? 0);

    // ── Media ──
    $media   = is_array($data['media'] ?? null) ? $data['media'] : [];
    $address = trim((string)($media['fullAddress'] ?? ''));
    if ($address === '') {
        $address = implode(', ', array_filter([
            trim((string)($media['location'] ?? '')),
            trim((string)($media['city'] ?? '')),
            trim((string)($media['state'] ?? '')),
        ]));
    }

    // ── Application (context only) ──
    $app = is_array($data['application'] ?? null) ? $data['application'] : null;
    $application = $app ? [
        'number'        => trim((string)($app['applicationNumber'] ?? '')),
        'type'          => trim((string)($app['applicationTypeName'] ?? '')),
        'lighting_type' => trim((string)($app['lightingType'] ?? '')),
        'size'          => lcSizeText($app['length'] ?? 0, $app['breadth'] ?? 0, $app['totalSqFt'] ?? null),
        'width'         => (float)($app['width'] ?? 0) > 0 ? lcFmtNumber($app['width']) . ' ft' : '',
        'boundary'      => lcHoardingBoundary($app['hoardingBoundary'] ?? null),
    ] : null;

    $payload = [
        'stage'              => 'otheramount',
        'is_additional'      => $isAdditional,
        'sequence'           => max(0, (int)($oa['sequence'] ?? 0)),
        'mail_title'         => lcOtherAmountTitle($isAdditional),
        'application_number' => $application ? $application['number'] : '',
        'application_type'   => $application ? $application['type'] : '',
        'media_code'         => trim((string)($media['mediaCode'] ?? '')),
        'media_name'         => trim((string)($media['mediaName'] ?? '')),
        'media_type'         => trim((string)($media['mediaType'] ?? '')),
        'media_address'      => $address,
        'media_size'         => $application ? $application['size'] : '',
        'media_width'        => $application ? $application['width'] : '',
        'lighting_type'      => $application ? $application['lighting_type'] : '',
        'boundary'           => $application ? $application['boundary'] : lcHoardingBoundary(null),
        'persons'            => $persons,
        'total_amount'       => lcFmtAmount($total),
        'previous_total'     => $isAdditional ? lcFmtAmount($previous) : '',
        'overall_total'      => $isAdditional ? lcFmtAmount($previous + $total) : '',
        'requested_by'       => trim((string)($data['requestedBy'] ?? '')),
        'requested_at'       => trim((string)($data['requestedAt'] ?? '')),
        'approved_by'        => trim((string)($data['approvedBy'] ?? '')),
        'approved_at'        => trim((string)($data['approvedAt'] ?? '')),
        'remark'             => trim((string)($data['remark'] ?? '')),
        'cmd_remark'         => trim((string)($data['cmdRemark'] ?? '')),
        'resubmit_count'     => max(0, (int)($data['resubmitCount'] ?? 0)),
        'last_reject_reason' => trim((string)($data['lastRejectReason'] ?? '')),
        'attachment_count'   => 0,
    ];

    return ['payload' => $payload, 'attachment_urls' => []];
}
