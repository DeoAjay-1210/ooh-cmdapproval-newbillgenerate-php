<?php
/**
 * License CMD Approval - Email Template (license request NEW / RENEWAL)
 *
 * Same design as the New Bill / Advance CMD approval mail
 * (templates/newBillCmdTemplate.php): same header image, cards, footer.
 * Design order:
 *  1. Media information (Request No on the right)
 *  2. License details (renewal: current license)
 *  3. License amount (year-wise + totals, Other Charges, Grand Total)
 *  4. Notes
 *
 * No landlord section (license amount is paid to the authority).
 *
 * Email-safe implementation:
 *  - Table-based desktop layout
 *  - Responsive stacking below 640px
 *  - Important visual styles are duplicated inline
 *  - No emoji characters are used
 */

$payload = $payload ?? [];

$is_renewal         = $payload['is_renewal']         ?? false;
$request_type       = $payload['request_type']       ?? '';
$bill_no            = $payload['bill_no']            ?? ''; // ADINN OOH bill number
$label              = $payload['label']              ?? '';
$media_code         = $payload['media_code']         ?? '';
$media_name         = $payload['media_name']         ?? '';
$media_type         = $payload['media_type']         ?? '';
$media_address      = $payload['media_address']      ?? '';
$media_size         = $payload['media_size']         ?? '';
$lighting_type      = $payload['lighting_type']      ?? '';
$requested_by       = $payload['requested_by']       ?? '';
$requested_at       = $payload['requested_at']       ?? '';
$current_license    = $payload['current_license']    ?? null;
$years              = $payload['years']              ?? [];
$total_amount       = $payload['total_amount']       ?? '0';
$has_gst            = $payload['has_gst']            ?? false;
$gst_pct            = $payload['gst_pct']            ?? '';
$gst_amount         = $payload['gst_amount']         ?? '0';
$total_with_gst     = $payload['total_with_gst']     ?? '0';
$application_amount = $payload['application_amount'] ?? '0';
$other_charges      = $payload['other_charges']      ?? '0';
$grand_total        = $payload['grand_total']        ?? '0';
$request_remark     = $payload['request_remark']     ?? '';
$cmd_remark         = $payload['cmd_remark']         ?? '';
$quotation_attached = $payload['quotation_attached'] ?? false;

$mail_title = $is_renewal ? 'License Renewal Payment Approved' : 'License Payment Approved';

$SECTION_CARD = 'width:100%; margin:0 0 18px 0; border:1px solid #eadfe0; border-radius:12px; overflow:hidden; background:#ffffff;';
$SECTION_HEAD = 'padding:13px 16px; border-bottom:1px solid #eadfe0; background:#ffffff; color:#df1128; font-size:14px; line-height:1.2; font-weight:800; letter-spacing:0.35px; text-transform:uppercase;';
$BADGE        = 'display:inline-block; width:30px; height:30px; line-height:30px; margin-right:10px; border-radius:8px; background:#e2182d; color:#ffffff; text-align:center; font-size:11px; font-weight:800; vertical-align:middle;';
$INFO_LABEL   = 'margin:0 0 5px 0; color:#797980; font-size:10px; line-height:1.2; font-weight:700; letter-spacing:0.45px; text-transform:uppercase;';
$INFO_VALUE   = 'margin:0; color:#17171a; font-size:14px; line-height:1.45; font-weight:700; word-break:break-word;';
$RENT_LABEL   = 'width:60%; padding:11px 14px; border-bottom:1px solid #eee5e6; color:#505057; text-align:left; font-size:12px; font-weight:600;';
$RENT_VALUE   = 'padding:11px 14px; border-bottom:1px solid #eee5e6; color:#17171a; text-align:right; font-size:12px; font-weight:700; white-space:nowrap;';
$TOTAL_LABEL  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:left; font-size:14px; font-weight:800;';
$TOTAL_VALUE  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:right; font-size:14px; font-weight:800; white-space:nowrap;';
$TABLE_HEAD   = 'border:1px solid #eadfe0; background:#f8eef0; color:#2d2d31; font-size:11px; font-weight:700; padding:10px 10px; text-align:center; vertical-align:middle; white-space:nowrap;';
$TABLE_CELL   = 'border:1px solid #eadfe0; background:#ffffff; color:#2d2d31; font-size:11px; font-weight:500; padding:10px 10px; text-align:center; vertical-align:middle;';
$NOTE         = 'margin:0 0 4px 0; color:#55555b; font-size:11px; line-height:1.6;';
$CELL_L       = 'width:50%; padding:15px 16px; border-right:1px solid #eadfe0; border-bottom:1px solid #eadfe0; vertical-align:middle;';
$CELL_R       = 'width:50%; padding:15px 16px; border-bottom:1px solid #eadfe0; vertical-align:middle;';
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
      <?= htmlspecialchars($mail_title) ?> &ndash; Ready for Disbursement.
      <?php if ($label !== ''): ?>
        <br><strong style="color:#17171a;"><?= htmlspecialchars($label) ?></strong>
      <?php endif; ?>
    </p>

    <!-- MEDIA INFORMATION -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">MI</span>
        Media Information
        <?php if ($bill_no !== ''): ?>
        <span class="bill-no" style="float:right; margin-top:6px; color:#17171a; font-size:12px; font-weight:700; letter-spacing:0; text-transform:none;">Bill No: <span class="no-auto-link" style="color:#df1128;"><?= htmlspecialchars($bill_no) ?></span></span>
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
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($media_size)) ?></div>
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

    <!-- LICENSE DETAILS -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">LD</span>
        License Details
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
          <td style="<?= $CELL_L ?><?= $current_license ? '' : ' border-bottom:0;' ?>">
            <div style="<?= $INFO_LABEL ?>">Request Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($request_type)) ?></div>
          </td>
          <td style="<?= $CELL_R ?><?= $current_license ? '' : ' border-bottom:0;' ?>">
            <div style="<?= $INFO_LABEL ?>">Requested By</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($requested_by)) ?><?php if ($requested_at !== ''): ?> <span style="color:#797980; font-size:12px; font-weight:600;">(<?= htmlspecialchars($requested_at) ?>)</span><?php endif; ?></div>
          </td>
        </tr>
        <?php if ($current_license): ?>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Current License No</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars($current_license['license_number']) ?></span></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Current License Valid Till</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars($current_license['valid_till']) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Current License Status</div>
            <div style="<?= $INFO_VALUE ?> color:#b32032;"><?= htmlspecialchars($current_license['status']) ?></div>
          </td>
          <td style="<?= $CELL_R ?> border-bottom:0;">&nbsp;</td>
        </tr>
        <?php endif; ?>
      </table>
    </div>

    <!-- LICENSE AMOUNT -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">LA</span>
        License Amount
      </div>

      <div style="width:100%; overflow-x:auto;">
        <table class="responsive-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="<?= $TABLE_HEAD ?>">Year</th>
              <th style="<?= $TABLE_HEAD ?>">License Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($years as $y): ?>
            <tr>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Year:</span><?= htmlspecialchars($y['label']) ?></td>
              <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($y['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <table class="split-table" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
          <!-- LEFT: LICENSE TOTALS -->
          <td class="split-column" style="width:50%; padding:0; vertical-align:top; border:0; border-right:1px solid #eadfe0;">
            <table role="presentation" style="width:100%; border-collapse:collapse;">
              <tr>
                <td style="<?= $RENT_LABEL ?>">Total License Amount</td>
                <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($total_amount) ?></td>
              </tr>
              <?php if ($has_gst): ?>
              <tr>
                <td style="<?= $RENT_LABEL ?>">GST<?= $gst_pct !== '' ? ' (' . htmlspecialchars($gst_pct) . '%)' : '' ?></td>
                <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($gst_amount) ?></td>
              </tr>
              <?php endif; ?>
              <tr>
                <td style="<?= $RENT_LABEL ?> border-bottom:0; font-weight:800; color:#17171a;"><?= $has_gst ? 'Total with GST' : 'Total' ?></td>
                <td style="<?= $RENT_VALUE ?> border-bottom:0; font-weight:800;">&#8377; <?= htmlspecialchars($total_with_gst) ?></td>
              </tr>
            </table>
          </td>

          <!-- RIGHT: OTHER AMOUNTS + GRAND TOTAL -->
          <td class="split-column" style="width:50%; padding:0; vertical-align:top; border:0;">
            <table role="presentation" style="width:100%; border-collapse:collapse;">
              <tr>
                <td style="<?= $RENT_LABEL ?>">Application Amount</td>
                <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($application_amount) ?></td>
              </tr>
              <tr>
                <td style="<?= $RENT_LABEL ?>">Other Charges</td>
                <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($other_charges) ?></td>
              </tr>
              <tr>
                <td style="<?= $TOTAL_LABEL ?>">Grand Total Payable</td>
                <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($grand_total) ?></td>
              </tr>
            </table>
          </td>
        </tr>
      </table>
    </div>

    <!-- NOTES -->
    <div class="notes-box" style="margin:0 0 18px 0; padding:13px 15px; border:1px solid #f0d6da; border-left:4px solid #e2182d; border-radius:8px; background:#fff8f8;">
      <div style="margin:0 0 6px 0; color:#202024; font-size:12px; line-height:1.3; font-weight:800;">Notes</div>
      <?php if ($request_remark !== ''): ?>
      <p style="<?= $NOTE ?>"><strong>Request Remark:</strong> <?= htmlspecialchars($request_remark) ?></p>
      <?php endif; ?>
      <?php if ($cmd_remark !== ''): ?>
      <p style="<?= $NOTE ?>"><strong>CMD Remark:</strong> <?= htmlspecialchars($cmd_remark) ?></p>
      <?php endif; ?>
      <?php if ($has_gst): ?>
      <p style="<?= $NOTE ?>">GST is included in the Grand Total.</p>
      <?php endif; ?>
      <?php if ($is_renewal): ?>
      <p style="<?= $NOTE ?>">After payment, the new license replaces the current license (current license moves to history).</p>
      <?php endif; ?>
      <?php if ($quotation_attached): ?>
      <p style="<?= $NOTE ?>">Quotation PDF attached.</p>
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
