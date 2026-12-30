<?php
/**
 * EB CMD Approval - Email Template, stage "application" only (advance / balance: ebCmdTemplate.php).
 *
 * Same markup as the License Application mail (licenseCmdTemplate.php). Gmail showed "This message might be
 * dangerous" for the EB application mail in the ebCmdTemplate.php layout, even with sample data and no
 * attachment; the same details in the license mail came without the warning. Keep this layout.
 */

$payload = $payload ?? [];

$mail_title         = $payload['mail_title']         ?? 'EB Application Approved';
$application_number = $payload['reference_no']       ?? '';
$application        = $payload['application']        ?? [];
$faces              = $payload['faces']              ?? [];
$remark             = $payload['remark']             ?? '';
$cmd_remark         = $payload['cmd_remark']         ?? '';
$resubmit_count     = (int)($payload['resubmit_count'] ?? 0);
$last_reject_reason = $payload['last_reject_reason'] ?? '';
$attachment_count   = (int)($payload['attachment_count'] ?? 0);

// one value for all the faces of the line (the same value once)
$face_values = function ($key) use ($faces) { return implode(', ', array_unique(array_column($faces, $key))); };
$media_name  = $faces ? $face_values('name') : ($payload['media_name'] ?? '');
$load_phase  = implode(' / ', array_filter([$application['load'] ?? '', $application['phase'] ?? ''], function ($v) { return !in_array($v, ['', ebText('')], true); }));

$SECTION_CARD = 'width:100%; margin:0 0 18px 0; border:1px solid #eadfe0; border-radius:12px; overflow:hidden; background:#ffffff;';
$SECTION_HEAD = 'padding:13px 16px; border-bottom:1px solid #eadfe0; background:#ffffff; color:#df1128; font-size:14px; line-height:1.2; font-weight:800; letter-spacing:0.35px; text-transform:uppercase;';
$BADGE        = 'display:inline-block; width:30px; height:30px; line-height:30px; margin-right:10px; border-radius:8px; background:#e2182d; color:#ffffff; text-align:center; font-size:11px; font-weight:800; vertical-align:middle;';
$INFO_LABEL   = 'margin:0 0 5px 0; color:#797980; font-size:10px; line-height:1.2; font-weight:700; letter-spacing:0.45px; text-transform:uppercase;';
$INFO_VALUE   = 'margin:0; color:#17171a; font-size:14px; line-height:1.45; font-weight:700; word-break:break-word;';
$TOTAL_LABEL  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:left; font-size:14px; font-weight:800;';
$TOTAL_VALUE  = 'padding:13px 14px; border-bottom:0; background:#e2182d; color:#ffffff; text-align:right; font-size:14px; font-weight:800; white-space:nowrap;';
$NOTE         = 'margin:0 0 4px 0; color:#55555b; font-size:11px; line-height:1.6;';
$CELL_L       = 'width:50%; padding:15px 16px; border-right:1px solid #eadfe0; border-bottom:1px solid #eadfe0; vertical-align:middle;';
$CELL_R       = 'width:50%; padding:15px 16px; border-bottom:1px solid #eadfe0; vertical-align:middle;';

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
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($media_name)) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Media Code</div>
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(ebText($payload['media_codes'] ?? '')) ?></span></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Media Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($face_values('type'))) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Location</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($face_values('location'))) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Media Address</div>
            <div style="<?= $INFO_VALUE ?>"><?= nl2br(htmlspecialchars(ebText($payload['address'] ?? ''))) ?></div>
          </td>
          <td style="<?= $CELL_R ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">City</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($payload['city'] ?? '')) ?></div>
          </td>
        </tr>
      </table>
    </div>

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
            <div style="<?= $INFO_VALUE ?>"><span class="no-auto-link"><?= htmlspecialchars(ebText($application['reference_no'] ?? '')) ?></span></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Application Type</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($application['supply_type'] ?? '')) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?>">
            <div style="<?= $INFO_LABEL ?>">Applicant</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($application['applicant_name'] ?? '')) ?></div>
          </td>
          <td style="<?= $CELL_R ?>">
            <div style="<?= $INFO_LABEL ?>">Date of Application</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($application['date'] ?? '')) ?></div>
          </td>
        </tr>
        <tr>
          <td style="<?= $CELL_L ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Address</div>
            <div style="<?= $INFO_VALUE ?>"><?= nl2br(htmlspecialchars(ebText($application['address'] ?? ''))) ?></div>
          </td>
          <td style="<?= $CELL_R ?> border-bottom:0;">
            <div style="<?= $INFO_LABEL ?>">Load / Phase</div>
            <div style="<?= $INFO_VALUE ?>"><?= htmlspecialchars(ebText($load_phase)) ?></div>
          </td>
        </tr>
      </table>

      <table role="presentation" style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="<?= $TOTAL_LABEL ?>">Application Fee</td>
          <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($application['fee'] ?? '0') ?></td>
        </tr>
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
