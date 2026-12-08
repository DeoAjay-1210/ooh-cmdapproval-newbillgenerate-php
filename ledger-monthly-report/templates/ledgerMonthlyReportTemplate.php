<?php
/**
 * Approved Bills Report - Email Template
 * Bills CMD-approved in the previous month (Bill / New Bill / Advance), grouped like the
 * Dashboard "Approved" card. Full list in the attached Excel ("Approved Bills" sheet).
 *
 * Email-safe: table layout, responsive stacking below 640px, inline styles, no emoji.
 */

$payload = $payload ?? [];

$mail_title   = $payload['mail_title']   ?? 'Approved Bills Report';
$report_month = $payload['report_month'] ?? '';
$period       = $payload['period']       ?? '';
$groups       = $payload['groups']       ?? [];
$total        = $payload['total']        ?? ['bills' => 0, 'sites' => 0, 'amount' => '0'];
$generated_at = $payload['generated_at'] ?? '';
$file_name    = $payload['file_name']    ?? '';

$SECTION_CARD = 'width:100%; margin:0 0 18px 0; border:1px solid #eadfe0; border-radius:12px; overflow:hidden; background:#ffffff;';
$SECTION_HEAD = 'padding:13px 16px; border-bottom:1px solid #eadfe0; background:#ffffff; color:#df1128; font-size:14px; line-height:1.2; font-weight:800; letter-spacing:0.35px; text-transform:uppercase;';
$BADGE        = 'display:inline-block; width:30px; height:30px; line-height:30px; margin-right:10px; border-radius:8px; background:#e2182d; color:#ffffff; text-align:center; font-size:11px; font-weight:800; vertical-align:middle;';
$TABLE_HEAD   = 'border:1px solid #eadfe0; background:#f8eef0; color:#2d2d31; font-size:11px; font-weight:700; padding:10px 12px; text-align:center; vertical-align:middle; white-space:nowrap;';
$TABLE_CELL   = 'border:1px solid #eadfe0; background:#ffffff; color:#2d2d31; font-size:12px; font-weight:600; padding:10px 12px; text-align:center; vertical-align:middle;';
$TOTAL_CELL   = 'border:1px solid #e2182d; background:#e2182d; color:#ffffff; font-size:12px; font-weight:800; padding:11px 12px; text-align:center; vertical-align:middle;';
$NOTE         = 'margin:0 0 4px 0; color:#55555b; font-size:11px; line-height:1.6;';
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
    .footer-table td { display: block !important; width: 100% !important; padding: 14px 16px !important; text-align: left !important; }
    .responsive-table thead { display: none !important; }
    .responsive-table, .responsive-table tbody, .responsive-table tr, .responsive-table td { display: block !important; width: 100% !important; }
    .responsive-table tr { margin: 0 0 10px 0 !important; border: 1px solid #eadfe0 !important; border-radius: 8px !important; overflow: hidden !important; }
    .responsive-table td { padding: 8px 10px !important; border: 0 !important; border-bottom: 1px solid #eadfe0 !important; text-align: left !important; }
    .responsive-table td:last-child { border-bottom: 0 !important; }
    .mobile-label { display: inline-block !important; min-width: 110px; font-weight: 800; }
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
    <p style="margin:0 0 20px 0; font-size:13px; line-height:1.65; color:#63636a;">
      Please find attached the list of bills approved by CMD in <strong><?= htmlspecialchars(lmrText($report_month)) ?></strong>
      (<span class="no-auto-link"><?= htmlspecialchars(lmrText($period)) ?></span>) — Bill, New Bill and Advance, site by site.
    </p>

    <!-- SUMMARY -->
    <div style="<?= $SECTION_CARD ?>">
      <div style="<?= $SECTION_HEAD ?>">
        <span style="<?= $BADGE ?>">PS</span>
        Approved Summary
      </div>
      <div style="width:100%; overflow-x:auto;">
        <table class="responsive-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="<?= $TABLE_HEAD ?> text-align:left;">Bill Type – Month</th>
              <th style="<?= $TABLE_HEAD ?>">Bills</th>
              <th style="<?= $TABLE_HEAD ?>">Sites</th>
              <th style="<?= $TABLE_HEAD ?>">Amount (&#8377;)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($groups as $b): ?>
            <tr>
              <td style="<?= $TABLE_CELL ?> text-align:left; font-weight:700;"><span class="mobile-label">Bill Type:</span><?= htmlspecialchars(lmrText($b['label'])) ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Bills:</span><?= htmlspecialchars((string)$b['bills']) ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Sites:</span><?= htmlspecialchars((string)$b['sites']) ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($b['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
              <td style="<?= $TOTAL_CELL ?> text-align:left;"><span class="mobile-label">Bill Type:</span>Total Approved</td>
              <td style="<?= $TOTAL_CELL ?>"><span class="mobile-label">Bills:</span><?= htmlspecialchars((string)$total['bills']) ?></td>
              <td style="<?= $TOTAL_CELL ?>"><span class="mobile-label">Sites:</span><?= htmlspecialchars((string)$total['sites']) ?></td>
              <td style="<?= $TOTAL_CELL ?>"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($total['amount']) ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- NOTES -->
    <div style="margin:0 0 18px 0; padding:13px 15px; border:1px solid #f0d6da; border-left:4px solid #e2182d; border-radius:8px; background:#fff8f8;">
      <div style="margin:0 0 6px 0; color:#202024; font-size:12px; line-height:1.3; font-weight:800;">Notes</div>
      <p style="<?= $NOTE ?>">Attachment: <strong><?= htmlspecialchars(lmrText($file_name, 'Approved Bills.xlsx')) ?></strong> — sheet "Approved Bills".</p>
      <p style="<?= $NOTE ?>">Same amount as the Dashboard "Approved" card: this month's bills and past months' bills approved in the month, plus New Bill / Advance bills approved in the month.</p>
      <?php if ($generated_at !== ''): ?>
      <p style="<?= $NOTE ?>">Generated on <?= htmlspecialchars($generated_at) ?> (IST).</p>
      <?php endif; ?>
    </div>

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
