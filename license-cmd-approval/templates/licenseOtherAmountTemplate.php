<?php
/**
 * ✅ NEW — License Other Amount CMD Approval - Email Template
 * Stage "otheramount": License Other Amount Approved (main request) or
 * License Additional Other Amount Approved (extra request approved later).
 *
 * Same design as templates/licenseCmdTemplate.php (same header image, cards, footer).
 * Design order:
 *  1. Media information (Application No on the right)
 *  2. Request details (application, request type, requested / approved by)
 *  3. Hoarding Boundary Details — when entered on the application
 *  4. Other amount (person-wise table, Total; additional → Previously Approved / Overall Total)
 *  5. Notes
 */

$payload = $payload ?? [];

$mail_title         = $payload['mail_title']         ?? 'License Other Amount Approved';
$is_additional      = !empty($payload['is_additional']);
$sequence           = (int)($payload['sequence']     ?? 0);
$application_number = $payload['application_number'] ?? '';
$application_type   = $payload['application_type']   ?? '';
$media_code         = $payload['media_code']         ?? '';
$media_name         = $payload['media_name']         ?? '';
$media_type         = $payload['media_type']         ?? '';
$media_address      = $payload['media_address']      ?? '';
$media_size         = $payload['media_size']         ?? '';
$media_width        = $payload['media_width']        ?? '';
$lighting_type      = $payload['lighting_type']      ?? '';
$boundary           = $payload['boundary']           ?? null;
$persons            = $payload['persons']            ?? [];
$total_amount       = $payload['total_amount']       ?? '0';
$previous_total     = $payload['previous_total']     ?? '';
$overall_total      = $payload['overall_total']      ?? '';
$requested_by       = $payload['requested_by']       ?? '';
$requested_at       = $payload['requested_at']       ?? '';
$approved_by        = $payload['approved_by']        ?? '';
$approved_at        = $payload['approved_at']        ?? '';
$remark             = $payload['remark']             ?? '';
$cmd_remark         = $payload['cmd_remark']         ?? '';
$resubmit_count     = (int)($payload['resubmit_count'] ?? 0);
$last_reject_reason = $payload['last_reject_reason'] ?? '';

$request_label = $is_additional
    ? 'Additional Request' . ($sequence > 0 ? ' #' . $sequence : '')
    : 'Other Amount Request';

$SECTION_CARD = 'width:100%; margin:0 0 18px 0; border:1px solid #eadfe0; border-radius:12px; overflow:hidden; background:#ffffff;';
$SECTION_HEAD = 'padding:13px 16px; border-bottom:1px solid #eadfe0; background:#ffffff; color:#df1128; font-size:14px; line-height:1.2; font-weight:800; letter-spacing:0.35px; text-transform:uppercase;';
$BADGE        = 'display:inline-block; width:30px; height:30px; line-height:30px; margin-right:10px; border-radius:8px; background:#e2182d; color:#ffffff; text-align:center; font-size:11px; font-weight:800; vertical-align:middle;';
$INFO_LABEL   = 'margin:0 0 5px 0; color:#797980; font-size:10px; line-height:1.2; font-weight:700; letter-spacing:0.45px; text-transform:uppercase;';
$INFO_VALUE   = 'margin:0; color:#17171a; font-size:14px; line-height:1.45; font-weight:700; word-break:break-word;';
$INFO_SUB     = 'color:#797980; font-size:12px; font-weight:600;';
$RENT_LABEL   = 'width:60%; padding:11px 14px; border-bottom:1px solid #eee5e6; color:#505057; text-align:left; font-size:12px; font-weight:600;';
$RENT_VALUE   = 'padding:11px 14px; border-bottom:1px solid #eee5e6; color:#17171a; text-align:right; font-size:12px; font-weight:700; white-space:nowrap;';
$TOTAL_LABEL  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:left; font-size:14px; font-weight:800;';
$TOTAL_VALUE  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:right; font-size:14px; font-weight:800; white-space:nowrap;';
$TABLE_HEAD   = 'border:1px solid #eadfe0; background:#f8eef0; color:#2d2d31; font-size:11px; font-weight:700; padding:10px 10px; text-align:center; vertical-align:middle; white-space:nowrap;';
$TABLE_CELL   = 'border:1px solid #eadfe0; background:#ffffff; color:#2d2d31; font-size:11px; font-weight:500; padding:10px 10px; text-align:center; vertical-align:middle;';
$NOTE         = 'margin:0 0 4px 0; color:#55555b; font-size:11px; line-height:1.6;';
$CELL_L       = 'width:50%; padding:15px 16px; border-right:1px solid #eadfe0; border-bottom:1px solid #eadfe0; vertical-align:middle;';
$CELL_R       = 'width:50%; padding:15px 16px; border-bottom:1px solid #eadfe0; vertical-align:middle;';

// "Name (at)" for Requested By / Approved By
$who_when = function ($who, $at) use ($INFO_SUB) {
    $html = htmlspecialchars(lcText($who));
    if (trim((string)$at) !== '') {
        $html .= ' <span style="' . $INFO_SUB . '">(' . htmlspecialchars($at) . ')</span>';
    }
    return $html;
};

$notes = [];
if ($remark !== '') {
    $notes[] = '<strong>Request Remark:</strong> ' . htmlspecialchars($remark);
}
if ($cmd_remark !== '') {
    $notes[] = '<strong>CMD Remark:</strong> ' . htmlspecialchars($cmd_remark);
}
if ($resubmit_count > 0) {
    $notes[] = 'Resubmitted ' . $resubmit_count . ' time(s)'
        . ($last_reject_reason !== '' ? ' &mdash; last reject reason: ' . htmlspecialchars($last_reject_reason) : '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($mail_title) ?></title>
<style>
  /* Override auto-generated blue hyperlinks from email clients (Gmail, Apple Mail, Outlook) */
  a,
  .responsive-table td a,
  .responsive-table a,
  a[x-apple-data-detectors],
  .no-auto-link,
  .no-auto-link a {
    color: inherit !important;
    text-decoration: none !important;
    font-size: inherit !important;
    font-family: inherit !important;
    font-weight: inherit !important;
    line-height: inherit !important;
  }

  /* Document links must stay visible as links */
  a.doc-link {
    color: #df1128 !important;
    text-decoration: underline !important;
    font-weight: 700 !important;
  }

  * { box-sizing: border-box; }

  body {
    margin: 0;
    padding: 28px 12px;
    background: #eef0f2;
    font-family: "Segoe UI", Arial, Helvetica, sans-serif;
    color: #202024;
  }

  table { border-spacing: 0; }

  .mobile-label { display: none; }

  @media only screen and (max-width: 640px) {
    body { padding: 0; background: #ffffff; }

    .email-shell { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }

    .main-content { padding: 18px 12px 4px 12px !important; }

    .media-grid,
    .media-grid tbody,
    .media-grid tr,
    .media-grid td,
    .split-table,
    .split-table tbody,
    .split-table tr,
    .split-column,
    .owner-summary-table,
    .owner-summary-table tbody,
    .owner-summary-table tr,
    .owner-summary-column {
      display: block !important;
      width: 100% !important;
    }

    .media-grid td,
    .split-column:first-child,
    .owner-summary-column:first-child {
      border-right: 0 !important;
      border-bottom: 1px solid #eadfe0 !important;
    }

    .footer-table td {
      display: block !important;
      width: 100% !important;
      padding: 14px 16px !important;
      text-align: left !important;
    }

    .responsive-table thead { display: none !important; }

    .responsive-table,
    .responsive-table tbody,
    .responsive-table tr,
    .responsive-table td {
      display: block !important;
      width: 100% !important;
    }

    .responsive-table tr {
      margin: 0 0 10px 0 !important;
      border: 1px solid #eadfe0 !important;
      border-radius: 8px !important;
      overflow: hidden !important;
    }

    .responsive-table td {
      padding: 8px 10px !important;
      border: 0 !important;
      border-bottom: 1px solid #eadfe0 !important;
      text-align: left !important;
      white-space: normal !important;
    }

    .responsive-table td:last-child { border-bottom: 0 !important; }

    .mobile-label {
      display: inline-block !important;
      min-width: 110px;
      color: #b8192d;
      font-weight: 800;
    }
  }
</style>
</head>
<body>
<div class="email-shell" style="width:100%; max-width:920px; margin:0 auto; background:#ffffff; border:1px solid #e2e4e7; border-radius:14px; overflow:hidden; box-shadow:0 8px 30px rgba(28,28,32,0.10);">

  <!-- HEADER -->
  <div style="width:100%; line-height:0; font-size:0;">
    <img
      class="header-banner"
      src="https://adinndigital.com/api/outdoormedia/templates/image/header-banner2.png"
      alt="ADINN <?= htmlspecialchars($mail_title) ?>"
      style="width:100%; height:auto; display:block; border:0;"
    >
  </div>


  <div class="main-content" style="padding:24px 28px 8px 28px;">

    <!-- INTRODUCTION -->
    <h2 style="margin:0 0 6px 0; font-size:18px; line-height:1.3; color:#17171a; font-weight:700;">Hello Team,</h2>
    <p style="margin:0 0 20px 0; font-size:13px; line-height:1.65; color:#63636a;">
      <?= htmlspecialchars($mail_title) ?> by CMD.
      <br><strong style="color:#17171a;"><?= htmlspecialchars($request_label) ?></strong>
    </p>

    <!-- MEDIA INFORMATION -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">MI</span>
        Media Information
        <?php if ($application_number !== ''): ?>
        <span class="bill-no" style="float:right; margin-top:6px; color:#17171a; font-size:12px; font-weight:700; letter-spacing:0; text-transform:none;">Application No: <span class="no-auto-link" style="color:#df1128;"><?= htmlspecialchars($application_number) ?></span></span>
        <?php endif; ?>
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Media Name</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($media_name)) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Media Code</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(lcText($media_code)) ?></span></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Media Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($media_type)) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Size</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($media_size)) ?><?php if ($media_width !== ''): ?><br><span style="<?= $INFO_SUB ?>">Width: <?= htmlspecialchars($media_width) ?></span><?php endif; ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Media Address</div>
            <div style="<?= $INFO_VALUE ?>"><?= nl2br(htmlspecialchars(lcText($media_address))) ?></div>
          </td>
          <td style="<?= $CELL_R ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Lighting Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($lighting_type)) ?></div>
          </td>
        </tr>
      </table>
    </div>

    <!-- REQUEST DETAILS -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">RD</span>
        Request Details
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Application No</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(lcText($application_number)) ?></span></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Application Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application_type)) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Request</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars($request_label) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Persons</div>
            <div style="<?= $INFO_VALUE ?>"><?= count($persons) ?></div>
          </td>
        </tr>
        <?php $hb = $boundary; if (is_array($hb) && !empty($hb['has_any'])): ?>
        <!-- ✅ NEW — HOARDING BOUNDARY DETAILS -->
        <tr>
          <td colspan="2" style="padding:10px 16px; border-bottom:1px solid #eadfe0; background:#f8eef0; color:#b8192d; font-size:11px; line-height:1.2; font-weight:800; letter-spacing:0.45px; text-transform:uppercase;">Hoarding Boundary Details</td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Zone</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($hb['zone'])) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Ward</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($hb['ward'])) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Area</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($hb['area'])) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Location</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($hb['location'])) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Street</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($hb['street'])) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">&nbsp;</td>
        </tr>
        <?php endif; ?>
        <tr>
          <td style="<?= $CELL_L ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Requested By</div>
            <div style="<?= $INFO_VALUE ?>"><?= $who_when($requested_by, $requested_at) ?></div>
          </td>
          <td style="<?= $CELL_R ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Approved By</div>
            <div style="<?= $INFO_VALUE ?>"><?= $who_when($approved_by, $approved_at) ?></div>
          </td>
        </tr>
      </table>
    </div>

    <!-- OTHER AMOUNT -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">OA</span>
        <?= $is_additional ? 'Additional Other Amount' : 'Other Amount' ?>
      </div>

      <div style="width:100%; overflow-x:auto;">
        <table class="responsive-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="<?= $TABLE_HEAD ?>">S.No</th>
              <th style="<?= $TABLE_HEAD ?>">Person</th>
              <th style="<?= $TABLE_HEAD ?>">Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($persons as $i => $p): ?>
            <tr>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">S.No:</span><?= $i + 1 ?></td>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Person:</span><?= htmlspecialchars($p['name']) ?></td>
              <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($p['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <table role="presentation" style="width:100%; border-collapse:collapse;">
        <?php if ($is_additional): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Previously Approved Other Amount</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars(lcText($previous_total, '0')) ?></td>
        </tr>
        <tr>
          <td style="<?= $RENT_LABEL ?>">This Additional Amount</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($total_amount) ?></td>
        </tr>
        <tr>
          <td style="<?= $TOTAL_LABEL ?>">Overall Other Amount</td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars(lcText($overall_total, '0')) ?></td>
        </tr>
        <?php else: ?>
        <tr>
          <td style="<?= $TOTAL_LABEL ?>">Total Other Amount</td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($total_amount) ?></td>
        </tr>
        <?php endif; ?>
      </table>
    </div>

    <?php if ($notes): ?>
    <!-- NOTES -->
    <div class="notes-box" style="margin:0 0 18px 0; padding:13px 15px; border:1px solid #f0d6da; border-left:4px solid #e2182d; border-radius:8px; background:#fff8f8;">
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
