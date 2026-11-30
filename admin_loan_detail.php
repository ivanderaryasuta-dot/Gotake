<?php
/**
 * admin_loan_detail.php  —  ADMIN LOAN DETAIL & PHOTO VERIFICATION (R7 Redesign)
 * ------------------------------------------------------------
 * Preserves all API actions (verify_photos, request_clearance,
 * mark_fine_paid) while upgrading to a borrower overview card,
 * visual vertical audit timeline, condition comparison table,
 * 2x2 side-by-side 4-angle photo comparator, and verification bar.
 * ------------------------------------------------------------
 */
$page_title = 'Loan Detail';
$nav_active = 'manage_requests.php';
require_once 'includes/header.php';
require_role('admin');

$loan_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT l.id, l.borrow_date, l.return_date, l.purpose, l.collateral, l.status, l.rejection_reason,
           l.handed_over_at, l.reviewed_at,
           u.full_name, u.nim, u.email, u.phone,
           rv.full_name AS reviewer,
           (SELECT display_status FROM v_loan_overview v WHERE v.id = l.id) AS display_status,
           r.returned_at, r.was_late, r.compensation_amount, r.notes AS return_notes
    FROM loans l
    JOIN users u         ON u.id  = l.user_id
    LEFT JOIN users rv   ON rv.id = l.reviewed_by
    LEFT JOIN returns r  ON r.loan_id = l.id
    WHERE l.id = ?
");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    flash_set('danger', 'That request does not exist.');
    header('Location: manage_requests.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT li.item_id, li.qty, li.condition_before, li.condition_after, i.name, i.code, i.location
    FROM loan_items li JOIN items i ON i.id = li.item_id
    WHERE li.loan_id = ? ORDER BY i.name
");
$stmt->execute([$loan_id]);
$items = $stmt->fetchAll();

$photos = loan_photos($loan_id);
$photo_total  = 0;
$pickup_total = 0;
$return_total = 0;
foreach ($photos as $phases) {
    $pickup_total += count($phases['pickup'] ?? []);
    $return_total += count($phases['return'] ?? []);
    foreach ($phases as $sides) $photo_total += count($sides);
}

$meta         = meta_read('loans/' . $loan_id);
$verified_at  = $meta['verified_at']   ?? null;
$verifier     = $meta['verified_name'] ?? '-';
$fine_paid_at = $meta['fine_paid_at']  ?? null;
$damage_text  = $meta['damage_description'] ?? '';
if ($damage_text === '') $damage_text = (string)($loan['return_notes'] ?? '');

$returned   = !empty($loan['returned_at']);
$has_fine   = $returned && (float)$loan['compensation_amount'] > 0;
$has_damage = false;
foreach ($items as $it) if (!empty($it['condition_after']) && $it['condition_after'] !== 'good') $has_damage = true;

function nice_condition(?string $c): string { return $c ? ucfirst(str_replace('_', ' ', $c)) : '—'; }

$borrower_initials = initials($loan['full_name'] ?? 'ST');
$st = $loan['status'];
$pill_map = [
    'requested' => ['amber', 'clock', 'Pending Review'],
    'approved'  => ['blue',  'check', 'Approved · Awaiting Pick-up'],
    'borrowed'  => ['blue',  'box',   'Currently Borrowed'],
    'returned'  => ['green', 'check', 'Returned' . ($loan['was_late'] ? ' (Late)' : ' · On Time')],
    'rejected'  => ['red',   'x',     'Rejected'],
];
[$st_cls, $st_ico, $st_txt] = $pill_map[$st] ?? ['muted', 'info', ucfirst($st)];
?>

<div class="ui-page-hdr">
    <div>
        <p class="ui-crumb"><a href="manage_requests.php">Manage Requests</a> &nbsp;›&nbsp; Loan #<?= (int)$loan['id'] ?></p>
        <div class="ui-title-row">
            <h1>Loan #<?= (int)$loan['id'] ?></h1>
            <span class="ui-pill <?= e($st_cls) ?>"><?= ui_icon($st_ico, 13) ?> <?= e($st_txt) ?></span>
        </div>
        <p class="ui-page-sub">Borrower record, audit timeline, equipment condition check, and photo evidence.</p>
    </div>
    <div class="ui-hdr-actions">
        <button type="button" class="ui-btn ui-btn-white" onclick="window.print()"><?= ui_icon('printer', 15) ?> Print Receipt</button>
        <?php if ($photo_total > 0): ?>
            <a href="#photo-evidence" class="ui-btn ui-btn-blue"><?= ui_icon('camera', 15) ?> Inspect &amp; Verify Photos ↓</a>
        <?php endif; ?>
    </div>
</div>

<?= flash_render() ?>
<div class="alert" id="detailMsg" style="display:none;"></div>

<?php if ($loan['status'] === 'rejected'): ?>
    <div class="ui-callout red"><?= ui_icon('x', 16) ?> <span><strong>Rejected:</strong> <?= e($loan['rejection_reason']) ?></span></div>
<?php endif; ?>

<!-- ============ 1. BORROWER DETAILS + VISUAL VERTICAL AUDIT TIMELINE ============ -->
<div class="ui-detail-grid" style="margin-bottom:20px;">
    <!-- LEFT: Borrower Profile & Transparent Metadata -->
    <div class="ui-card" style="margin-bottom:0;">
        <div style="display:flex; align-items:center; gap:14px; margin-bottom:14px;">
            <div class="ui-avatar-ring" style="width:52px; height:52px; font-size:1.1rem; margin:0; box-shadow:none; background:#EFF6FF; color:#1D4ED8; border:2px solid #BFDBFE;">
                <?= e($borrower_initials) ?>
            </div>
            <div style="min-width:0;">
                <div style="font-size:1.08rem; font-weight:800; color:#0F172A;"><?= e($loan['full_name']) ?> <span style="color:#64748B; font-weight:600; font-size:0.88rem;">(NIM <?= e($loan['nim'] ?? '-') ?>)</span></div>
                <div style="font-size:0.82rem; color:#1E6FD9; margin-top:2px;">
                    <a href="mailto:<?= e($loan['email']) ?>" style="color:#1E6FD9; text-decoration:none; font-weight:600;"><?= ui_icon('mail', 13) ?> <?= e($loan['email']) ?></a>
                    <?php if (!empty($loan['phone'])): ?>
                        <span style="color:#64748B;"> &nbsp;·&nbsp; <?= ui_icon('phone', 13) ?> <?= e($loan['phone']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <hr class="ui-hairline" style="margin-top:8px;">

        <div class="ui-ro-grid">
            <div class="ui-ro-col">
                <div class="ui-ro-label"><?= ui_icon('calendar', 13) ?> Borrow → Planned Return</div>
                <div class="ui-ro-value"><?= e(format_date($loan['borrow_date'])) ?> → <?= e(format_date($loan['return_date'])) ?></div>
            </div>
            <div class="ui-ro-col">
                <div class="ui-ro-label"><?= ui_icon('id-card', 13) ?> Collateral Status</div>
                <div class="ui-ro-value">
                    <span class="ui-pill <?= $returned ? 'green' : 'blue' ?>">
                        <?= ui_icon('id-card', 13) ?> <?= e($loan['collateral']) ?> · <?= $returned ? 'Returned' : 'Held by Staff' ?>
                    </span>
                </div>
            </div>
            <div class="ui-ro-col full no-border">
                <div class="ui-ro-label"><?= ui_icon('file', 13) ?> Stated Purpose / Activity</div>
                <div class="ui-ro-value"><?= e($loan['purpose']) ?></div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Visual Vertical Audit Timeline -->
    <div class="ui-card" style="margin-bottom:0;">
        <h3 class="ui-card-title" style="margin-bottom:16px;">Loan Audit Timeline</h3>
        <div class="ui-vtimeline">
            <div class="ui-vt-item">
                <span class="ui-vt-dot <?= $loan['reviewed_at'] ? ($st === 'rejected' ? 'red' : 'blue') : '' ?>"></span>
                <div>
                    <strong><?= $loan['reviewed_at'] ? ($st === 'rejected' ? 'Request Rejected' : 'Approved & Reviewed') : 'Pending Review' ?></strong>
                    <small>
                        <?= $loan['reviewed_at']
                            ? e(format_date($loan['reviewed_at'], 'd M Y · H:i')) . ' by ' . e($loan['reviewer'] ?? '-')
                            : 'Not reviewed by an administrator yet' ?>
                    </small>
                </div>
            </div>

            <div class="ui-vt-item">
                <span class="ui-vt-dot <?= $loan['handed_over_at'] ? 'amber' : '' ?>"></span>
                <div>
                    <strong><?= $loan['handed_over_at'] ? 'Handed Over / Picked Up' : 'Awaiting Pick-up' ?></strong>
                    <small>
                        <?= $loan['handed_over_at']
                            ? e(format_date($loan['handed_over_at'], 'd M Y · H:i')) . ' (' . $pickup_total . ' pick-up photo' . ($pickup_total === 1 ? '' : 's') . ')'
                            : 'Equipment has not been handed over yet' ?>
                    </small>
                </div>
            </div>

            <div class="ui-vt-item">
                <span class="ui-vt-dot <?= $returned ? ($loan['was_late'] ? 'amber' : 'green') : '' ?>"></span>
                <div>
                    <strong style="<?= $returned && !$loan['was_late'] ? 'color:#15803D;' : '' ?>">
                        <?= $returned ? ('Returned ' . ($loan['was_late'] ? '(Late)' : 'On Time')) : 'Not Returned Yet' ?>
                    </strong>
                    <small>
                        <?= $returned
                            ? e(format_date($loan['returned_at'], 'd M Y · H:i')) . ($has_damage ? ' · Damage reported' : ' · All conditions Good')
                            : 'Scheduled return by ' . e(format_date($loan['return_date'])) ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============ 2. EQUIPMENT CONDITION SUMMARY TABLE ============ -->
<div class="ui-card">
    <div class="ui-card-hdr" style="margin-bottom:14px;">
        <div>
            <h3 class="ui-card-title">Equipment Condition Summary (<?= count($items) ?> Item<?= count($items) === 1 ? '' : 's' ?>)</h3>
            <p class="ui-card-sub">Before pick-up vs. after return condition status</p>
        </div>
        <?php if ($has_damage): ?>
            <span class="ui-pill red"><?= ui_icon('alert', 13) ?> Damage Detected</span>
        <?php elseif ($returned): ?>
            <span class="ui-pill green"><?= ui_icon('check', 13) ?> No Damage Reported</span>
        <?php endif; ?>
    </div>
    <div class="ui-table-wrap">
        <table class="ui-table" style="min-width:600px;">
            <thead>
                <tr><th>Item &amp; SKU</th><th>Qty</th><th>Storage Location</th><th>Condition (Before → After)</th><th>Evidence</th></tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it):
                $iid      = (int)$it['item_id'];
                $cb       = nice_condition($it['condition_before']);
                $ca       = nice_condition($it['condition_after']);
                $is_dmg   = (!empty($it['condition_after']) && $it['condition_after'] !== 'good');
                $it_p_cnt = count($photos[$iid]['pickup'] ?? []) + count($photos[$iid]['return'] ?? []);
            ?>
                <tr>
                    <td><?= item_name_cell($iid, $it['name'], $it['code']) ?></td>
                    <td><strong>×<?= (int)$it['qty'] ?></strong></td>
                    <td style="color:#475569;"><?= e($it['location']) ?></td>
                    <td>
                        <span class="ui-pill <?= $is_dmg ? 'red' : ($returned ? 'green' : 'muted') ?>">
                            <?= e($cb) ?> → <?= e($ca) ?><?= (!$is_dmg && $returned) ? ' ' . ui_icon('check', 12) : '' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($it_p_cnt > 0): ?>
                            <a href="#photo-evidence" style="color:#1E6FD9; font-weight:700; font-size:0.82rem; text-decoration:none;"><?= $it_p_cnt ?> Photos →</a>
                        <?php else: ?>
                            <span class="muted">No photos</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ 2b. PERMISSION FORM (HIGH-CLEARANCE ITEMS) ============ -->
<?php
$clr_items = loan_clearance_items($pdo, $loan_id);
if ($clr_items):
    $clr      = loan_clearance_state($loan_id);
    $clr_open = in_array($loan['status'], ['requested', 'approved'], true);
?>
<div class="ui-card" style="background:#FFFDF2; border:1.5px dashed #EAB308;">
    <div class="ui-card-hdr" style="margin-bottom:8px;">
        <div>
            <h3 class="ui-card-title"><?= ui_icon('file', 17) ?> Signed Permission Form Required</h3>
            <p class="ui-card-sub">Student must upload the signed clearance form before hand-over.</p>
        </div>
        <?php if ($clr['file']): ?>
            <span class="ui-pill green"><?= ui_icon('check', 13) ?> Uploaded</span>
        <?php elseif ($clr['requested_at']): ?>
            <span class="ui-pill amber"><?= ui_icon('clock', 13) ?> Waiting for Student</span>
        <?php else: ?>
            <span class="ui-pill red">Not Requested Yet</span>
        <?php endif; ?>
    </div>

    <div class="ui-ro-grid">
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Items &amp; Permission Contact</div>
            <div class="ui-ro-value">
                <?php foreach ($clr_items as $ci): ?>
                    <strong><?= e($ci['name']) ?></strong> — <?= e($ci['contact'] !== '' ? $ci['contact'] : 'No place written (edit in Manage Items)') ?><br>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Form Status</div>
            <div class="ui-ro-value">
                <?php if ($clr['file']): ?>
                    Uploaded <?= e(format_date($clr['uploaded_at'], 'd M Y H:i')) ?> —
                    <a href="api/clearance_file.php?loan_id=<?= (int)$loan['id'] ?>" target="_blank"><?= e($clr['original'] ?: 'Open the form') ?></a>
                <?php elseif ($clr['requested_at']): ?>
                    Requested on <?= e(format_date($clr['requested_at'], 'd M Y H:i')) ?>
                <?php else: ?>
                    <span class="muted">Admin has not requested the form yet.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!$clr['requested_at'] && $clr_open): ?>
        <div style="margin-top:12px;">
            <button type="button" class="ui-btn ui-btn-yellow" onclick="requestClearance()">Ask Student for Permission Form</button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============ 3. DAMAGE REPORT & FINE ============ -->
<?php if ($returned && ($has_damage || $has_fine)): ?>
<div class="ui-card" style="border-color:#FECACA;">
    <div class="ui-card-hdr" style="margin-bottom:8px;">
        <div>
            <h3 class="ui-card-title" style="color:#991B1B;"><?= ui_icon('alert', 17) ?> Damage Report &amp; Fine</h3>
            <p class="ui-card-sub">Recorded during equipment return inspection</p>
        </div>
        <?php if ($has_fine): ?>
            <span class="ui-pill <?= $fine_paid_at ? 'green' : 'red' ?>">
                <?= $fine_paid_at ? ui_icon('check', 13) . ' Paid ' . e(format_date($fine_paid_at)) : 'Unpaid Fine' ?>
            </span>
        <?php endif; ?>
    </div>
    <hr class="ui-hairline" style="margin-top:8px;">

    <div class="ui-ro-grid">
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Damage Description</div>
            <div class="ui-ro-value"><?= e($damage_text ?: '—') ?></div>
        </div>
        <div class="ui-ro-col no-border">
            <div class="ui-ro-label">Damage Fine (Denda Kerusakan)</div>
            <div class="ui-ro-value" style="color:#DC2626; font-weight:800;"><?= $has_fine ? e(format_rupiah($loan['compensation_amount'])) : 'No fine' ?></div>
        </div>
        <?php if (!empty($meta['return_notes'])): ?>
        <div class="ui-ro-col full no-border">
            <div class="ui-ro-label">Return Notes</div>
            <div class="ui-ro-value"><?= e($meta['return_notes']) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($has_fine && !$fine_paid_at): ?>
        <div style="margin-top:14px;">
            <button type="button" class="ui-btn ui-btn-yellow" onclick="markFinePaid()"><?= ui_icon('check', 15) ?> Mark Fine as Paid</button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ============ 4. PHOTOS: SIDE-BY-SIDE 4-ANGLE COMPARATOR ============ -->
<section id="photo-evidence" style="margin-top:6px;">
    <div style="margin-bottom:14px;">
        <h2 style="font-size:1.25rem; font-weight:800; color:#0F172A; margin:0 0 3px;">Photos: Pick-up vs Return Evidence (Loan #<?= (int)$loan['id'] ?>)</h2>
        <p class="ui-page-sub" style="margin:0;">Compare all 4 angles side-by-side to verify equipment condition before closing the report.</p>
    </div>

    <?php if ($photo_total === 0): ?>
        <div class="ui-card" style="text-align:center; padding:32px;">
            <p class="muted" style="margin:0;">No photos yet. Pick-up photos are added when items are handed over; return photos when they come back.</p>
        </div>
    <?php else: ?>
        <?= render_photo_compare($items, $photos) ?>

        <!-- ============ 5. PROMINENT PHOTO VERIFICATION BAR ============ -->
        <div class="ui-verify-bar <?= $verified_at ? 'verified' : '' ?>">
            <div style="display:flex; align-items:center; gap:14px;">
                <div class="ui-kpi-icon <?= $verified_at ? 'green' : 'blue' ?>" style="width:46px; height:46px; border-radius:12px;">
                    <?= $verified_at ? ui_icon('check', 22) : ui_icon('shield', 22) ?>
                </div>
                <div>
                    <div style="font-size:0.98rem; font-weight:800; color:#0F172A;">Photo Evidence Verification</div>
                    <?php if ($verified_at): ?>
                        <div style="font-size:0.82rem; color:#15803D; font-weight:600; margin-top:2px;">
                            Verified by <strong><?= e($verifier) ?></strong> on <?= e(format_date($verified_at, 'd M Y H:i')) ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size:0.82rem; color:#64748B; margin-top:2px;">
                            <?= $pickup_total ?> pick-up photo<?= $pickup_total === 1 ? '' : 's' ?> &amp; <?= $return_total ?> return photo<?= $return_total === 1 ? '' : 's' ?> attached. Confirm if they are valid as audit evidence.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ui-hdr-actions">
                <?php if ($verified_at): ?>
                    <span class="ui-pill green" style="padding:7px 16px; font-size:0.82rem;"><?= ui_icon('check', 14) ?> Photos Verified &amp; Locked</span>
                <?php else: ?>
                    <button type="button" class="ui-btn ui-btn-blue" onclick="verifyPhotos()"><?= ui_icon('check', 15) ?> Verify &amp; Confirm Photos</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<script>
var LOAN_ID = <?= (int)$loan['id'] ?>;

function verifyPhotos() {
    if (!confirm('Confirm that these photos are correct and valid as audit evidence?')) return;
    postJSON('api/verify_photos.php', { loan_id: LOAN_ID }).then(function (data) {
        if (data.success) location.reload(); else alert('Error: ' + data.error);
    }).catch(function (err) { alert('Network error: ' + err); });
}

function requestClearance() {
    if (!confirm('Ask the student for the signed permission form? They will be notified and told where to get it.')) return;
    postJSON('api/request_clearance.php', { loan_id: LOAN_ID }).then(function (data) {
        if (data.success) { if (data.warning) alert(data.warning); location.reload(); } else alert('Error: ' + data.error);
    }).catch(function (err) { alert('Network error: ' + err); });
}

function markFinePaid() {
    if (!confirm('Mark this fine as paid? The student will be notified.')) return;
    postJSON('api/mark_fine_paid.php', { loan_id: LOAN_ID }).then(function (data) {
        if (data.success) location.reload(); else alert('Error: ' + data.error);
    }).catch(function (err) { alert('Network error: ' + err); });
}
</script>

<?php include 'includes/footer.php'; ?>
