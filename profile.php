<?php
/**
 * profile.php  —  MY PROFILE  (for BOTH students and admins)
 * ------------------------------------------------------------
 * Redesigned with Multi-Layer Depth & Transparent Read-Only Columns
 * so users immediately distinguish view-only data from editable inputs.
 * ------------------------------------------------------------
 */
$page_title = 'My Profile';
require_once 'includes/header.php';

$is_admin = ($role === 'admin');

// ---- Notification switches were submitted (students only) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$is_admin) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET notify_on_approved = ?, notify_before_due = ?, updated_at = now() WHERE id = ?");
        $stmt->bindValue(1, !empty($_POST['notify_on_approved']) ? 'true' : 'false');
        $stmt->bindValue(2, !empty($_POST['notify_before_due'])  ? 'true' : 'false');
        $stmt->bindValue(3, $_SESSION['user_id']);
        $stmt->execute();
        flash_set('success', 'Notification preferences saved.');
    } catch (Exception $e) {
        flash_set('danger', 'Could not save: ' . $e->getMessage());
    }
    header('Location: profile.php');
    exit;
}

$user = current_user($pdo);

// ---- Student metadata & profile completeness ----
$sub_line    = '';
$ktm_text    = 'Not Verified Yet';
$ktm_state   = 'amber';
$completeness = 100;
$missing_hints = [];

if (!$is_admin) {
    $parts = array_filter([
        $user['program'] ?? '',
        !empty($user['semester']) ? 'Semester ' . $user['semester'] : '',
    ]);
    $sub_line = implode(' · ', $parts);

    if (!empty($user['ktm_valid_until'])) {
        $valid_until = strtotime($user['ktm_valid_until']);
        if ($valid_until >= time()) {
            $ktm_text  = 'Active — valid until ' . date('Y', $valid_until);
            $ktm_state = 'green';
        } else {
            $ktm_text  = 'Expired on ' . date('d M Y', $valid_until);
            $ktm_state = 'red';
        }
    }

    $checks = [
        !empty($user['full_name']),
        !empty($user['email']),
        !empty($user['phone']),
        !empty($user['program']) || !empty($user['class_name']),
        !empty($user['ktm_valid_until']),
    ];
    $filled = count(array_filter($checks));
    $completeness = (int)round(($filled / count($checks)) * 100);
    if (empty($user['phone']))   $missing_hints[] = 'phone number';
    if (empty($user['program']) && empty($user['class_name'])) $missing_hints[] = 'major/class';
    if (empty($user['ktm_valid_until'])) $missing_hints[] = 'KTM status';
}

// ---- Admin summary stats (live from DB) ----
$admin_stats = ['reviewed' => 0, 'items' => 0, 'returned' => 0];
if ($is_admin) {
    try {
        $s1 = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE reviewed_by = ?");
        $s1->execute([$user['id']]);
        $admin_stats['reviewed'] = (int)$s1->fetchColumn();

        $admin_stats['items']    = (int)$pdo->query("SELECT COALESCE(SUM(total_qty), 0) FROM items WHERE is_active = TRUE")->fetchColumn();
        $admin_stats['returned'] = (int)$pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'returned'")->fetchColumn();
    } catch (Exception $e) {
        // Fallback silently if any query differs
    }
}

$id_value = $is_admin
    ? ($user['staff_id'] ?: ($user['username'] ?? '-'))
    : ($user['nim'] ?? '-');
?>

<?= flash_render() ?>

<?php if ($is_admin): ?>
<!-- ============================================================
     R4: ADMIN PROFILE ACCOUNT (Executive Banner + Transparent Columns)
     ============================================================ -->
<div class="ui-page-hdr">
    <div>
        <div class="ui-title-row">
            <h1>Profile Account</h1>
            <span class="ui-pill view"><?= ui_icon('eye', 13) ?> View Mode (Read-Only)</span>
        </div>
        <p class="ui-page-sub">Manage your administrator identity, department details, and security.</p>
    </div>
</div>

<div class="ui-admin-banner">
    <div class="ui-admin-banner-left">
        <div class="ui-avatar-ring gold" style="margin-bottom:0;"><?= e($initials) ?></div>
        <div>
            <div class="ui-admin-banner-tag"><?= ui_icon('shield', 13) ?> DEPARTMENT ADMINISTRATOR · VIEW MODE</div>
            <h2><?= e($user['full_name']) ?></h2>
            <p><?= e(($user['department'] ?? '') ?: 'Campus Facilities') ?> &nbsp;·&nbsp; Staff ID: <?= e($id_value) ?></p>
        </div>
    </div>
    <div class="ui-hdr-actions">
        <a href="profile_edit.php" class="ui-btn ui-btn-yellow"><?= ui_icon('edit', 15) ?> Edit Profile</a>
        <a href="change_password.php" class="ui-btn ui-btn-white" style="background:rgba(255,255,255,0.15); color:#fff; border-color:rgba(255,255,255,0.35);"><?= ui_icon('lock', 15) ?> Change Password</a>
    </div>
</div>

<div class="ui-kpi-grid">
    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Loans Reviewed by You</span>
            <span class="ui-kpi-icon blue"><?= ui_icon('clipboard', 16) ?></span>
        </div>
        <div class="ui-kpi-val blue"><?= $admin_stats['reviewed'] ?> Loans</div>
        <div class="ui-kpi-sub">Total requests verified under your account</div>
    </div>
    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Inventory Units Managed</span>
            <span class="ui-kpi-icon amber"><?= ui_icon('box', 16) ?></span>
        </div>
        <div class="ui-kpi-val"><?= $admin_stats['items'] ?> Units</div>
        <div class="ui-kpi-sub">Active equipment available in catalog</div>
    </div>
    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Completed Returns</span>
            <span class="ui-kpi-icon green"><?= ui_icon('check', 16) ?></span>
        </div>
        <div class="ui-kpi-val green"><?= $admin_stats['returned'] ?> Returned</div>
        <div class="ui-kpi-sub">Closed loans tracked in reports</div>
    </div>
</div>

<div class="ui-card">
    <div class="ui-card-hdr" style="margin-bottom:10px;">
        <div>
            <h3 class="ui-card-title">Staff &amp; Department Information</h3>
            <p class="ui-card-sub">Transparent read-only columns · Click Edit Profile above to modify</p>
        </div>
        <a href="profile_edit.php" style="color:#1E6FD9; font-weight:700; font-size:0.82rem; text-decoration:none; display:inline-flex; align-items:center; gap:5px;"><?= ui_icon('edit', 14) ?> Edit details →</a>
    </div>
    <hr class="ui-hairline" style="margin-top:8px;">

    <div class="ui-ro-grid">
        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('user', 13) ?> Full Name</div>
            <div class="ui-ro-value"><?= e($user['full_name']) ?></div>
        </div>
        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('id-card', 13) ?> Staff ID</div>
            <div class="ui-ro-value"><?= e($id_value) ?></div>
        </div>
        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('mail', 13) ?> Official Campus Email</div>
            <div class="ui-ro-value <?= empty($user['email']) ? 'empty' : '' ?>"><?= e($user['email'] ?? '') ?: 'Not set' ?></div>
        </div>
        <div class="ui-ro-col">
            <div class="ui-ro-label"><?= ui_icon('phone', 13) ?> Contact Phone</div>
            <div class="ui-ro-value <?= empty($user['phone']) ? 'empty' : '' ?>"><?= e($user['phone'] ?? '') ?: 'Not added yet' ?></div>
        </div>
        <div class="ui-ro-col full no-border">
            <div class="ui-ro-label" style="color:#1E6FD9;"><?= ui_icon('building', 13) ?> Assigned Department / Unit</div>
            <div class="ui-ro-value <?= empty($user['department']) ? 'empty' : '' ?>"><?= e($user['department'] ?? '') ?: 'Not assigned yet' ?></div>
        </div>
    </div>
</div>

<div style="display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
    <a href="logout.php" class="ui-btn ui-btn-soft-red"><?= ui_icon('logout', 15) ?> Log Out</a>
</div>

<?php else: ?>
<!-- ============================================================
     R1: STUDENT PROFILE HUB (Multi-Layer + Transparent Read-Only Columns)
     ============================================================ -->
<div class="ui-page-hdr">
    <div>
        <div class="ui-title-row">
            <h1>My Profile</h1>
            <span class="ui-pill view"><?= ui_icon('eye', 13) ?> View Mode (Read-Only)</span>
        </div>
        <p class="ui-page-sub">Transparent columns show your saved account data. Click Edit Profile to update any field.</p>
    </div>
    <div class="ui-hdr-actions">
        <a href="change_password.php" class="ui-btn ui-btn-white"><?= ui_icon('lock', 15) ?> Change Password</a>
        <a href="profile_edit.php" class="ui-btn ui-btn-yellow"><?= ui_icon('edit', 15) ?> Edit Profile</a>
    </div>
</div>

<div class="ui-profile-grid">
    <!-- LEFT: Layered Identity Card -->
    <aside class="ui-card ui-card-flush">
        <div class="ui-identity-cover"></div>
        <div class="ui-identity-body">
            <div class="ui-avatar-ring"><?= e($initials) ?></div>
            <h2 class="ui-identity-name"><?= e($user['full_name']) ?></h2>
            <p class="ui-identity-sub"><?= e($user['email'] ?? '') ?></p>
            <span class="ui-pill blue"><?= ui_icon('graduation', 13) ?> Active Student · NIM <?= e($id_value) ?></span>

            <div class="ui-complete-box <?= $completeness >= 100 ? 'done' : '' ?>">
                <div class="ui-complete-hdr">
                    <span>Profile Completeness</span>
                    <span><?= $completeness ?>%</span>
                </div>
                <div class="ui-progress-track">
                    <div class="ui-progress-fill" style="width:<?= $completeness ?>%;"></div>
                </div>
                <p class="ui-complete-hint">
                    <?php if ($completeness >= 100): ?>
                        Your student profile is complete and ready for fast approvals.
                    <?php else: ?>
                        Add your <?= e(implode(', ', $missing_hints)) ?> so loan approvals are faster.
                    <?php endif; ?>
                </p>
            </div>

            <div class="ui-subnav">
                <a href="profile.php" class="active"><span>Account Overview</span><span>●</span></a>
                <a href="profile_edit.php"><span>Edit Personal Details</span><span>›</span></a>
                <a href="change_password.php"><span>Password &amp; Security</span><span>›</span></a>
                <a href="logout.php" style="color:#DC2626;"><span>Log Out</span><span><?= ui_icon('logout', 14) ?></span></a>
            </div>
        </div>
    </aside>

    <!-- RIGHT: Account Info (Transparent Columns) + Notifications (Interactive Layer) -->
    <div>
        <div class="ui-card">
            <div class="ui-card-hdr" style="margin-bottom:10px;">
                <div>
                    <h3 class="ui-card-title">Account Information</h3>
                    <p class="ui-card-sub">Read-only profile details · No text input on this view</p>
                </div>
                <a href="profile_edit.php" style="color:#1E6FD9; font-weight:700; font-size:0.82rem; text-decoration:none; display:inline-flex; align-items:center; gap:5px;"><?= ui_icon('edit', 14) ?> Edit details →</a>
            </div>
            <hr class="ui-hairline" style="margin-top:8px;">

            <div class="ui-ro-grid">
                <div class="ui-ro-col">
                    <div class="ui-ro-label"><?= ui_icon('user', 13) ?> Full Name</div>
                    <div class="ui-ro-value"><?= e($user['full_name']) ?></div>
                </div>
                <div class="ui-ro-col">
                    <div class="ui-ro-label"><?= ui_icon('id-card', 13) ?> Student ID (NIM)</div>
                    <div class="ui-ro-value"><?= e($id_value) ?></div>
                </div>
                <div class="ui-ro-col">
                    <div class="ui-ro-label"><?= ui_icon('mail', 13) ?> Campus Email</div>
                    <div class="ui-ro-value <?= empty($user['email']) ? 'empty' : '' ?>"><?= e($user['email'] ?? '') ?: 'Not set' ?></div>
                </div>
                <div class="ui-ro-col">
                    <div class="ui-ro-label"><?= ui_icon('phone', 13) ?> Phone Number</div>
                    <div class="ui-ro-value">
                        <?php if (!empty($user['phone'])): ?>
                            <?= e($user['phone']) ?>
                        <?php else: ?>
                            <a href="profile_edit.php">+ Add phone number in Edit Profile</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="ui-ro-col no-border">
                    <div class="ui-ro-label"><?= ui_icon('graduation', 13) ?> Program / Major &amp; Class</div>
                    <?php $major_class = trim(($user['program'] ?? '') . (!empty($user['class_name']) ? ' · ' . $user['class_name'] : '') . (!empty($user['semester']) ? ' (Sem ' . $user['semester'] . ')' : '')); ?>
                    <div class="ui-ro-value <?= $major_class === '' ? 'empty' : '' ?>">
                        <?= $major_class !== '' ? e($major_class) : 'Not set yet' ?>
                    </div>
                </div>
                <div class="ui-ro-col no-border">
                    <div class="ui-ro-label"><?= ui_icon('id-card', 13) ?> Student ID Card (KTM) Status</div>
                    <div class="ui-ro-value">
                        <span class="ui-pill <?= e($ktm_state) ?>">
                            <?= $ktm_state === 'green' ? ui_icon('check', 13) : ui_icon('alert', 13) ?> <?= e($ktm_text) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" class="ui-card">
            <div class="ui-card-hdr" style="margin-bottom:8px;">
                <div>
                    <h3 class="ui-card-title">Email Notifications</h3>
                    <p class="ui-card-sub">Interactive preferences sent to <?= e($user['email'] ?? 'your email') ?></p>
                </div>
                <button type="submit" class="ui-btn ui-btn-blue ui-btn-sm">Save Preferences</button>
            </div>

            <div class="ui-input-layer ui-input-layer-tight" style="margin-bottom:0;">
                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Approval &amp; status alerts</div>
                        <p class="ui-toggle-desc">Email me when an admin approves, rejects, or updates my borrow request.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notify_on_approved" <?= ($user['notify_on_approved'] ?? true) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="ui-toggle-row">
                    <div>
                        <div class="ui-toggle-title">Return due-date reminder</div>
                        <p class="ui-toggle-desc">Email me a reminder before my scheduled return date to avoid late penalties.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notify_before_due" <?= ($user['notify_before_due'] ?? true) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
