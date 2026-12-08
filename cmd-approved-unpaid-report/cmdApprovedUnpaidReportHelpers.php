<?php
// ─────────────────────────────────────────
// Pure helpers for the CMD Approved – UTR Pending Report mail
// (sent on the 5th of every month by the Node backend: bills the CMD has approved whose
// rent / GST payment (UTR) is not entered yet, with the Excel attached — Rent Pending / GST Pending sheets).
// No PHPMailer / HTTP / header() calls here on purpose — required by
// cmdApprovedUnpaidReport.php for the live mail, and standalone by tests/preview.php.
//
// Function names are prefixed "cau" so this file never clashes with the
// license / EB / new bill / advance bill / ledger report helpers when deployed in the same folder.
// ─────────────────────────────────────────

const CAU_MAIL_TYPE = 'cmdapprovedunpaidreport';
const CAU_MAX_ATTACHMENT_BYTES = 15 * 1024 * 1024; // 15 MB decoded

function cauText($v, $empty = '–') {
    $v = trim((string)($v ?? ''));
    return $v === '' ? $empty : $v;
}

// Indian number format: 1234567 → 12,34,567 (paise kept when present)
function cauFmtAmount($n) {
    if ($n === null || $n === '') return '0';
    $n = round((float)$n, 2);
    $isNegative = $n < 0;
    $whole = (string)floor(abs($n));
    $paise = (int)round((abs($n) - floor(abs($n))) * 100);
    $len = strlen($whole);
    if ($len <= 3) {
        $formatted = $whole;
    } else {
        $lastThree = substr($whole, -3);
        $remaining = substr($whole, 0, $len - 3);
        $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
        $formatted = $remaining . ',' . $lastThree;
    }
    if ($paise > 0) $formatted .= '.' . str_pad((string)$paise, 2, '0', STR_PAD_LEFT);
    return ($isNegative ? '-' : '') . $formatted;
}

function cauAddressList($v): array {
    if (is_string($v)) $v = explode(',', $v);
    if (!is_array($v)) return [];
    $out = [];
    foreach ($v as $e) {
        $e = trim((string)$e);
        if ($e !== '' && !in_array($e, $out, true)) $out[] = $e;
    }
    return $out;
}

function cauBuildSubject(string $asOn): string {
    return 'CMD Approved – UTR Pending Report' . ($asOn !== '' ? ' – ' . $asOn : '');
}

/** one totals block (rent / gst) → values for the template */
function cauTotals($b): array {
    $b = is_array($b) ? $b : [];
    return [
        'bills'     => (int)($b['bills'] ?? 0),
        'sites'     => (int)($b['sites'] ?? 0),
        'landlords' => (int)($b['landlords'] ?? 0),
        'amount'    => cauFmtAmount($b['amount'] ?? 0),
    ];
}

/** one month row → values for the template */
function cauMonth($m): array {
    $m = is_array($m) ? $m : [];
    $rent = (float)($m['rentAmount'] ?? 0);
    $gst  = (float)($m['gstAmount'] ?? 0);
    return [
        'label'       => trim((string)($m['label'] ?? '')),
        'rent_bills'  => (int)($m['rentBills'] ?? 0),
        'rent_amount' => cauFmtAmount($rent),
        'gst_bills'   => (int)($m['gstBills'] ?? 0),
        'gst_amount'  => cauFmtAmount($gst),
        'total'       => cauFmtAmount($rent + $gst),
    ];
}

/**
 * Validate the attachment: { name, content (base64), mime }.
 * Returns [name, bytes, mime] or throws InvalidArgumentException.
 */
function cauAttachment($att): array {
    if (!is_array($att) || empty($att['content'])) {
        throw new InvalidArgumentException("'attachment.content' (base64 Excel) is required");
    }
    $bytes = base64_decode((string)$att['content'], true);
    if ($bytes === false || $bytes === '') {
        throw new InvalidArgumentException("'attachment.content' is not valid base64");
    }
    if (strlen($bytes) > CAU_MAX_ATTACHMENT_BYTES) {
        throw new InvalidArgumentException('attachment is too large');
    }
    $name = trim((string)($att['name'] ?? ''));
    $name = $name !== '' ? preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name) : 'CMD_Approved_UTR_Pending.xlsx';
    $mime = trim((string)($att['mime'] ?? '')) ?: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    return [$name, $bytes, $mime];
}

/** request data → template payload */
function cauBuildPayload(array $data): array {
    $rent = is_array($data['rent'] ?? null) ? $data['rent'] : [];
    $gst  = is_array($data['gst'] ?? null) ? $data['gst'] : [];
    return [
        'mail_title' => 'CMD Approved – UTR Pending',
        'as_on'      => trim((string)($data['asOn'] ?? '')),
        'rent'       => cauTotals($rent),
        'gst'        => cauTotals($gst),
        'total'      => cauFmtAmount((float)($rent['amount'] ?? 0) + (float)($gst['amount'] ?? 0)),
        'landlords'  => (int)($data['landlords'] ?? 0),
        'sites'      => (int)($data['sites'] ?? 0),
        'months'     => array_map('cauMonth', is_array($data['months'] ?? null) ? $data['months'] : []),
        'file_name'  => trim((string)($data['fileName'] ?? '')),
    ];
}
