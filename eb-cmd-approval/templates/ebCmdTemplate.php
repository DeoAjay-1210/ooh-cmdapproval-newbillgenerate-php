  <?php
  /**
   * EB CMD Approval - Email Template
   * Stage "application" (EB Application Approved), "advance" (EB Advance Approved)
   * or "balance" (EB Balance Approved — overall summary).
   *
   * Same design as the License CMD approval mail (templates/licenseCmdTemplate.php):
   * same header image, cards, footer.
   * Design order:
   *  1. Site information (faces of the EB line; Application Ref No on the right)
   *  2. Application details (Application Fee bar on stage application)
   *  3. Advance — stages advance / balance
   *  4. Balance (items, payee, total / advance paid / balance) — stage balance
   *  5. Overall summary — stage balance
   *  6. Notes
   *
   * Email-safe: table layout, responsive stacking below 640px, inline styles, no emoji.
   */

  $payload = $payload ?? [];

  $stage              = $payload['stage']              ?? 'application';
  $mail_title         = $payload['mail_title']         ?? 'EB Approved';
  $media_name         = $payload['media_name']         ?? '';
  $media_codes        = $payload['media_codes']        ?? '';
  $city               = $payload['city']               ?? '';
  $address            = $payload['address']            ?? '';
  $faces              = $payload['faces']              ?? [];
  $reference_no       = $payload['reference_no']       ?? '';
  $application        = $payload['application']        ?? [];
  $receipt            = $payload['receipt']            ?? null;
  $advance            = $payload['advance']            ?? null;
  $balance            = $payload['balance']            ?? null;
  $overall            = $payload['overall']            ?? null;
  $requested_by       = $payload['requested_by']       ?? '';
  $requested_at       = $payload['requested_at']       ?? '';
  $approved_by        = $payload['approved_by']        ?? '';
  $approved_at        = $payload['approved_at']        ?? '';
  $remark             = $payload['remark']             ?? '';
  $cmd_remark         = $payload['cmd_remark']         ?? '';
  $resubmit_count     = (int)($payload['resubmit_count'] ?? 0);
  $last_reject_reason = $payload['last_reject_reason'] ?? '';
  $attachment_count   = (int)($payload['attachment_count'] ?? 0);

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

  $who_when = function ($who, $at) use ($INFO_SUB) {
      $html = htmlspecialchars(ebText($who));
      if (trim((string)$at) !== '') {
          $html .= ' <span style="' . $INFO_SUB . '">(' . htmlspecialchars($at) . ')</span>';
      }
      return $html;
  };
  // one 2-column info row
  $info_row = function ($l1, $v1, $l2, $v2, $last = false) use ($CELL_L, $CELL_R, $INFO_LABEL, $INFO_VALUE) {
      $b = $last ? ' border-bottom:0;' : '';
      return '<tr>'
          . '<td style="' . $CELL_L . $b . '"><div style="' . $INFO_LABEL . '">' . $l1 . '</div><div style="' . $INFO_VALUE . '">' . $v1 . '</div></td>'
          . '<td style="' . $CELL_R . $b . '"><div style="' . $INFO_LABEL . '">' . $l2 . '</div><div style="' . $INFO_VALUE . '">' . $v2 . '</div></td>'
          . '</tr>';
  };
  $h = function ($v) { return htmlspecialchars(ebText($v)); };

  $notes = [];
  if ($remark !== '')     $notes[] = '<strong>Request Remark:</strong> ' . htmlspecialchars($remark);
  if ($cmd_remark !== '') $notes[] = '<strong>CMD Remark:</strong> ' . htmlspecialchars($cmd_remark);
  if ($attachment_count > 0) $notes[] = $attachment_count . ' application document(s) attached.';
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

    <!-- HEADER -->
    <div style="width:100%; line-height:0; font-size:0;">
      <img src="https://adinndigital.com/api/outdoormedia/templates/image/header-banner2.png" alt="ADINN <?= htmlspecialchars($mail_title) ?>" style="width:100%; height:auto; display:block; border:0;">
    </div>

    <div class="main-content" style="padding:24px 28px 8px 28px;">

      <!-- INTRODUCTION -->
      <h2 style="margin:0 0 6px 0; font-size:18px; line-height:1.3; color:#17171a; font-weight:700;">Hello Team,</h2>
      <p style="margin:0 0 20px 0; font-size:13px; line-height:1.65; color:#63636a;"><?= htmlspecialchars($mail_title) ?> by CMD.</p>

      <!-- SITE INFORMATION -->
      <div style="<?= $SECTION_CARD ?>">
        <div style="<?= $SECTION_HEAD ?>">
          <span style="<?= $BADGE ?>">SI</span>
          Site Information
          <?php if ($reference_no !== ''): ?>
          <span style="float:right; margin-top:6px; color:#17171a; font-size:12px; font-weight:700; letter-spacing:0; text-transform:none;">Application Ref No: <span class="no-auto-link" style="color:#df1128;"><?= htmlspecialchars($reference_no) ?></span></span>
          <?php endif; ?>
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

      <!-- APPLICATION DETAILS -->
      <div style="<?= $SECTION_CARD ?>">
        <div style="<?= $SECTION_HEAD ?>">
          <span style="<?= $BADGE ?>">AD</span>
          EB Application Details
        </div>
        <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
          <?= $info_row("Applicant's Name", htmlspecialchars($application['applicant_name'] ?? '–'), 'Date of Application', htmlspecialchars($application['date'] ?? '–')) ?>
          <?= $info_row('Address', nl2br(htmlspecialchars($application['address'] ?? '–')), 'Application Ref No', '<span class="no-auto-link">' . htmlspecialchars($application['reference_no'] ?? '–') . '</span>') ?>
          <?php /* CHANGED - Connection / Supply Type replaces Category of Supply + Tariff Applied; Load + Phase in one cell */ ?>
          <?php $show_receipt = $receipt && $stage !== 'application'; ?>
          <?php $load_phase = implode(' / ', array_filter([trim((string)($application['load'] ?? '')), trim((string)($application['phase'] ?? ''))], function ($v) { return $v !== ''; })); ?>
          <?= $info_row('Connection / Supply Type', htmlspecialchars($application['supply_type'] ?? '–'), 'Load / Phase', htmlspecialchars($load_phase !== '' ? $load_phase : '–'), $stage !== 'application' && !$show_receipt) ?>
          <?php if ($show_receipt): ?>
          <?= $info_row('Receipt No', '<span class="no-auto-link">' . htmlspecialchars($receipt['receipt_no']) . '</span>', 'Receipt Date / Amount', htmlspecialchars($receipt['receipt_date']) . ' <span style="' . $INFO_SUB . '">(&#8377; ' . htmlspecialchars($receipt['amount']) . ')</span>', true) ?>
          <?php endif; ?>
          <?php /* ✅ CHANGED — Requested By / Approved By row removed from the mail */ ?>
        </table>
        <?php if ($stage === 'application'): ?>
        <table role="presentation" style="width:100%; border-collapse:collapse;">
          <tr>
            <td style="<?= $TOTAL_LABEL ?>">Application Fee</td>
            <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($application['fee'] ?? '0') ?></td>
          </tr>
        </table>
        <?php endif; ?>
      </div>

      <?php if ($advance && in_array($stage, ['advance', 'balance'], true)): ?>
      <!-- ADVANCE -->
      <div style="<?= $SECTION_CARD ?>">
        <div style="<?= $SECTION_HEAD ?>">
          <span style="<?= $BADGE ?>">OA</span>
          EB Other Amount
        </div>
        <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
          <?= $info_row('Paid To', htmlspecialchars($advance['payee_name']), 'Phone Number', '<span class="no-auto-link">' . htmlspecialchars($advance['payee_phone']) . '</span>', true) ?>
        </table>
        <table role="presentation" style="width:100%; border-collapse:collapse;">
          <?php if (($advance['total_amount'] ?? '') !== ''): ?>
          <?php /* NEW - total EB amount + balance after the advance */ ?>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Total Amount</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($advance['total_amount']) ?></td>
          </tr>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Balance after Other Amount</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($advance['balance_after']) ?></td>
          </tr>
          <?php endif; ?>
          <tr>
            <td style="<?= $TOTAL_LABEL ?>">Other Amount</td>
            <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($advance['amount']) ?></td>
          </tr>
        </table>
      </div>
      <?php endif; ?>

      <?php if ($balance && $stage === 'balance'): ?>
      <!-- BALANCE -->
      <div style="<?= $SECTION_CARD ?>">
        <div style="<?= $SECTION_HEAD ?>">
          <span style="<?= $BADGE ?>">BA</span>
          EB Balance
        </div>
        <table class="media-grid" role="presentation" style="width:100%; border-collapse:collapse; table-layout:fixed;">
          <?= $info_row('Paid To', htmlspecialchars($balance['payee_name']), 'Phone Number', '<span class="no-auto-link">' . htmlspecialchars($balance['payee_phone']) . '</span>', true) ?>
        </table>
        <?php if (!empty($balance['items'])): ?>
        <div style="width:100%; overflow-x:auto; border-top:1px solid #eadfe0;">
          <table class="responsive-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th style="<?= $TABLE_HEAD ?>">Description</th>
                <th style="<?= $TABLE_HEAD ?>"><?= !empty($balance['pct_mode']) ? 'Percentage' : 'Amount' ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($balance['items'] as $it): ?>
              <tr>
                <td style="<?= $TABLE_CELL ?>"><span class="mobile-label">Description:</span><?= htmlspecialchars($it['name']) ?></td>
                <?php /* CHANGED - % split -> the % only; fixed / amount split -> the amount (Rs) only */ ?>
                <?php if (!empty($balance['pct_mode'])): ?>
                <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Percentage:</span><?= htmlspecialchars($it['percent']) ?></td>
                <?php else: ?>
                <td style="<?= $TABLE_CELL ?> font-weight:700;"><span class="mobile-label">Amount:</span>&#8377; <?= htmlspecialchars($it['amount']) ?></td>
                <?php endif; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
        <table role="presentation" style="width:100%; border-collapse:collapse;">
          <tr>
            <td style="<?= $RENT_LABEL ?>">Total Amount</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($balance['total_amount']) ?></td>
          </tr>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Less: Other Amount Paid</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($balance['advance_paid']) ?></td>
          </tr>
          <tr>
            <td style="<?= $TOTAL_LABEL ?>">Balance Amount</td>
            <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($balance['balance_amount']) ?></td>
          </tr>
        </table>
      </div>
      <?php endif; ?>

      <?php if ($overall): ?>
      <!-- OVERALL SUMMARY -->
      <div style="<?= $SECTION_CARD ?>">
        <div style="<?= $SECTION_HEAD ?>">
          <span style="<?= $BADGE ?>">OS</span>
          Overall Summary
        </div>
        <table role="presentation" style="width:100%; border-collapse:collapse;">
          <tr>
            <td style="<?= $RENT_LABEL ?>">Application Fee</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($overall['application_fee']) ?></td>
          </tr>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Other Amount</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($overall['advance_amount']) ?></td>
          </tr>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Balance Amount</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($overall['balance_amount']) ?></td>
          </tr>
          <tr>
            <td style="<?= $RENT_LABEL ?>">Total (Other Amount + Balance)</td>
            <td style="<?= $RENT_VALUE ?>">&#8377; <?= htmlspecialchars($overall['total_amount']) ?></td>
          </tr>
          <tr>
            <td style="<?= $TOTAL_LABEL ?>">Grand Total (incl. Application Fee)</td>
            <td style="<?= $TOTAL_VALUE ?>">&#8377; <?= htmlspecialchars($overall['grand_total']) ?></td>
          </tr>
        </table>
      </div>
      <?php endif; ?>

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
