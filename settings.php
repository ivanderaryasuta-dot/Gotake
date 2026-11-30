<?php
/**
 * settings.php  —  SYSTEM SETTINGS (R3 Redesign)
 * ------------------------------------------------------------
 * Categorized 2-Column Settings Workspace with Live Logo Preview,
 * Dropzone Upload, Interactive Duration Stepper, and Recessed
 * Input/Toggle Layers. Preserves 100% of existing POST logic.
 * ------------------------------------------------------------
 */
$page_title = 'Settings';
require_once 'includes/header.php';
require_role('admin');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $site_name = trim($_POST['site_name'] ?? '');
        $max_days  = (int)($_POST['max_loan_days'] ?? 0);

        if ($site_name === '')              throw new Exception('Site name cannot be empty.');
        if ($max_days < 1 || $max_days > 60) throw new Exception('Maximum loan duration must be between 1 and 60 days.');

        // ---- Logo upload (optional) ----
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'svg', 'jpg', 'jpeg', 'webp'])) throw new Exception('Logo must be .png, .svg, .jpg or .webp');
            if ($_FILES['logo']['size'] > 2 * 1024 * 1024)               throw new Exception('Logo must be smaller than 2 MB.');

            $dir = __DIR__ . '/uploads/branding';
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new Exception('Could not create the uploads/branding folder.');

            foreach (['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif'] as $old_ext) {
                $old = $dir . '/logo.' . $old_ext;
                if (is_file($old)) unlink($old);
            }
            if (!move_uploaded_file($_FILES['logo']['tmp_name'], $dir . '/logo.' . $ext)) {
                throw new Exception('Could not save the logo. Is the uploads folder writable?');
            }
        }

        set_setting($pdo, 'site_name',             $site_name);
        set_setting($pdo, 'max_loan_days',         (string)$max_days);
        set_setting($pdo, 'require_collateral',    !empty($_POST['require_collateral'])   ? 'true' : 'false');
        set_setting($pdo, 'notify_admin_new_req',  !empty($_POST['notify_admin_new_req']) ? 'true' : 'false');
        set_setting($pdo, 'notify_admin_overdue',  !empty($_POST['notify_admin_overdue']) ? 'true' : 'false');

        $success = 'Settings saved successfully.';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$cfg = [
    'site_name'            => get_setting($pdo, 'site_name', 'GoTake - Campus Loan System'),
    'require_collateral'   => setting_bool($pdo, 'require_collateral', true),
    'max_loan_days'        => (int)get_setting($pdo, 'max_loan_days', 3),
    'notify_admin_new_req' => setting_bool($pdo, 'notify_admin_new_req', true),
    'notify_admin_overdue' => setting_bool($pdo, 'notify_admin_overdue', false),
];
?>

<div class="ui-page-hdr">
    <div>
        <h1>System Settings</h1>
        <p class="ui-page-sub">Configure platform branding, loan duration limits, collateral rules, and admin email alerts.</p>
    </div>
    <span class="ui-pill green"><?= ui_icon('check', 13) ?> All settings synced</span>
</div>

<?php if ($error):   ?><div class="ui-callout red"><?= ui_icon('alert', 16) ?> <span><?= e($error) ?></span></div><?php endif; ?>
<?php if ($success): ?><div class="ui-callout green"><?= ui_icon('check-circle', 16) ?> <span><?= e($success) ?></span></div><?php endif; ?>

<div class="ui-settings-grid">
    <!-- LEFT: Section Quick Navigation -->
    <aside class="ui-card" style="padding:14px; position:sticky; top:92px;">
        <div class="ui-subnav" style="background:transparent; border:none; padding:0;">
            <a href="#sec-general" class="active"><span><?= ui_icon('palette', 15) ?> General &amp; Branding</span><span>›</span></a>
            <a href="#sec-policy"><span><?= ui_icon('shield', 15) ?> Loan &amp; Collateral Policy</span><span>›</span></a>
            <a href="#sec-notif"><span><?= ui_icon('bell', 15) ?> Email Notifications</span><span>›</span></a>
        </div>
    </aside>

    <!-- RIGHT: Categorized Settings Form -->
    <form method="POST" enctype="multipart/form-data">
        <!-- 1. GENERAL & BRANDING -->
        <section class="ui-card" id="sec-general">
            <div class="ui-card-hdr" style="margin-bottom:8px;">
                <div>
                    <h3 class="ui-card-title">General &amp; Branding</h3>
                    <p class="ui-card-sub">Platform title and topbar header logo shown across every page</p>
                </div>
            </div>

            <div class="ui-input-layer" style="margin-bottom:0;">
                <div class="ui-field">
                    <label for="site_name">Platform Name <span class="req">*</span></label>
                    <input type="text" id="site_name" name="site_name" class="ui-input" value="<?= e($cfg['site_name']) ?>" required>
                </div>

                <div class="ui-field" style="margin-bottom:0;">
                    <label>Site Logo</label>
                    <div class="ui-logo-row">
                        <div class="ui-logo-preview">
                            <?= img_slot('logo', '', 'Current GoTake logo') ?>
                            <span>ACTIVE HEADER LOGO</span>
                        </div>
                        <label class="ui-dropzone" for="logoInput">
                            <span class="ui-dropzone-title" id="logoFileLabel"><?= ui_icon('cloud-upload', 16) ?> Click to upload or choose new logo</span>
                            <span class="ui-dropzone-sub">SVG, PNG, JPG or WEBP · Recommended transparent background (Max 2 MB)</span>
                            <input type="file" id="logoInput" name="logo" accept=".svg,.png,.jpg,.jpeg,.webp">
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. LOAN & COLLATERAL POLICY -->
        <section class="ui-card" id="sec-policy">
            <div class="ui-card-hdr" style="margin-bottom:8px;">
                <div>
                    <h3 class="ui-card-title">Loan &amp; Collateral Policy</h3>
                    <p class="ui-card-sub">Rules enforced automatically on every student borrow request</p>
                </div>
            </div>

            <div class="ui-input-layer ui-input-layer-tight" style="margin-bottom:0;">
                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Require KTM or KTP as collateral</div>
                        <p class="ui-toggle-desc">Students must agree to leave their active Student ID (KTM) or KTP with staff during the loan period.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="require_collateral" <?= $cfg['require_collateral'] ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Maximum loan duration</div>
                        <p class="ui-toggle-desc">Limits how many days (1–60) a student can borrow equipment in a single request.</p>
                    </div>
                    <div class="ui-stepper">
                        <button type="button" onclick="stepDays(-1)" aria-label="Decrease days">−</button>
                        <input type="number" id="max_loan_days" name="max_loan_days" min="1" max="60" value="<?= (int)$cfg['max_loan_days'] ?>">
                        <span class="ui-stepper-unit">days</span>
                        <button type="button" onclick="stepDays(1)" aria-label="Increase days">+</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. EMAIL NOTIFICATIONS -->
        <section class="ui-card" id="sec-notif">
            <div class="ui-card-hdr" style="margin-bottom:8px;">
                <div>
                    <h3 class="ui-card-title">Email Notifications</h3>
                    <p class="ui-card-sub">Automated alerts for department administrators</p>
                </div>
            </div>

            <div class="ui-input-layer ui-input-layer-tight" style="margin-bottom:0;">
                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Email alert on new borrow request</div>
                        <p class="ui-toggle-desc">Notify department admins immediately when a student submits a new loan request.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notify_admin_new_req" <?= $cfg['notify_admin_new_req'] ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Email alert on overdue return</div>
                        <p class="ui-toggle-desc">Send automated reminders when an active loan passes its scheduled return date.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notify_admin_overdue" <?= $cfg['notify_admin_overdue'] ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </section>

        <!-- BOTTOM ACTION BAR -->
        <div style="display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap; margin-top:4px;">
            <a href="index.php" class="ui-btn ui-btn-white">Discard Changes</a>
            <button type="submit" class="ui-btn ui-btn-yellow" style="padding-left:26px; padding-right:26px;">Save Settings</button>
        </div>
    </form>
</div>

<script>
function stepDays(delta) {
    var el = document.getElementById('max_loan_days');
    var v  = parseInt(el.value || '3', 10) + delta;
    if (v < 1) v = 1;
    if (v > 60) v = 60;
    el.value = v;
}
document.getElementById('logoInput').addEventListener('change', function () {
    var lbl = document.getElementById('logoFileLabel');
    if (this.files && this.files.length) {
        lbl.innerHTML = <?= json_encode(ui_icon('check', 15)) ?> + ' Selected: ';
        lbl.appendChild(document.createTextNode(this.files[0].name));
        lbl.style.color = '#15803D';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
