<?php
// ─────────────────────────────────────────
// Pure helpers for the Monthly Approved Bills Report mail
// (sent on the 5th of every month by the Node backend: the bills CMD-approved in the
// previous month — Bill / New Bill / Advance — with the Excel attached).
// No PHPMailer / HTTP / header() calls here on purpose — required by
// ledgerMonthlyReport.php for the live mail, and standalone by tests/preview.php.
//
// Function names are prefixed "lmr" so this file never clashes with the
// license / EB / new bill / advance bill helpers when deployed in the same folder.
// ─────────────────────────────────────────

const LMR_MAIL_TYPE = 'ledgermonthlyreport';
const LMR_MAX_ATTACHMENT_BYTES = 15 * 1024 * 1024; // 15 MB decoded

function lmrText($v, $empty = '–') {
    $v = trim((string)($v ?? ''));
    return $v === '' ? $empty : $v;
}

// Indian number format: 1234567 → 12,34,567 (paise kept when present)
function lmrFmtAmount($n) {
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

function lmrAddressList($v): array {
    if (is_string($v)) $v = explode(',', $v);
    if (!is_array($v)) return [];
    $out = [];
    foreach ($v as $e) {
        $e = trim((string)$e);
        if ($e !== '' && !in_array($e, $out, true)) $out[] = $e;
    }
    return $out;
}

function lmrBuildSubject(string $reportMonth): string {
    return 'Approved Bills Report' . ($reportMonth !== '' ? ' – ' . $reportMonth : '');
}

/** one summary block (a group or the total) → values for the template */
function lmrBlock($b): array {
    $b = is_array($b) ? $b : [];
    return [
        'label'  => trim((string)($b['label'] ?? '')),
        'bills'  => (int)($b['bills'] ?? 0),
        'sites'  => (int)($b['sites'] ?? 0),
        'amount' => lmrFmtAmount($b['amount'] ?? 0),
    ];
}

/**
 * Validate the attachment: { name, content (base64), mime }.
 * Returns [name, bytes, mime] or throws InvalidArgumentException.
 */
function lmrAttachment($att): array {
    if (!is_array($att) || empty($att['content'])) {
        throw new InvalidArgumentException("'attachment.content' (base64 Excel) is required");
    }
    $bytes = base64_decode((string)$att['content'], true);
    if ($bytes === false || $bytes === '') {
        throw new InvalidArgumentException("'attachment.content' is not valid base64");
    }
    if (strlen($bytes) > LMR_MAX_ATTACHMENT_BYTES) {
        throw new InvalidArgumentException('attachment is too large');
    }
    $name = trim((string)($att['name'] ?? ''));
    $name = $name !== '' ? preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name) : 'Ledger_Payments_Report.xlsx';
    $mime = trim((string)($att['mime'] ?? '')) ?: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    return [$name, $bytes, $mime];
}

/** request data → template payload */
function lmrBuildPayload(array $data): array {
    $reportMonth = trim((string)($data['reportMonth'] ?? ''));
    return [
        'mail_title'   => 'Approved Bills Report',
        'report_month' => $reportMonth,
        'period'       => trim((string)($data['periodText'] ?? '')),
        'groups'       => array_map('lmrBlock', is_array($data['groups'] ?? null) ? $data['groups'] : []),
        'total'        => lmrBlock($data['total'] ?? []),
        'generated_at' => trim((string)($data['generatedAt'] ?? '')),
        'file_name'    => trim((string)($data['fileName'] ?? '')),
    ];
}
