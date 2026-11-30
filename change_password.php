<?php
/**
 * change_password.php  —  CHANGE PASSWORD  (for BOTH students and admins)
 * ------------------------------------------------------------
 * Redesigned with Live Password Requirements Checklist, 4-Segment
 * Strength Meter, Show/Hide toggles, and Recessed Input Layer.
 * ------------------------------------------------------------
 */
$page_title = 'Change Password';
$nav_active = 'profile.php';
require_once 'includes/header.php';

$user     = current_user($pdo);
$is_admin = ($role === 'admin');
$errors   = ['current' => '', 'new' => '', 'confirm' => '', 'general' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!verify_password($current, (string)$user['password_hash'])) $errors['current'] = 'Current password is incorrect.';
    if (strlen($new) < 8)                                           $errors['new']     = 'New password must be at least 8 characters.';
    if ($confirm !== $new)                                          $errors['confirm'] = 'Confirm Password is different.';

    if (!array_filter($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = now() WHERE id = ?");
            $stmt->execute([hash_new_password($new), $user['id']]);
            flash_set('success', 'Your password has been updated.');
            header('Location: profile.php');
            exit;
        } catch (Exception $e) {
            $errors['general'] = 'Could not update the password: ' . $e->getMessage();
        }
    }
}

$id_label = $is_admin ? ($user['staff_id'] ?: ($user['username'] ?? '')) : ($user['nim'] ?? '');
?>

<div class="ui-page-hdr">
    <div>
        <p class="ui-crumb"><a href="profile.php">My Profile</a> &nbsp;›&nbsp; Password &amp; Security</p>
        <div class="ui-title-row">
            <h1>Change Password</h1>
            <span class="ui-pill edit"><?= ui_icon('lock', 13) ?> Security Update</span>
        </div>
        <p class="ui-page-sub">Keep your campus account secure by updating your password regularly.</p>
    </div>
    <div class="ui-hdr-actions">
        <a href="profile.php" class="ui-btn ui-btn-white">← Back to Profile</a>
    </div>
</div>

<?php if ($errors['general']): ?>
    <div class="ui-callout red"><?= ui_icon('alert', 16) ?> <span><?= e($errors['general']) ?></span></div>
<?php endif; ?>

<div class="ui-profile-grid">
    <!-- LEFT: Live Password Requirements Checklist -->
    <aside class="ui-card">
        <div class="ui-kpi-icon blue" style="width:46px; height:46px; border-radius:12px; margin-bottom:12px;"><?= ui_icon('shield', 22) ?></div>
        <h3 class="ui-card-title" style="margin-bottom:4px;">Password Requirements</h3>
        <p class="ui-card-sub" style="margin-bottom:16px;">Create a strong password meeting these guidelines:</p>

        <div class="ui-pw-rule" id="ruleLen"><span class="ico">○</span> At least 8 characters long</div>
        <div class="ui-pw-rule" id="ruleCase"><span class="ico">○</span> Uppercase &amp; lowercase letters</div>
        <div class="ui-pw-rule" id="ruleNum"><span class="ico">○</span> Includes a number or symbol</div>
        <div class="ui-pw-rule" id="ruleDiff"><span class="ico">○</span> Different from current password</div>
    </aside>

    <!-- RIGHT: Layered Password Form -->
    <form method="POST" class="ui-card" novalidate autocomplete="off">
        <!-- TRANSPARENT READ-ONLY ACCOUNT CONTEXT -->
        <div class="ui-locked-row">
            <div>
                <div class="ui-ro-label" style="margin-bottom:3px;">ACCOUNT (READ-ONLY)</div>
                <div class="ui-ro-value"><?= e($user['full_name']) ?> &nbsp;·&nbsp; <?= $is_admin ? 'Staff ID ' : 'NIM ' ?><?= e($id_label) ?></div>
            </div>
            <span class="ui-pill muted"><?= ui_icon('lock', 13) ?> Verified Session</span>
        </div>

        <!-- LAYER 2: Soft Tinted Input Layer -->
        <div class="ui-input-layer">
            <div class="ui-field">
                <label for="current_password">Current Password <span class="req">*</span></label>
                <div class="ui-pw-wrap">
                    <input type="password" id="current_password" name="current_password" class="ui-input <?= $errors['current'] ? 'has-error' : '' ?>" autocomplete="current-password" placeholder="Enter your current password">
                    <button type="button" class="ui-pw-toggle" onclick="togglePw('current_password', this)">Show</button>
                </div>
                <?php if ($errors['current']): ?><div class="field-error"><?= e($errors['current']) ?></div><?php endif; ?>
            </div>

            <div class="ui-field">
                <label for="new_password">New Password <span class="req">*</span></label>
                <div class="ui-pw-wrap">
                    <input type="password" id="new_password" name="new_password" class="ui-input <?= $errors['new'] ? 'has-error' : '' ?>" autocomplete="new-password" placeholder="At least 8 characters">
                    <button type="button" class="ui-pw-toggle" onclick="togglePw('new_password', this)">Show</button>
                </div>
                <div class="ui-strength-row">
                    <div class="ui-strength-bars">
                        <div class="ui-strength-seg" id="seg1"></div>
                        <div class="ui-strength-seg" id="seg2"></div>
                        <div class="ui-strength-seg" id="seg3"></div>
                        <div class="ui-strength-seg" id="seg4"></div>
                    </div>
                    <span class="ui-strength-label" id="strengthLbl">—</span>
                </div>
                <?php if ($errors['new']): ?><div class="field-error"><?= e($errors['new']) ?></div><?php endif; ?>
            </div>

            <div class="ui-field" style="margin-bottom:0;">
                <label for="confirm_password">
                    <span>Confirm New Password <span class="req">*</span></span>
                    <span id="matchHint" style="font-size:0.74rem; font-weight:700;"></span>
                </label>
                <div class="ui-pw-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" class="ui-input <?= $errors['confirm'] ? 'has-error' : '' ?>" autocomplete="new-password" placeholder="Re-enter your new password">
                    <button type="button" class="ui-pw-toggle" onclick="togglePw('confirm_password', this)">Show</button>
                </div>
                <?php if ($errors['confirm']): ?><div class="field-error"><?= e($errors['confirm']) ?></div><?php endif; ?>
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
            <a href="profile.php" class="ui-btn ui-btn-white">Cancel</a>
            <button type="submit" class="ui-btn ui-btn-yellow" style="padding-left:26px; padding-right:26px;">Update Password</button>
        </div>
    </form>
</div>

<script>
function togglePw(id, btn) {
    var el = document.getElementById(id);
    if (!el) return;
    if (el.type === 'password') { el.type = 'text'; btn.textContent = 'Hide'; }
    else { el.type = 'password'; btn.textContent = 'Show'; }
}

(function () {
    var curEl = document.getElementById('current_password');
    var newEl = document.getElementById('new_password');
    var cfmEl = document.getElementById('confirm_password');
    var segs  = [document.getElementById('seg1'), document.getElementById('seg2'), document.getElementById('seg3'), document.getElementById('seg4')];
    var lbl   = document.getElementById('strengthLbl');
    var match = document.getElementById('matchHint');

    function setRule(id, ok) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('pass', ok);
        el.querySelector('.ico').textContent = ok ? '✓' : '○';
    }

    function evaluate() {
        var v = newEl.value;
        var c = curEl.value;
        var rLen  = v.length >= 8;
        var rCase = /[a-z]/.test(v) && /[A-Z]/.test(v);
        var rNum  = /[0-9!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(v);
        var rDiff = v.length > 0 && v !== c;

        setRule('ruleLen', rLen);
        setRule('ruleCase', rCase);
        setRule('ruleNum', rNum);
        setRule('ruleDiff', rDiff);

        var score = (rLen ? 1 : 0) + (rCase ? 1 : 0) + (rNum ? 1 : 0) + (v.length >= 12 ? 1 : 0);
        var colors = ['#E2E8F0', '#EF4444', '#F59E0B', '#22C55E', '#16A34A'];
        var names  = ['—', 'Weak', 'Fair', 'Strong', 'Very Strong'];
        segs.forEach(function (s, i) { s.style.background = (v && i < score) ? colors[score] : '#CBD5E1'; });
        lbl.textContent = v ? names[score] : '—';
        lbl.style.color = v ? colors[score] : '#64748B';

        if (!cfmEl.value) {
            match.textContent = '';
            cfmEl.classList.remove('is-valid');
        } else if (cfmEl.value === v) {
            match.textContent = '✓ Passwords match';
            match.style.color = '#15803D';
            cfmEl.classList.add('is-valid');
        } else {
            match.textContent = '✕ Does not match';
            match.style.color = '#DC2626';
            cfmEl.classList.remove('is-valid');
        }
    }
    curEl.addEventListener('input', evaluate);
    newEl.addEventListener('input', evaluate);
    cfmEl.addEventListener('input', evaluate);
})();
</script>

<?php include 'includes/footer.php'; ?>
