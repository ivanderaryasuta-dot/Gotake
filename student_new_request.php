<?php
/**
 * student_new_request.php  —  BORROW REQUEST (R5a Single & R5b Bulk Redesign)
 * ------------------------------------------------------------
 * Preserves 100% of session cart, stock-date checking, database
 * transaction, and validation logic while upgrading to a guided
 * 3-step checkout flow with clean cards & layered input columns.
 * ------------------------------------------------------------
 */
$page_title = 'Borrow Request';
$nav_active = 'student_catalog.php';
require_once 'includes/header.php';
require_role('student');

if (!isset($_SESSION['borrow_cart']) || !is_array($_SESSION['borrow_cart'])) $_SESSION['borrow_cart'] = [];

// 1. Change the request list
if (isset($_GET['item_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $add = (int)$_GET['item_id'];
    $chk = $pdo->prepare("SELECT 1 FROM items WHERE id = ? AND is_active = TRUE");
    $chk->execute([$add]);
    if ($chk->fetchColumn()) {
        if (!isset($_SESSION['borrow_cart'][$add])) $_SESSION['borrow_cart'][$add] = 1;
    } else {
        flash_set('danger', 'That item is not available.');
    }
    header('Location: student_new_request.php');
    exit;
}
if (isset($_GET['remove'])) {
    unset($_SESSION['borrow_cart'][(int)$_GET['remove']]);
    header('Location: student_new_request.php');
    exit;
}

// 2. Load items in cart
$cart_items = [];
if ($_SESSION['borrow_cart']) {
    $ids = array_map('intval', array_keys($_SESSION['borrow_cart']));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT i.id, i.code, i.name, i.available_qty, i.total_qty, i.location, c.name AS category
        FROM items i
        JOIN categories c ON c.id = i.category_id
        WHERE i.id IN ($in) AND i.is_active = TRUE
        ORDER BY c.name, i.name
    ");
    $stmt->execute($ids);
    $cart_items = $stmt->fetchAll();
    $found = array_map('intval', array_column($cart_items, 'id'));
    foreach ($ids as $id) if (!in_array($id, $found, true)) unset($_SESSION['borrow_cart'][$id]);
}

if (!$cart_items) {
    flash_set('danger', 'Please choose an item from the catalog first.');
    header('Location: student_catalog.php');
    exit;
}

$is_bulk            = count($cart_items) > 1;
$max_days           = (int)get_setting($pdo, 'max_loan_days', 3);
$require_collateral = setting_bool($pdo, 'require_collateral', true);
$first_location     = $cart_items[0]['location'] ?? '';
$who                = $first_location ? $first_location . ' admin' : 'facilities admin';
$error              = '';

// 3. Form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $borrow_date = $_POST['borrow_date'] ?? '';
        $return_date = $_POST['return_date'] ?? '';
        $purpose     = trim($_POST['purpose'] ?? '');
        $collateral  = $require_collateral ? ($_POST['collateral'] ?? 'KTM') : 'KTM';
        $agreed      = !empty($_POST['agree']);

        $selected_items = [];
        foreach ($cart_items as $ci) {
            $q = (int)($_POST['qty'][$ci['id']] ?? 1);
            if ($q < 1) throw new Exception('Quantity of "' . $ci['name'] . '" must be at least 1.');
            $selected_items[] = ['id' => (int)$ci['id'], 'qty' => $q, 'name' => $ci['name']];
        }

        if (empty($borrow_date) || empty($return_date))        throw new Exception("Please select both borrow and return dates.");
        if (empty($purpose))                                   throw new Exception("Please provide a purpose for borrowing.");
        if (strtotime($return_date) < strtotime($borrow_date)) throw new Exception("Return date cannot be before borrow date.");
        if ($require_collateral && !$agreed)                   throw new Exception("You must agree to have your ID card held as collateral.");
        if (!in_array($collateral, ['KTM', 'KTP']))            throw new Exception("Invalid collateral type.");

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO loans (user_id, borrow_date, return_date, purpose, collateral, collateral_agreed, status)
            VALUES (?, ?, ?, ?, ?, TRUE, 'requested')
            RETURNING id
        ");
        $stmt->execute([$_SESSION['user_id'], $borrow_date, $return_date, $purpose, $collateral]);
        $loan_id = $stmt->fetchColumn();

        foreach ($selected_items as $sel) {
            $check = $pdo->prepare("
                SELECT i.name, i.available_qty,
                       LEAST(i.available_qty, item_available_on(i.id, ?, ?)) AS effective_available
                FROM items i WHERE i.id = ?
            ");
            $check->execute([$borrow_date, $return_date, $sel['id']]);
            $info = $check->fetch();

            if ((int)$info['effective_available'] < $sel['qty']) {
                throw new Exception(
                    "Not enough stock for \"" . $info['name'] . "\". " .
                    "Physically in storage: " . $info['available_qty'] . ". " .
                    "Available on your requested dates: " . $info['effective_available'] . ". " .
                    "You requested: " . $sel['qty'] . "."
                );
            }

            $stmt = $pdo->prepare("INSERT INTO loan_items (loan_id, item_id, qty) VALUES (?, ?, ?)");
            $stmt->execute([$loan_id, $sel['id'], $sel['qty']]);
        }

        $pdo->commit();
        $_SESSION['borrow_cart'] = [];
        $_SESSION['clear_borrow_draft'] = true;

        $names = implode(', ', array_map(function ($s) { return $s['name'] . ' x' . $s['qty']; }, $selected_items));
        flash_set('info', 'Your ' . (count($selected_items) > 1 ? 'bulk request (' . count($selected_items) . ' items)' : 'request')
            . ' for ' . $names . ' was submitted. Waiting for approval from the ' . $who . '.');
        header("Location: student_borrowings.php");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (strpos($e->getMessage(), 'Loan duration exceeds maximum') !== false) {
            $error = "Your requested duration is too long (maximum $max_days days). Please shorten your return date.";
        } else {
            $error = $e->getMessage();
        }
    }
}

$any_unavailable = false;
foreach ($cart_items as $ci) if ((int)$ci['available_qty'] < 1) $any_unavailable = true;
$selected_col = ($_POST['collateral'] ?? 'KTM') === 'KTP' ? 'KTP' : 'KTM';
?>

<div class="ui-page-hdr">
    <div>
        <p class="ui-crumb"><a href="student_catalog.php">Item Catalog</a> &nbsp;›&nbsp; <?= $is_bulk ? 'Bulk Borrow Request (' . count($cart_items) . ' Items)' : 'Borrow Request' ?></p>
        <h1><?= $is_bulk ? 'Bulk Borrow Request' : 'Borrow Request' ?></h1>
        <p class="ui-page-sub">
            <?= $is_bulk ? 'Complete the shared borrowing details for your ' . count($cart_items) . ' selected items.' : 'Complete the borrowing details for your selected equipment.' ?>
        </p>
    </div>

    <!-- 3-Step Guided Progress Stepper -->
    <div class="ui-mini-stepper" aria-label="Borrow progress">
        <span class="done"><?= ui_icon('check', 13) ?> 1. Select Item</span>
        <span class="sep">──</span>
        <span class="active">2. Borrow Details</span>
        <span class="sep">──</span>
        <span class="next">3. Approval &amp; Pick-up</span>
    </div>
</div>

<?= flash_render() ?>
<?php if ($error): ?>
    <div class="ui-callout red"><?= ui_icon('alert', 16) ?> <span><?= e($error) ?></span></div>
<?php endif; ?>

<?php if ($is_bulk): ?>
    <div class="ui-callout blue" style="align-items:center; justify-content:space-between; flex-wrap:wrap; margin-bottom:20px;">
        <span style="display:inline-flex; align-items:center; gap:8px;"><?= ui_icon('box', 16) ?> <span><strong>Combined Bulk Request:</strong> These <?= count($cart_items) ?> items will be submitted together under ONE loan ID for faster admin approval.</span></span>
        <span class="ui-pill blue" style="background:#1E6FD9; color:#fff; border-color:#1E6FD9;"><?= count($cart_items) ?> Items Selected</span>
    </div>
<?php endif; ?>

<form method="POST" id="loanForm" class="ui-borrow-grid" novalidate>

    <!-- ============ LEFT: SELECTED ITEM CARD(S) ============ -->
    <div>
        <?php foreach ($cart_items as $it):
            $photos    = item_photos((int)$it['id']);
            $available = (int)$it['available_qty'] > 0;
            $qty_value = max(1, (int)($_POST['qty'][$it['id']] ?? ($_SESSION['borrow_cart'][$it['id']] ?? 1)));
            $max_qty   = max(1, (int)$it['available_qty']);
        ?>
        <article class="ui-cart-card">
            <?php if (!$is_bulk): ?>
                <div class="ui-cart-photo" style="height:178px;">
                    <?= item_gallery_html($photos, $it['code'], $it['name']) ?>
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px; flex-wrap:wrap;">
                    <span class="ui-pill blue"><?= e(strtoupper($it['category'])) ?></span>
                    <?php if ($available): ?>
                        <span class="ui-pill green">● Available (<?= (int)$it['available_qty'] ?>/<?= (int)$it['total_qty'] ?>)</span>
                    <?php else: ?>
                        <span class="ui-pill red">● Out of Stock (0/<?= (int)$it['total_qty'] ?>)</span>
                    <?php endif; ?>
                </div>
                <h3 style="font-size:1.12rem; font-weight:800; color:#0F172A; margin:0 0 4px;"><?= e($it['name']) ?></h3>
                <p style="font-size:0.8rem; color:#64748B; margin:0 0 12px;">
                    <?= ui_icon('pin', 13) ?> Storage: <?= e($it['location'] ?: 'Not set') ?> &nbsp;·&nbsp; SKU: <?= e($it['code']) ?>
                </p>
            <?php else: ?>
                <div class="ui-cart-compact">
                    <div class="ui-cart-thumb"><?= item_photo_html($photos['front'] ?? null, $it['code'], $it['name']) ?></div>
                    <div style="min-width:0; flex:1;">
                        <div style="font-size:0.7rem; font-weight:800; color:#1D4ED8; letter-spacing:0.4px; margin-bottom:2px;">
                            <?= e(strtoupper($it['category'])) ?> · <?= $available ? 'Stock ' . (int)$it['available_qty'] . '/' . (int)$it['total_qty'] : 'Out of stock' ?>
                        </div>
                        <div style="font-size:0.96rem; font-weight:800; color:#0F172A; margin-bottom:2px;"><?= e($it['name']) ?></div>
                        <div style="font-size:0.78rem; color:#64748B;"><?= ui_icon('pin', 13) ?> <?= e($it['location'] ?: 'Not set') ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (item_clearance((int)$it['id'])['required']): ?>
                <div class="ui-callout amber" style="font-size:0.76rem; padding:10px 12px; margin-bottom:12px;">
                    <?= ui_icon('file', 15) ?> <span><strong>Permission form required:</strong> After submitting, the admin will guide you on uploading the signed permission form before pick-up.</span>
                </div>
            <?php endif; ?>

            <div class="ui-cart-footer">
                <div style="display:flex; align-items:center; gap:8px;">
                    <label for="qty<?= (int)$it['id'] ?>" style="font-size:0.76rem; font-weight:700; color:#475569; margin:0;">Qty</label>
                    <div class="ui-stepper">
                        <button type="button" onclick="stepQty(<?= (int)$it['id'] ?>, -1, <?= $max_qty ?>)" aria-label="Decrease quantity">−</button>
                        <input type="number" name="qty[<?= (int)$it['id'] ?>]" id="qty<?= (int)$it['id'] ?>" min="1" max="<?= $max_qty ?>" value="<?= $qty_value ?>" required>
                        <button type="button" onclick="stepQty(<?= (int)$it['id'] ?>, 1, <?= $max_qty ?>)" aria-label="Increase quantity">+</button>
                    </div>
                </div>
                <a href="?remove=<?= (int)$it['id'] ?>"
                   class="js-remove-item"
                   data-remove-id="<?= (int)$it['id'] ?>"
                   data-remove-name="<?= e($it['name']) ?>"
                   style="color:#DC2626; font-size:0.78rem; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"><?= ui_icon('trash', 14) ?> Remove</a>
            </div>
        </article>
        <?php endforeach; ?>

        <a href="student_catalog.php" class="ui-btn ui-btn-soft-blue" style="width:100%; border-style:dashed;">
            + Add Another Item (Bulk Loan)
        </a>
    </div>

    <!-- ============ RIGHT: LAYERED BORROWING DETAILS CARD ============ -->
    <div class="ui-card" style="margin-bottom:0;">
        <div class="ui-card-hdr" style="margin-bottom:6px;">
            <div>
                <h2 class="ui-card-title" style="font-size:1.15rem;"><?= $is_bulk ? 'Shared Borrowing Details (All ' . count($cart_items) . ' Items)' : 'Borrowing Details' ?></h2>
                <p class="ui-card-sub">Fill in the white input boxes below. An admin will verify before pick-up.</p>
            </div>
            <span class="ui-pill blue" id="durationBadge"><?= ui_icon('clock', 13) ?> Max loan: <?= $max_days ?> days</span>
        </div>

        <div class="ui-input-layer">
            <div class="ui-form-grid" style="margin-bottom:16px;">
                <div class="ui-field">
                    <label for="borrowDate">Borrow Date <span class="req">*</span></label>
                    <input type="date" name="borrow_date" id="borrowDate" class="ui-input"
                           min="<?= date('Y-m-d') ?>" value="<?= e($_POST['borrow_date'] ?? '') ?>" required>
                </div>
                <div class="ui-field">
                    <label for="returnDate">Return Date <span class="req">*</span> <span style="font-weight:500; color:#64748B;">(max <?= $max_days ?> days)</span></label>
                    <input type="date" name="return_date" id="returnDate" class="ui-input"
                           min="<?= date('Y-m-d') ?>" value="<?= e($_POST['return_date'] ?? '') ?>" required>
                </div>
            </div>

            <div class="ui-field" style="<?= $require_collateral ? '' : 'margin-bottom:0;' ?>">
                <label for="purpose">
                    <span>Purpose / Activity <span class="req">*</span></span>
                    <span class="ui-purpose-chips">
                        <button type="button" class="ui-purpose-chip" onclick="fillPurpose('Department seminar / presentation')">Seminar</button>
                        <button type="button" class="ui-purpose-chip" onclick="fillPurpose('Laboratory class practicum')">Lab Class</button>
                        <button type="button" class="ui-purpose-chip" onclick="fillPurpose('Campus student organization event')">Student Event</button>
                    </span>
                </label>
                <textarea name="purpose" id="purpose" class="ui-textarea" rows="3" required
                          placeholder="Briefly describe where and how you will use this equipment..."><?= e($_POST['purpose'] ?? '') ?></textarea>
            </div>

            <?php if ($require_collateral): ?>
            <div class="ui-field" style="margin-bottom:0;">
                <label>Collateral Type <span class="req">*</span> <span style="font-weight:500; color:#64748B;">(held temporarily during loan)</span></label>
                <div class="ui-collateral-grid">
                    <label class="ui-col-card <?= $selected_col === 'KTM' ? 'selected' : '' ?>" id="colCardKTM">
                        <input type="radio" name="collateral" value="KTM" <?= $selected_col === 'KTM' ? 'checked' : '' ?> onchange="syncColCards()">
                        <div>
                            <strong><?= ui_icon('id-card', 15) ?> KTM (Student Card)</strong>
                            <small>Recommended · Active campus ID</small>
                        </div>
                    </label>
                    <label class="ui-col-card <?= $selected_col === 'KTP' ? 'selected' : '' ?>" id="colCardKTP">
                        <input type="radio" name="collateral" value="KTP" <?= $selected_col === 'KTP' ? 'checked' : '' ?> onchange="syncColCards()">
                        <div>
                            <strong><?= ui_icon('id-card', 15) ?> KTP (National ID)</strong>
                            <small>Alternative valid ID card</small>
                        </div>
                    </label>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($require_collateral): ?>
            <div class="ui-callout blue">
                <?= ui_icon('info', 16) ?> <span>Your active Student ID Card (KTM/KTP) will be held safely by <strong><?= e($first_location ?: 'facilities') ?></strong> staff during the loan period and returned upon equipment inspection.</span>
            </div>

            <label class="check-row" style="margin-bottom:18px; padding:12px 14px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:10px; font-weight:600; font-size:0.84rem; color:#0F172A;">
                <input type="checkbox" name="agree" <?= !empty($_POST['agree']) ? 'checked' : '' ?>>
                I agree to have my Student ID Card (KTM/KTP) held as collateral and return the equipment on time. <span class="req">*</span>
            </label>
        <?php endif; ?>

        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
            <span id="draftStatus" style="font-size:0.76rem; color:#64748B; display:inline-flex; align-items:center; gap:5px; opacity:0; transition:opacity 0.2s;">
                <?= ui_icon('check', 13) ?> <span id="draftStatusText">Draft saved automatically</span>
            </span>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="student_catalog.php" class="ui-btn ui-btn-white">Cancel</a>
                <button type="submit" class="ui-btn ui-btn-yellow" style="padding:12px 28px;" <?= $any_unavailable ? 'disabled' : '' ?>>
                    <?= $is_bulk ? 'Submit Bulk Request (' . count($cart_items) . ' Items) →' : 'Submit Borrow Request →' ?>
                </button>
            </div>
        </div>

        <?php if ($any_unavailable): ?>
            <p class="field-hint" style="margin-top:10px; color:#DC2626;">One of the items is out of stock. Remove it from the request to continue.</p>
        <?php endif; ?>
    </div>
</form>

<!-- ============ REMOVE ITEM CONFIRMATION MODAL ============ -->
<div class="modal" id="removeItemModal" role="dialog" aria-modal="true" aria-labelledby="removeModalTitle">
    <div class="modal-content" style="max-width:430px;">
        <div class="modal-header">
            <h2 id="removeModalTitle" style="display:inline-flex; align-items:center; gap:8px; font-size:1.05rem;">
                <?= ui_icon('alert', 18) ?> Remove Item?
            </h2>
            <button type="button" class="close-btn" onclick="hideModal('removeItemModal')" aria-label="Close">×</button>
        </div>
        <p id="removeModalMsg" style="font-size:0.9rem; color:#334155; margin:0 0 18px; line-height:1.5;"></p>
        <div style="display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" class="ui-btn ui-btn-white ui-btn-sm" onclick="hideModal('removeItemModal')">Cancel</button>
            <button type="button" class="ui-btn ui-btn-soft-red ui-btn-sm" id="confirmRemoveBtn"><?= ui_icon('trash', 14) ?> Yes, Remove</button>
        </div>
    </div>
</div>

<script>
var MAX_DAYS  = <?= $max_days ?>;
var DRAFT_KEY = <?= json_encode('gotake_borrow_draft_' . (int)$_SESSION['user_id']) ?>;
var IS_POST   = <?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'true' : 'false' ?>;
var TODAY_ISO = <?= json_encode(date('Y-m-d')) ?>;
var CART_SIZE = <?= count($cart_items) ?>;

var borrowEl  = document.getElementById('borrowDate');
var returnEl  = document.getElementById('returnDate');
var purposeEl = document.getElementById('purpose');
var agreeEl   = document.querySelector('input[name="agree"]');
var badgeEl   = document.getElementById('durationBadge');
var draftEl   = document.getElementById('draftStatus');
var draftTxt  = document.getElementById('draftStatusText');
var draftTimer = null;

function toISO(d) { return d.toISOString().split('T')[0]; }

function syncReturnBounds(autoFillNextDay) {
    if (!borrowEl.value) {
        returnEl.min = TODAY_ISO;
        returnEl.removeAttribute('max');
        return;
    }
    var start = new Date(borrowEl.value + 'T00:00:00');
    returnEl.min = borrowEl.value;
    var latest = new Date(start);
    latest.setDate(latest.getDate() + MAX_DAYS);
    returnEl.max = toISO(latest);

    if (autoFillNextDay && !returnEl.value) {
        var next = new Date(start);
        next.setDate(next.getDate() + 1);
        returnEl.value = toISO(next);
    }
}

var ICO_CLOCK = <?= json_encode(ui_icon('clock', 13)) ?>;
var ICO_ALERT = <?= json_encode(ui_icon('alert', 13)) ?>;
var ICO_CHECK = <?= json_encode(ui_icon('check', 13)) ?>;

function updateDurationPill() {
    if (!borrowEl.value || !returnEl.value) {
        badgeEl.className = 'ui-pill blue';
        badgeEl.innerHTML = ICO_CLOCK + ' Max loan: ' + MAX_DAYS + ' days';
        return;
    }
    var diff = Math.round((new Date(returnEl.value) - new Date(borrowEl.value)) / 86400000);
    if (diff < 0) {
        badgeEl.className = 'ui-pill red';
        badgeEl.innerHTML = ICO_ALERT + ' Return before borrow date';
    } else if (diff > MAX_DAYS) {
        badgeEl.className = 'ui-pill red';
        badgeEl.innerHTML = ICO_ALERT + ' ' + diff + ' days (max ' + MAX_DAYS + ')';
    } else {
        badgeEl.className = 'ui-pill green';
        badgeEl.innerHTML = ICO_CHECK + ' ' + (diff === 0 ? 'Same day' : diff + ' day' + (diff === 1 ? '' : 's')) + ' (max ' + MAX_DAYS + ')';
    }
}

// ---- Auto-save & restore borrow form draft across item additions/removals ----
function readDraft() {
    try {
        var raw = sessionStorage.getItem(DRAFT_KEY);
        var parsed = raw ? JSON.parse(raw) : null;
        return (parsed && typeof parsed === 'object') ? parsed : {};
    } catch (e) { return {}; }
}

function showDraftNotice(msg) {
    if (!draftEl) return;
    if (draftTxt && msg) draftTxt.textContent = msg;
    draftEl.style.opacity = '1';
    clearTimeout(draftTimer);
    draftTimer = setTimeout(function () { draftEl.style.opacity = '0.55'; }, 1800);
}

function saveDraft(excludeItemId) {
    try {
        var prev = readDraft();
        var qtyMap = (prev.qty && typeof prev.qty === 'object') ? prev.qty : {};
        document.querySelectorAll('input[name^="qty["]').forEach(function (inp) {
            var m = inp.name.match(/^qty\[(\d+)\]$/);
            if (m) qtyMap[m[1]] = inp.value;
        });
        if (excludeItemId) delete qtyMap[String(excludeItemId)];

        var colChecked = document.querySelector('input[name="collateral"]:checked');
        var data = {
            borrow_date: borrowEl ? borrowEl.value : '',
            return_date: returnEl ? returnEl.value : '',
            purpose:     purposeEl ? purposeEl.value : '',
            collateral:  colChecked ? colChecked.value : (prev.collateral || 'KTM'),
            agree:       agreeEl ? !!agreeEl.checked : !!prev.agree,
            qty:         qtyMap
        };
        sessionStorage.setItem(DRAFT_KEY, JSON.stringify(data));
        showDraftNotice('Draft saved automatically');
    } catch (e) {}
}

function restoreDraft() {
    if (IS_POST) {
        syncReturnBounds(false);
        saveDraft();
        return;
    }
    var d = readDraft();
    var restoredAny = false;

    if (d.borrow_date && d.borrow_date >= TODAY_ISO && borrowEl && !borrowEl.value) {
        borrowEl.value = d.borrow_date;
        restoredAny = true;
    }
    syncReturnBounds(false);
    if (d.return_date && d.return_date >= TODAY_ISO && returnEl && !returnEl.value) {
        returnEl.value = d.return_date;
        restoredAny = true;
    }
    if (d.purpose && purposeEl && !purposeEl.value) {
        purposeEl.value = d.purpose;
        restoredAny = true;
    }
    if (d.collateral) {
        var radio = document.querySelector('input[name="collateral"][value="' + d.collateral + '"]');
        if (radio) {
            radio.checked = true;
            syncColCards(true);
        }
    }
    if (d.agree && agreeEl) {
        agreeEl.checked = true;
    }
    if (d.qty && typeof d.qty === 'object') {
        document.querySelectorAll('input[name^="qty["]').forEach(function (inp) {
            var m = inp.name.match(/^qty\[(\d+)\]$/);
            if (!m || d.qty[m[1]] === undefined) return;
            var v = parseInt(d.qty[m[1]], 10);
            var max = parseInt(inp.max || '1', 10);
            if (!isNaN(v) && v >= 1) {
                inp.value = Math.min(v, max);
                restoredAny = true;
            }
        });
    }
    if (restoredAny) showDraftNotice('Saved draft restored');
}

borrowEl.addEventListener('change', function () {
    syncReturnBounds(true);
    updateDurationPill();
    saveDraft();
});
returnEl.addEventListener('change', function () {
    updateDurationPill();
    saveDraft();
});
if (purposeEl) purposeEl.addEventListener('input', function () { saveDraft(); });
if (agreeEl)   agreeEl.addEventListener('change', function () { saveDraft(); });
document.querySelectorAll('input[name^="qty["]').forEach(function (inp) {
    inp.addEventListener('change', function () { saveDraft(); });
    inp.addEventListener('input',  function () { saveDraft(); });
});

function stepQty(id, delta, maxQty) {
    var el = document.getElementById('qty' + id);
    if (!el) return;
    var v = parseInt(el.value || '1', 10) + delta;
    if (v < 1) v = 1;
    if (v > maxQty) v = maxQty;
    el.value = v;
    saveDraft();
}

function fillPurpose(text) {
    var el = document.getElementById('purpose');
    if (el) { el.value = text; el.focus(); saveDraft(); }
}

function syncColCards(skipSave) {
    var ktm = document.getElementById('colCardKTM');
    var ktp = document.getElementById('colCardKTP');
    if (!ktm || !ktp) return;
    ktm.classList.toggle('selected', ktm.querySelector('input').checked);
    ktp.classList.toggle('selected', ktp.querySelector('input').checked);
    if (!skipSave) saveDraft();
}

// ---- Remove confirmation modal ----
var pendingRemoveHref = '';
var pendingRemoveId   = '';

document.querySelectorAll('.js-remove-item').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();
        pendingRemoveHref = link.getAttribute('href');
        pendingRemoveId   = link.getAttribute('data-remove-id') || '';
        var itemName      = link.getAttribute('data-remove-name') || 'this item';
        var msg = 'Are you sure you want to remove "' + itemName + '" from your borrow request?';
        if (CART_SIZE <= 1) {
            msg += ' This is the only item in your list, so you will return to the Item Catalog.';
        }
        document.getElementById('removeModalMsg').textContent = msg;
        showModal('removeItemModal');
    });
});

document.getElementById('confirmRemoveBtn').addEventListener('click', function () {
    if (!pendingRemoveHref) return;
    saveDraft(pendingRemoveId);
    window.location.href = pendingRemoveHref;
});

restoreDraft();
updateDurationPill();
</script>

<?php include 'includes/footer.php'; ?>
