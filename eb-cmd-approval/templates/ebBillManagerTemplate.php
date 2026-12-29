<?php
/**
 * EB Bill Approved - Email Template
 * Approved by Rental Manager (below 5000) or CMD (5000 and above).
 * No header image and no CMD wording — the approver role name comes from the payload.
 * Sections: Site information · EB connection · Bill details (amount bar) · Notes.
 * The bill summary PDF goes as a mail attachment.
 *
 * Email-safe: table layout, responsive stacking below 640px, inline styles, no emoji.
 */

$payload = $payload ?? [];

$mail_title       = $payload['mail_title']      ?? 'EB Bill Approved';
$approved_by      = $payload['approved_by']     ?? '';
$media_name       = $payload['media_name']      ?? '';
$media_codes      = $payload['media_codes']     ?? '';
$city             = $payload['city']            ?? '';
$address          = $payload['address']         ?? '';
$faces            = $payload['faces']           ?? [];
$connection       = $payload['connection']      ?? [];
$bill             = $payload['bill']            ?? [];
$landowner        = $payload['landowner']       ?? null; // set = fixed amount paid to the landowner
$remark           = $payload['remark']          ?? '';
$approval_remark  = $payload['approval_remark'] ?? '';
$attachment_count = (int)($payload['attachment_count'] ?? 0);

$SECTION_CARD = 'width:100%; margin:0 0 18px 0; border:1px solid #eadfe0; border-radius:12px; overflow:hidden; background:#ffffff;';
$SECTION_HEAD = 'padding:13px 16px; border-bottom:1px solid #eadfe0; background:#ffffff; color:#df1128; font-size:14px; line-height:1.2; font-weight:800; letter-spacing:0.35px; text-transform:uppercase;';
$BADGE        = 'display:inline-block; width:30px; height:30px; line-height:30px; margin-right:10px; border-radius:8px; background:#e2182d; color:#ffffff; text-align:center; font-size:11px; font-weight:800; vertical-align:middle;';
$INFO_LABEL   = 'margin:0 0 5px 0; color:#797980; font-size:10px; line-height:1.2; font-weight:700; letter-spacing:0.45px; text-transform:uppercase;';
$INFO_VALUE   = 'margin:0; color:#17171a; font-size:14px; line-height:1.45; font-weight:700; word-break:break-word;';
$TOTAL_LABEL  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:left; font-size:14px; font-weight:800;';
$TOTAL_VALUE  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:right; font-size:14px; font-weight:800; white-space:nowrap;';
$TABLE_HEAD   = 'border:1px solid #eadfe0; background:#f8eef0; color:#2d2d31; font-size:11px; font-weight:700; padding:10px 10px; text-align:center; vertical-align:middle; white-space:nowrap;';
$TABLE_CELL   = 'border:1px solid #eadfe0; background:#ffffff; color:#2d2d31; font-size:11px; font-weight:500; padding:10px 10px; text-align:center; vertical-align:middle;';
$NOTE         = 'margin:0 0 4px 0; color:#55555b; font-size:11px; line-height:1.6;';
$CELL_L       = 'width:50%; padding:15px 16px; border-right:1px solid #eadfe0; border-bottom:1px solid #eadfe0; vertical-align:middle;';
$CELL_R       = 'width:50%; padding:15px 16px; border-bottom:1px solid #eadfe0; vertical-align:middle;';

$info_row = function ($l1, $v1, $l2, $v2, $last = false) use ($CELL_L, $CELL_R, $INFO_LABEL, $INFO_VALUE) {
    $b = $last ? ' border-bottom:0;' : '';
    return '<tr>'
        . '<td style="' . $CELL_L . $b . '"><div style="' . $INFO_LABEL . '">' . $l1 . '</div><div style="' . $INFO_VALUE . '">' . $v1 . '</div></td>'
        . '<td style="' . $CELL_R . $b . '"><div style="' . $INFO_LABEL . '">' . $l2 . '</div><div style="' . $INFO_VALUE . '">' . $v2 . '</div></td>'
        . '</tr>';
};
$h = function ($v) { return htmlspecialchars(ebText($v)); };

$period = trim(($bill['from'] ?? '') . ' to ' . ($bill['to'] ?? ''));
$intro  = ($landowner ? 'Landowner EB payment approved' : 'EB bill approved') . ($approved_by !== '' ? ' by ' . $approved_by : '') . '.';
// NEW - the subject has no dates now, so the bill period + amount are shown right at the top
$month_line  = $landowner ? 'Last Bill Month: ' . $landowner['last_month'] . ' | Current Bill Month: ' . $landowner['current_month'] : '';
$period_line = ($period !== 'to' ? ($landowner ? 'Payment Period: ' : 'Bill Period: ') . $period : '') . ' | Amount: ₹ ' . ($bill['amount'] ?? '0');

$notes = [];
if ($remark !== '')          $notes[] = '<strong>' . ($landowner ? 'Rental Executive' : 'Bill') . ' Remark:</strong> ' . htmlspecialchars($remark);
if ($approval_remark !== '') $notes[] = '<strong>Approval Remark:</strong> ' . htmlspecialchars($approval_remark);
if ($attachment_count > 0)   $notes[] = 'EB bill summary PDF attached.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($mail_title) ?></title>
<style>
  a, a[x-apple-data-detectors], .no-auto-link, .no-auto-link a {
    color: inherit !important; text-decoration: none !important; font-size: inherit !important;
    font-family: inherit !important; font-weight: inherit !important; line-height: inherit !important;
  }
  * { box-sizing: border-box; }
  body { margin: 0; padding: 28px 12px; background: #eef0f2; font-family: "Segoe UI", Arial, Helvetica, sans-serif; color: #202024; }
  table { border-spacing: 0; }
  .mobile-label { display: none; }
  @media only screen and (max-width: 640px) {
    body { padding: 0; background: #ffffff; }
    .email-shell { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
    .main-content { padding: 18px 12px 4px 12px !important; }
    .media-grid, .media-grid tbody, .media-grid tr, .media-grid td { display: block !important; width: 100% !important; }
    .media-grid td { border-right: 0 !important; border-bottom: 1px solid #eadfe0 !important; }
    .footer-table td { display: block !important; width: 100% !important; padding: 14px 16px !important; text-align: left !important; }
    .responsive-table thead { display: none !important; }
    .responsive-table, .responsive-table tbody, .responsive-table tr, .responsive-table td { display: block !important; width: 100% !important; }
    .responsive-table tr { margin: 0 0 10px 0 !important; border: 1px solid #eadfe0 !important; border-radius: 8px !important; overflow: hidden !important; }
    .responsive-table td { padding: 8px 10px !important; border: 0 !important; border-bottom: 1px solid #eadfe0 !important; text-align: left !important; white-space: normal !important; }
    .responsive-table td:last-child { border-bottom: 0 !important; }
    .mobile-label { display: inline-block !important; min-width: 110px; color: #b8192d; font-weight: 800; }
  }
</style>
</head>
<body>
<div class="email-shell" style="width:100%; max-width:920px; margin:0 auto; background:#ffffff; border:1px solid #e2e4e7; border-radius:14px; overflow:hidden; box-shadow:0 8px 30px rgba(28,28,32,0.10);">

  <!-- HEADER (text only, no image) -->
  <table role="presentation" style="width:100%; border-collapse:collapse; background:#e2182d;">
    <tr>
      <td style="padding:20px 28px; color:#ffffff; font-size:20px; line-height:1.2; font-weight:800; letter-spacing:1px;">ADINN</td>
      <td style="padding:20px 28px; color:#ffffff; font-size:15px; line-height:1.2; font-weight:700; text-align:right; text-transform:uppercase; letter-spacing:0.5px;"><?= htmlspecialchars($mail_title) ?></td>
    </tr>
  </table>

  <div class="main-content" style="padding:24px 28px 8px 28px;">

    <!-- INTRODUCTION -->
    <h2 style="margin:0 0 6px 0; font-size:18px; line-height:1.3; color:#17171a; font-weight:700;">Hello Team,</h2>
    <p style="margin:0 0 8px 0; font-size:13px; line-height:1.65; color:#63636a;"><?= htmlspecialchars($intro) ?></p>
    <?php if ($month_line !== ''): ?>
    <p style="margin:0 0 6px 0; font-size:14px; line-height:1.5; color:#17171a; font-weight:800;"><?= htmlspecialchars($month_line) ?></p>
    <?php endif; ?>
    <p style="margin:0 0 20px 0; font-size:14px; line-height:1.5; color:#17171a; font-weight:800;"><?= htmlspecialchars(ltrim($period_line, ' |')) ?></p>

    <!-- SITE INFORMATION -->
    <div style="<?= $SECTION_CARD ?>">
      <div style="<?= $SECTION_HEAD ?>">
        <span style="<?= $BADGE ?>">SI</span>
        Site Information
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <?= $info_row('Media Name', $h($media_name), 'Media Code', '<span class="no-auto-link">' . $h($media_codes) . '</span>') ?>
        <?= $info_row('Address', $h($address), 'City', $h($city), true) ?>
      </table>
      <?php if ($faces): ?>
      <div style="width:100%; overflow-x:auto; border-top:1px solid #eadfe0;">
        <table class="responsive-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="<?= $TABLE_HEAD ?>">Media Code</th>
              <th style="<?= $TABLE_HEAD ?>">Media Name</th>
              <th style="<?= $TABLE_HEAD ?>">Media Type</th>
              <th style="<?= $TABLE_HEAD ?>">Location</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($faces as $f): ?>
            <tr>
              <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Media Code:</span><span class="no-auto-link"><?= htmlspecialchars($f['code']) ?></span></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Media Name:</span><?= htmlspecialchars($f['name']) ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Media Type:</span><?= htmlspecialchars($f['type']) ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Location:</span><?= htmlspecialchars($f['location']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($landowner): ?>
    <!-- LANDOWNER -->
    <div style="<?= $SECTION_CARD ?>">
      <div style="<?= $SECTION_HEAD ?>">
        <span style="<?= $BADGE ?>">LO</span>
        Landowner
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <?= $info_row('Landowner Name', $h($landowner['name']), 'Phone', '<span class="no-auto-link">' . $h($landowner['phone']) . '</span>') ?>
        <?= $info_row('Bank Name', $h($landowner['bank_name']), 'Account Number', '<span class="no-auto-link">' . $h($landowner['account_no']) . '</span>') ?>
        <?= $info_row('IFSC', '<span class="no-auto-link">' . $h($landowner['ifsc']) . '</span>', 'Service Connection No', '<span class="no-auto-link">' . $h($connection['sc_no'] ?? '') . '</span>', true) ?>
      </table>
    </div>
    <?php else: ?>
    <!-- EB CONNECTION -->
    <div style="<?= $SECTION_CARD ?>">
      <div style="<?= $SECTION_HEAD ?>">
        <span style="<?= $BADGE ?>">EC</span>
        EB Connection
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <?= $info_row('Service Connection No', '<span class="no-auto-link">' . htmlspecialchars($connection['sc_no'] ?? '–') . '</span>', 'Meter No', '<span class="no-auto-link">' . htmlspecialchars($connection['meter_no'] ?? '–') . '</span>') ?>
        <?= $info_row('Account Holder Name', htmlspecialchars($connection['account_holder'] ?? '–'), 'Bank Name', htmlspecialchars($connection['bank_name'] ?? '–')) ?>
        <?= $info_row('Account Number', '<span class="no-auto-link">' . htmlspecialchars($connection['account_no'] ?? '–') . '</span>', 'IFSC', '<span class="no-auto-link">' . htmlspecialchars($connection['ifsc'] ?? '–') . '</span>', true) ?>
      </table>
    </div>

    <?php endif; ?>

    <!-- BILL DETAILS -->
    <div style="<?= $SECTION_CARD ?>">
      <div style="<?= $SECTION_HEAD ?>">
        <span style="<?= $BADGE ?>">BD</span>
        <?= $landowner ? 'Payment Details' : 'Bill Details' ?>

      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <?php if ($landowner): ?>
        <?= $info_row('Last Bill Month', $h($landowner['last_month']), 'Current Bill Month', $h($landowner['current_month'])) ?>
        <?= $info_row('Payment Period', $h($period), 'Approved On', $h($landowner['approved_on'])) ?>
        <?= $info_row('Rental Executive', $h($landowner['executive']), 'Approved By', $h(trim($approved_by . ($landowner['approver'] !== '–' ? ' (' . $landowner['approver'] . ')' : ''))), true) ?>
        <?php else: ?>
        <?= $info_row('Bill Period', $h($period), 'Bill Days', htmlspecialchars((string)($bill['days'] ?? 0))) ?>
        <?= $info_row('Units', htmlspecialchars((string)($bill['units'] ?? '0')), 'Approved By', $h($approved_by), true) ?>
        <?php endif; ?>
      </table>
      <table role="presentation" style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="<?= $TOTAL_LABEL ?>"><?= $landowner ? 'Payment Amount' : 'Bill Amount' ?></td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($bill['amount'] ?? '0') ?></td>
        </tr>
      </table>
    </div>

    <?php if ($notes): ?>
    <!-- NOTES -->
    <div style="margin:0 0 18px 0; padding:13px 15px; border:1px solid #f0d6da; border-left:4px solid #e2182d; border-radius:8px; background:#fff8f8;">
      <div style="margin:0 0 6px 0; color:#202024; font-size:12px; line-height:1.3; font-weight:800;">Notes</div>
      <?php foreach ($notes as $note): ?>
      <p style="<?= $NOTE ?>"><?= $note ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>

  <!-- FOOTER -->
  <table class="footer-table" role="presentation" style="width:100%; background:#f3f4f5; border-collapse:collapse;">
    <tr>
      <td style="padding:18px 28px; border:0; background:#f3f4f5; color:#56565c; font-size:10px; line-height:1.55; vertical-align:middle;">
        This is an automated email from ADINN Rental Management System.<br>
        Kindly review and verify the details.
      </td>
      <td style="padding:18px 28px; border:0; background:#f3f4f5; color:#2f2f34; font-size:10px; line-height:1.55; vertical-align:middle; text-align:right; white-space:nowrap; font-weight:700;">
        &copy; <?= date('Y') ?> Adinn Advertising Services Ltd. All Rights Reserved.
      </td>
    </tr>
  </table>

</div>
</body>
</html>
