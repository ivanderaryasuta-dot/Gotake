<?php
/**
 * student_loan_detail.php  —  BORROWING DETAIL TRACKING (R6 Redesign)
 * ------------------------------------------------------------
 * Replaces dead read-only form boxes with a visual 4-step loan
 * lifecycle tracker, Next-Step guidance banner, equipment cards
 * with pick-up locations, and transparent read-only summary columns.
 * ------------------------------------------------------------
 */
$page_title = 'My Borrowing Detail';
$nav_active = 'student_borrowings.php';
require_once 'includes/header.php';
require_role('student');

$loan_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT l.id, l.borrow_date, l.return_date, l.purpose, l.collateral, l.status, l.rejection_reason,
           l.handed_over_at, l.created_at,
           (SELECT display_status FROM v_loan_overview v WHERE v.id = l.id) AS display_status,
           r.returned_at, r.was_late, r.compensation_amount, r.notes AS return_notes
    FROM loans l
    LEFT JOIN returns r ON r.loan_id = l.id
    WHERE l.id = ? AND l.user_id = ?
");
$stmt->execute([$loan_id, $_SESSION['user_id']]);
$loan = $stmt->fetch();

if (!$loan) {
    flash_set('danger', 'That request was not found.');
    header('Location: student_borrowings.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT li.item_id, li.qty, li.condition_after, i.name, i.code, i.location
    FROM loan_items li JOIN items i ON i.id = li.item_id
    WHERE li.loan_id = ? ORDER BY i.name
");
$stmt->execute([$loan_id]);
$items = $stmt->fetchAll();

$photos = loan_photos($loan_id);
$photo_total = 0;
foreach ($photos as $phases) foreach ($phases as $sides) $photo_total += count($sides);

$meta         = meta_read('loans/' . $loan_id);
$damage_text  = $meta['damage_description'] ?? (string)($loan['return_notes'] ?? '');
$fine         = !empty($loan['returned_at']) ? (float)$loan['compensation_amount'] : 0.0;
$fine_paid_at = $meta['fine_paid_at'] ?? null;
$has_damage   = false;
foreach ($items as $it) if (!empty($it['condition_after']) && $it['condition_after'] !== 'good') $has_damage = true;

// ---- Dynamic 4-step tracker states ----
$st = $loan['status'];
$is_rejected = ($st === 'rejected');
$step1 = 'done';
$step2 = ($st === 'requested') ? 'current' : ($is_rejected ? 'error' : 'done');
$step3 = in_array($st, ['borrowed', 'returned'], true) ? 'done' : ($st === 'approved' ? 'current' : '');
$step4 = ($st === 'returned') ? 'done' : ($st === 'borrowed' ? 'current' : '');

$total_units = 0;
foreach ($items as $it) $total_units += (int)$it['qty'];

$days = max(0, (int)round((strtotime($loan['return_date']) - strtotime($loan['borrow_date'])) / 86400));
$days_lbl = $days === 0 ? 'Same day' : ($days . ' day' . ($days === 1 ? '' : 's'));

$status_pill_map = [
    'requested' => ['amber', 'clock', 'Pending Admin Review'],
    'approved'  => ['blue',  'check', 'Approved · Ready for Pick-up'],
    'borrowed'  => ['blue',  'box',   'Currently Borrowed'],
    'returned'  => ['green', 'check', 'Returned' . (!empty($loan['was_late']) ? ' (Late)' : ' · On Time')],
    'rejected'  => ['red',   'x',     'Rejected'],
];
[$pill_cls, $pill_ico, $pill_text] = $status_pill_map[$st] ?? ['muted', 'info', ucfirst($st)];

$next_banner = [
    'requested' => ['blue',  'lightbulb',    'What happens next: An administrator is reviewing your request. Once approved, you will receive a notification—bring your active ' . $loan['collateral'] . ' to pick up your equipment.'],
    'approved'  => ['green', 'sparkles',     'Approved! Bring your active ' . $loan['collateral'] . ' to the storage location(s) listed below so staff can take pick-up photos and hand over the equipment.'],
    'borrowed'  => ['amber', 'clock',        'Equipment in use: Please return all items in good condition by ' . format_date($loan['return_date']) . ' to receive your ' . $loan['collateral'] . ' back.'],
    'returned'  => ['green', 'check-circle', 'Loan completed: Returned on ' . (!empty($loan['returned_at']) ? format_date($loan['returned_at'], 'd M Y H:i') : '-') . '. Thank you for using GoTake!'],
    'rejected'  => ['red',   'x',            'Request rejected: ' . ($loan['rejection_reason'] ?: 'No reason provided. You may submit a new request from the catalog.')],
];
[$next_cls, $next_ico, $next_msg] = $next_banner[$st] ?? ['blue', 'info', 'Track your request details below.'];
?>

<div class="ui-page-hdr">
    <div>
        <p class="ui-crumb"><a href="student_borrowings.php">My Borrowings</a> &nbsp;›&nbsp; Request #<?= (int)$loan['id'] ?></p>
        <div class="ui-title-row">
            <h1>Request #<?= (int)$loan['id'] ?></h1>
            <span class="ui-pill <?= e($pill_cls) ?>"><?= ui_icon($pill_ico, 13) ?> <?= e($pill_text) ?></span>
        </div>
        <p class="ui-page-sub">Track approval status, pick-up locations, handover photos, and return history.</p>
    </div>
    <div class="ui-hdr-actions">
        <a href="student_borrowings.php" class="ui-btn ui-btn-white">← Back to Borrowings</a>
    </div>
</div>

<?= flash_render() ?>

<!-- ============ 4-STEP LOAN LIFECYCLE TRACKER ============ -->
<div class="ui-card">
    <div class="ui-tracker">
        <div class="ui-track-step <?= $step1 ?>">
            <span class="ui-track-dot"><?= ui_icon('check', 15) ?></span>
            <div class="ui-track-lbl">
                <strong>Request Submitted</strong>
                <small><?= !empty($loan['created_at']) ? e(format_date($loan['created_at'], 'd M Y · H:i')) : e(format_date($loan['borrow_date'])) ?></small>
            </div>
        </div>
        <div class="ui-track-conn <?= $step2 === 'done' ? 'done' : '' ?>"></div>

        <div class="ui-track-step <?= $step2 ?>">
            <span class="ui-track-dot"><?= $step2 === 'done' ? ui_icon('check', 15) : ($step2 === 'error' ? ui_icon('x', 15) : '2') ?></span>
            <div class="ui-track-lbl">
                <strong><?= $is_rejected ? 'Request Rejected' : 'Admin Verification' ?></strong>
                <small><?= $step2 === 'done' ? 'Approved' : ($is_rejected ? 'Declined' : 'In progress now') ?></small>
            </div>
        </div>
        <div class="ui-track-conn <?= $step3 === 'done' ? 'done' : '' ?>"></div>

        <div class="ui-track-step <?= $step3 ?>">
            <span class="ui-track-dot"><?= $step3 === 'done' ? ui_icon('check', 15) : '3' ?></span>
            <div class="ui-track-lbl">
                <strong>Pick-up &amp; Photos</strong>
                <small><?= !empty($loan['handed_over_at']) ? e(format_date($loan['handed_over_at'], 'd M Y · H:i')) : 'Bring active ' . e($loan['collateral']) ?></small>
            </div>
        </div>
        <div class="ui-track-conn <?= $step4 === 'done' ? 'done' : '' ?>"></div>

        <div class="ui-track-step <?= $step4 ?>">
            <span class="ui-track-dot"><?= $step4 === 'done' ? ui_icon('check', 15) : '4' ?></span>
            <div class="ui-track-lbl">
                <strong>Returned</strong>
                <small><?= !empty($loan['returned_at']) ? e(format_date($loan['returned_at'], 'd M Y · H:i')) : 'Due ' . e(format_date($loan['return_date'])) ?></small>
            </div>
        </div>
    </div>

    <div class="ui-callout <?= e($next_cls) ?>" style="margin-bottom:0;">
        <?= ui_icon($next_ico, 16) ?> <span><?= e($next_msg) ?></span>
    </div>
</div>

<!-- ============ 2-COLUMN DETAIL: EQUIPMENT CARDS + TRANSPARENT SUMMARY ============ -->
<div class="ui-detail-grid" style="margin-bottom:20px;">
    <div class="ui-card" style="margin-bottom:0;">
        <div class="ui-card-hdr" style="margin-bottom:14px;">
            <h3 class="ui-card-title">Requested Equipment (<?= count($items) ?> Item<?= count($items) === 1 ? '' : 's' ?>)</h3>
            <span class="ui-pill blue"><?= count($items) > 1 ? 'Bulk Loan · ' : '' ?><?= $total_units ?> Unit<?= $total_units === 1 ? '' : 's' ?></span>
        </div>

        <?php foreach ($items as $it): ?>
        <div class="ui-equip-row">
            <div class="ui-equip-left">
                <?= item_thumb_html((int)$it['item_id'], $it['name']) ?>
                <div style="min-width:0;">
                    <div style="font-weight:800; font-size:0.94rem; color:#0F172A;"><?= e($it['name']) ?></div>
                    <div style="font-size:0.78rem; color:#64748B; margin-top:2px;">
                        <?= ui_icon('pin', 13) ?> Pick-up at: <strong><?= e($it['location'] ?: 'Campus Facilities') ?></strong> &nbsp;·&nbsp; SKU: <?= e($it['code']) ?>
                    </div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                <?php if (!empty($it['condition_after'])): ?>
                    <span class="ui-pill <?= $it['condition_after'] === 'good' ? 'green' : 'red' ?>">
                        <?= e(ucfirst(str_replace('_', ' ', $it['condition_after']))) ?>
                    </span>
                <?php endif; ?>
                <span class="ui-pill blue">Qty ×<?= (int)$it['qty'] ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- RIGHT: TRANSPARENT READ-ONLY LOAN SUMMARY -->
    <div class="ui-card" style="margin-bottom:0;">
        <div class="ui-card-hdr" style="margin-bottom:8px;">
            <div>
                <h3 class="ui-card-title">Loan Summary</h3>
                <p class="ui-card-sub">Read-only request record</p>
            </div>
        </div>
        <hr class="ui-hairline" style="margin-top:8px;">

        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('calendar', 13) ?> Borrow Schedule</div>
            <div class="ui-ro-value">
                <?= e(format_date($loan['borrow_date'])) ?> → <?= e(format_date($loan['return_date'])) ?>
                <span class="ui-pill muted" style="margin-left:6px;"><?= e($days_lbl) ?></span>
            </div>
        </div>
        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('file', 13) ?> Purpose / Activity</div>
            <div class="ui-ro-value"><?= e($loan['purpose']) ?></div>
        </div>
        <div class="ui-ro-col <?= empty($loan['returned_at']) ? 'no-border' : '' ?>">
            <div class="ui-ro-label"><?= ui_icon('id-card', 13) ?> Collateral Held by Staff</div>
            <div class="ui-ro-value"><span class="ui-pill blue"><?= ui_icon('id-card', 13) ?> <?= e($loan['collateral']) ?></span></div>
        </div>
        <?php if (!empty($loan['returned_at'])): ?>
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label"><?= ui_icon('check-circle', 13) ?> Returned Timestamp</div>
            <div class="ui-ro-value">
                <?= e(format_date($loan['returned_at'], 'd M Y H:i')) ?>
                <span class="ui-pill <?= $loan['was_late'] ? 'red' : 'green' ?>" style="margin-left:6px;">
                    <?= $loan['was_late'] ? 'Late' : 'On Time' ?>
                </span>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============ PERMISSION FORM (HIGH-CLEARANCE ITEMS) ============ -->
<?php
$clr_items = loan_clearance_items($pdo, $loan_id);
if ($clr_items && $loan['status'] !== 'rejected'):
    $clr      = loan_clearance_state($loan_id);
    $clr_open = in_array($loan['status'], ['requested', 'approved'], true);
?>
<div class="ui-card" style="background:#FFFDF2; border:1.5px dashed #EAB308;">
    <div class="ui-card-hdr" style="margin-bottom:8px;">
        <div>
            <h3 class="ui-card-title"><?= ui_icon('file', 17) ?> Signed Permission Form Required</h3>
            <p class="ui-card-sub">Some requested equipment requires higher clearance before pick-up.</p>
        </div>
        <?php if ($clr['file']): ?>
            <span class="ui-pill green"><?= ui_icon('check', 13) ?> Form Uploaded</span>
        <?php else: ?>
            <span class="ui-pill amber"><?= ui_icon('clock', 13) ?> Clearance Needed</span>
        <?php endif; ?>
    </div>

    <div class="ui-ro-col">
        <div class="ui-ro-label">Where to get permission</div>
        <div class="ui-ro-value">
            <?php foreach ($clr_items as $ci): ?>
                <strong><?= e($ci['name']) ?></strong> — <?= e($ci['contact'] !== '' ? $ci['contact'] : 'Ask the facilities admin') ?><br>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($clr['file']): ?>
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Your Uploaded Form</div>
            <div class="ui-ro-value">
                <span class="ui-pill green">Uploaded</span>
                <?= e(format_date($clr['uploaded_at'], 'd M Y H:i')) ?> —
                <a href="api/clearance_file.php?loan_id=<?= (int)$loan['id'] ?>" target="_blank"><?= e($clr['original'] ?: 'Open the form') ?></a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$clr['requested_at']): ?>
        <p class="ui-card-sub" style="margin-top:10px;">The admin will request the form after reviewing your submission, and you will be notified.</p>
    <?php elseif ($clr_open): ?>
        <div class="alert alert-info" id="clearanceMsg" style="display:none; margin-top:12px;"></div>
        <div class="ui-input-layer" style="margin-bottom:14px;">
            <div class="ui-field" style="margin-bottom:0;">
                <label for="clearanceFile"><?= $clr['file'] ? 'Replace the signed form' : 'Upload the signed form' ?> <span class="req">*</span></label>
                <input type="file" id="clearanceFile" class="ui-input" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                <div class="field-hint" style="margin-top:6px;">PDF, photo (JPG / PNG / WEBP) or Word file, up to 10 MB. Bring the original form at pick-up.</div>
            </div>
        </div>
        <button type="button" class="ui-btn ui-btn-yellow" onclick="uploadClearance()"><?= $clr['file'] ? 'Replace Form' : 'Upload Signed Form' ?></button>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============ DAMAGE REPORT (IF ANY) ============ -->
<?php if ($fine > 0 || $has_damage): ?>
<div class="ui-card" style="border-color:#FECACA;">
    <div class="ui-card-hdr" style="margin-bottom:8px;">
        <h3 class="ui-card-title" style="color:#991B1B;"><?= ui_icon('alert', 17) ?> Damage Report &amp; Fine</h3>
        <?php if ($fine > 0): ?>
            <span class="ui-pill <?= $fine_paid_at ? 'green' : 'red' ?>">
                <?= $fine_paid_at ? ui_icon('check', 13) . ' Paid ' . e(format_date($fine_paid_at)) : 'Unpaid Fine' ?>
            </span>
        <?php endif; ?>
    </div>
    <hr class="ui-hairline" style="margin-top:8px;">
    <div class="ui-ro-grid">
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Findings / Description</div>
            <div class="ui-ro-value"><?= e($damage_text ?: '—') ?></div>
        </div>
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Damage Fine (Denda)</div>
            <div class="ui-ro-value" style="color:#DC2626; font-weight:800;"><?= $fine > 0 ? e(format_rupiah($fine)) : 'No fine' ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ============ SIDE-BY-SIDE PICK-UP VS RETURN PHOTOS ============ -->
<?php if ($photo_total > 0): ?>
<div style="margin-top:8px;">
    <h2 style="font-size:1.2rem; font-weight:800; color:#0F172A; margin:0 0 12px;">Photos: Pick-up vs Return Evidence</h2>
    <?= render_photo_compare($items, $photos) ?>
</div>
<?php endif; ?>

<script>
function uploadClearance() {
    var input = document.getElementById('clearanceFile');
    var box   = document.getElementById('clearanceMsg');
    if (!input.files.length) { alert('Please choose the signed form file first.'); return; }

    var fd = new FormData();
    fd.append('loan_id', <?= (int)$loan['id'] ?>);
    fd.append('form', input.files[0]);

    fetch('api/upload_clearance.php', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) { location.reload(); return; }
            box.className = 'alert alert-danger'; box.style.display = 'block'; box.textContent = data.error;
        })
        .catch(function () { alert('Network error. Please try again.'); });
}
</script>

<?php include 'includes/footer.php'; ?>
