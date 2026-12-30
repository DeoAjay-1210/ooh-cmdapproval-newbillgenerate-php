<?php
/**
 * License CMD Approval - Email Template
 * Stage "application" (License Application Approved) or
 * stage "amount" (License Amount Approved / License Renewal Amount Approved).
 *
 * Same design as the New Bill / Advance CMD approval mail
 * (templates/newBillCmdTemplate.php): same header image, cards, footer.
 * Design order:
 *  1. Media information (Application No on the right)
 *  2. Application details (+ Hoarding Boundary Details, document links) — when the application is present
 *  3. Current license — renewal only
 *  4. License amount (year-wise, License / Other / Flag, Total) — stage amount only
 *  5. Notes
 *
 * Email-safe implementation:
 *  - Table-based desktop layout
 *  - Responsive stacking below 640px
 *  - Important visual styles are duplicated inline
 *  - No emoji characters are used
 */

$payload = $payload ?? [];

$stage              = $payload['stage']              ?? 'application';
$is_renewal         = $payload['is_renewal']         ?? false;
$request_type       = $payload['request_type']       ?? '';
$mail_title         = $payload['mail_title']         ?? 'License Approved';
$application_number = $payload['application_number'] ?? '';
$media_code         = $payload['media_code']         ?? '';
$media_name         = $payload['media_name']         ?? '';
$media_type         = $payload['media_type']         ?? '';
$media_address      = $payload['media_address']      ?? '';
$media_size         = $payload['media_size']         ?? '';
$media_width        = $payload['media_width']        ?? '';
$lighting_type      = $payload['lighting_type']      ?? '';
$application        = $payload['application']        ?? null;
$amount             = $payload['amount']             ?? null;
$current_license    = $payload['current_license']    ?? null;
$requested_by       = $payload['requested_by']       ?? '';
$requested_at       = $payload['requested_at']       ?? '';
$approved_by        = $payload['approved_by']        ?? '';
$approved_at        = $payload['approved_at']        ?? '';
$remark             = $payload['remark']             ?? '';
$cmd_remark         = $payload['cmd_remark']         ?? '';
$resubmit_count     = (int)($payload['resubmit_count'] ?? 0);
$last_reject_reason = $payload['last_reject_reason'] ?? '';

$is_amount_stage = $stage === 'amount';
$documents       = []; // documents go as mail attachments (no links in the body)
$attachment_count = (int)($payload['attachment_count'] ?? 0);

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
$DOC_LINK     = 'color:#df1128 !important; text-decoration:underline !important; font-weight:700 !important;';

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
if ($attachment_count > 0) {
    $notes[] = $attachment_count . ' application document(s) attached.';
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
      <?php if ($request_type !== ''): ?>
        <br><strong style="color:#17171a;"><?= htmlspecialchars($request_type) ?></strong>
      <?php endif; ?>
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

    <?php if ($application): ?>
    <!-- APPLICATION DETAILS -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">AD</span>
        Application Details
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Application No</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(lcText($application['number'])) ?></span></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Application Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application['type'])) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Application Amount</div>
            <div style="<?= $INFO_VALUE ?>">&#8377; <?= htmlspecialchars(lcText($application['amount'], '0')) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Property ID</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(lcText($application['property_id'])) ?></span></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Lighting Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application['lighting_type'])) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Size</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application['size'])) ?><?php if ($application['width'] !== ''): ?><br><span style="<?= $INFO_SUB ?>">Width: <?= htmlspecialchars($application['width']) ?></span><?php endif; ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Property Owners</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application['owners'])) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">No of Years</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(lcText($application['no_of_years'])) ?></div>
          </td>
        </tr>
        <?php $hb = $application['boundary'] ?? null; if (is_array($hb) && !empty($hb['has_any'])): ?>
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
          <td style="<?= $CELL_L ?><?= $documents ? '' : ' border-bottom:0;' ?>">
            <div style="<?= $INFO_LABEL ?>">Requested By</div>
            <div style="<?= $INFO_VALUE ?>"><?= $who_when($requested_by, $requested_at) ?></div>
          </td>
          <td style="<?= $CELL_R ?><?= $documents ? '' : ' border-bottom:0;' ?>">
            <div style="<?= $INFO_LABEL ?>">Approved By</div>
            <div style="<?= $INFO_VALUE ?>"><?= $who_when($approved_by, $approved_at) ?></div>
          </td>
        </tr>
      </table>

      <?php if ($documents): ?>
      <div style="padding:15px 16px;<?= $is_amount_stage ? '' : ' border-bottom:1px solid #eadfe0;' ?>">
        <div style="<?= $INFO_LABEL ?>">Documents</div>
        <?php foreach ($documents as $doc): ?>
        <div style="margin:0 0 4px 0; font-size:13px; line-height:1.5;">
          <a class="doc-link" href="<?= htmlspecialchars($doc['url']) ?>" target="_blank" rel="noopener" style="<?= $DOC_LINK ?>"><?= htmlspecialchars($doc['label']) ?></a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!$is_amount_stage): ?>
      <table role="presentation" style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="<?= $TOTAL_LABEL ?>">Application Amount</td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars(lcText($application['amount'], '0')) ?></td>
        </tr>
        <?php // ✅ NEW — Chennai: payment option (DD → beneficiary name)
        if (($application['payment_type'] ?? '') !== ''): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Payment Option</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($application['payment_type']) ?></td>
        </tr>
        <?php if (($application['dd_beneficiary'] ?? '') !== ''): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">DD Beneficiary Name</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($application['dd_beneficiary']) ?></td>
        </tr>
        <?php endif; ?>
        <?php endif; ?>
      </table>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <!-- REQUEST DETAILS (no application on record, e.g. renewal of an old license) -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">RD</span>
        Request Details
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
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
    <?php endif; ?>

    <?php if ($is_renewal && $current_license): ?>
    <!-- CURRENT LICENSE (renewal) -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">CL</span>
        Current License
      </div>
      <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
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
      </table>
    </div>
    <?php endif; ?>

    <?php if ($is_amount_stage && $amount): ?>
    <!-- LICENSE AMOUNT -->
    <div class="section-card" style="<?= $SECTION_CARD ?>">
      <div class="section-heading" style="<?= $SECTION_HEAD ?>">
        <span class="heading-badge" style="<?= $BADGE ?>">LA</span>
        License Amount
      </div>

      <?php if (!empty($amount['years'])): ?>
      <div style="width:100%; overflow-x:auto;">
        <table class="responsive-table" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th style="<?= $TABLE_HEAD ?>">Year</th>
              <th style="<?= $TABLE_HEAD ?>">Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($amount['years'] as $y): ?>
            <tr>
              <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Year:</span><?= htmlspecialchars($y['label']) ?></td>
              <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($y['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <table role="presentation" style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="<?= $RENT_LABEL ?>">License Amount</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['license_amount']) ?></td>
        </tr>
        <?php // ✅ CHANGED — Other Amounts have their own CMD approval mail now: row only for an old inline amount (> 0)
        if (!in_array(trim((string)$amount['other_amount']), ['', '0'], true)): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Other Amount</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['other_amount']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($amount['flag_enabled']): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Flag Amount</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['flag_amount']) ?></td>
        </tr>
        <?php endif; ?>
        <?php // ✅ NEW — other cities: application fee + LWF; all: GST
        if (!empty($amount['show_app_fee'])): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Application Fee</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['app_fee_amount']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if (!empty($amount['show_gst'])): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">GST</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['gst_amount']) ?></td>
        </tr>
        <?php endif; ?>
        <?php if (!empty($amount['show_lwf'])): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">LWF</td>
          <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($amount['lwf_amount']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
          <td style="<?= $TOTAL_LABEL ?>">Total Amount</td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($amount['total_amount']) ?></td>
        </tr>
        <?php // ✅ NEW — payment option (DD → beneficiary names)
        if (($amount['payment_type'] ?? '') !== ''): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Payment Option</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($amount['payment_type']) ?></td>
        </tr>
        <?php foreach (($amount['dd_beneficiaries'] ?? []) as $b): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">DD Beneficiary (<?= htmlspecialchars($b['label']) ?>)</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($b['name']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php // ✅ NEW — flag amount payment option (DD → beneficiary name)
        if (($amount['flag_payment_type'] ?? '') !== ''): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">Flag Amount Payment Option</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($amount['flag_payment_type']) ?></td>
        </tr>
        <?php if (($amount['flag_dd_beneficiary'] ?? '') !== ''): ?>
        <tr>
          <td style="<?= $RENT_LABEL ?>">DD Beneficiary (Flag Amount)</td>
          <td style="<?= $RENT_VALUE ?>"><?= htmlspecialchars($amount['flag_dd_beneficiary']) ?></td>
        </tr>
        <?php endif; ?>
        <?php endif; ?>
      </table>
    </div>
    <?php endif; ?>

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
