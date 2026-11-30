<?php
/**
 * profile_edit.php  —  EDIT PROFILE  (for BOTH students and admins)
 * ------------------------------------------------------------
 * Redesigned with Layered Form Surface (#F1F5FC) + Crisp White
 * Editable Input Columns vs. Transparent Read-Only Locked ID Row.
 * ------------------------------------------------------------
 */
$page_title = 'Edit Profile';
$nav_active = 'profile.php';
require_once 'includes/header.php';

$user     = current_user($pdo);
$is_admin = ($role === 'admin');
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Please enter a valid email address.');

        $dup = $pdo->prepare("SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND id <> ?");
        $dup->execute([$email, $user['id']]);
        if ($dup->fetch()) throw new Exception('That email is already used by another account.');

        $name = trim($_POST['full_name'] ?? '');
        if ($name === '') throw new Exception('Name cannot be empty.');

        if ($is_admin) {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, department = ?, updated_at = now() WHERE id = ?");
            $stmt->execute([$name, $email, $phone, trim($_POST['department'] ?? ''), $user['id']]);
        } else {
            $semester = ($_POST['semester'] ?? '') !== '' ? (int)$_POST['semester'] : null;

            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, program = ?, class_name = ?, semester = ?, updated_at = now() WHERE id = ?");
            $stmt->execute([$name, $email, $phone, trim($_POST['program'] ?? ''), trim($_POST['class_name'] ?? ''), $semester, $user['id']]);
        }
        $_SESSION['full_name'] = $name;

        flash_set('success', 'Profile updated.');
        header('Location: profile.php');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
        $user = array_merge($user, $_POST);
    }
}

$id_label = $is_admin ? ($user['staff_id'] ?: ($user['username'] ?? '')) : ($user['nim'] ?? '');
?>

<div class="ui-page-hdr">
    <div>
        <p class="ui-crumb"><a href="profile.php">My Profile</a> &nbsp;›&nbsp; Edit Profile</p>
        <div class="ui-title-row">
            <h1>Edit Profile</h1>
            <span class="ui-pill edit"><?= ui_icon('edit', 13) ?> Editing Mode · White boxes are editable inputs</span>
        </div>
        <p class="ui-page-sub">Update your personal and <?= $is_admin ? 'department' : 'academic' ?> information below.</p>
    </div>
    <div class="ui-hdr-actions">
        <a href="profile.php" class="ui-btn ui-btn-white">← Back to Profile</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="ui-callout red"><?= ui_icon('alert', 16) ?> <span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="ui-profile-grid">
    <!-- LEFT: Layered Avatar & Visual Field Guide Card -->
    <aside class="ui-card ui-card-flush">
        <div class="ui-identity-cover" style="height:74px;"></div>
        <div class="ui-identity-body">
            <div class="ui-avatar-ring <?= $is_admin ? 'gold' : '' ?>"><?= e($initials) ?></div>
            <h2 class="ui-identity-name"><?= e($user['full_name']) ?></h2>
            <p class="ui-identity-sub"><?= $is_admin ? 'Staff ID: ' : 'NIM ' ?><?= e($id_label) ?> · <?= $is_admin ? 'Administrator' : 'Student' ?></p>

            <button type="button" class="ui-btn ui-btn-soft-blue" style="width:100%;" disabled title="Profile photos are not stored yet">
                <?= ui_icon('camera', 15) ?> Change Profile Photo
            </button>
            <p style="font-size:0.72rem; color:#94A3B8; margin:8px 0 0;">Avatar currently displays your account initials.</p>

            <div class="ui-field-guide">
                <div class="ui-field-guide-title">Field Guide</div>
                <div class="ui-field-guide-item">
                    <span class="ui-swatch-input"></span>
                    <span><strong>White bordered box</strong> = Editable input</span>
                </div>
                <div class="ui-field-guide-item">
                    <span class="ui-swatch-ro"></span>
                    <span><strong>Transparent row</strong> = Locked / Read-only</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- RIGHT: Layered Edit Form -->
    <form method="POST" class="ui-card" novalidate>
        <div class="ui-card-hdr" style="margin-bottom:10px;">
            <div>
                <h3 class="ui-card-title"><?= $is_admin ? 'Staff &amp; Department Details' : 'Personal &amp; Academic Details' ?></h3>
                <p class="ui-card-sub">Fill in the highlighted white boxes and click Save Changes.</p>
            </div>
            <span style="color:#EF4444; font-size:0.78rem; font-weight:700;">* Required inputs</span>
        </div>

        <!-- TRANSPARENT READ-ONLY LOCKED ID ROW -->
        <div class="ui-locked-row">
            <div>
                <div class="ui-ro-label" style="margin-bottom:3px;"><?= $is_admin ? 'STAFF ID · READ-ONLY' : 'STUDENT ID (NIM) · READ-ONLY' ?></div>
                <div class="ui-ro-value" style="font-size:1.05rem; color:#334155;"><?= e($id_label) ?></div>
            </div>
            <span class="ui-pill muted"><?= ui_icon('lock', 13) ?> Cannot be changed</span>
        </div>

        <!-- LAYER 2: Recessed Soft Tinted Form Layer so White Editable Inputs Pop! -->
        <div class="ui-input-layer">
            <div class="ui-form-grid" style="margin-bottom:16px;">
                <div class="ui-field">
                    <label for="full_name">Full Name <span class="req">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="ui-input" value="<?= e($user['full_name'] ?? '') ?>" required>
                </div>
                <div class="ui-field">
                    <label for="email">Email Address <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="ui-input" value="<?= e($user['email'] ?? '') ?>" required>
                </div>
            </div>

            <?php if ($is_admin): ?>
                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="phone">Contact Phone</label>
                        <input type="text" id="phone" name="phone" class="ui-input" value="<?= e($user['phone'] ?? '') ?>" placeholder="+62 812-xxxx-xxxx">
                    </div>
                    <div class="ui-field">
                        <label for="department">Department / Unit</label>
                        <input type="text" id="department" name="department" class="ui-input" value="<?= e($user['department'] ?? '') ?>" placeholder="e.g. Jurusan Teknologi Informasi">
                    </div>
                </div>
            <?php else: ?>
                <div class="ui-form-grid" style="margin-bottom:16px;">
                    <div class="ui-field">
                        <label for="phone">WhatsApp / Phone Number</label>
                        <input type="text" id="phone" name="phone" class="ui-input" value="<?= e($user['phone'] ?? '') ?>" placeholder="+62 812-xxxx-xxxx">
                    </div>
                    <div class="ui-field">
                        <label for="program">Program / Major (Jurusan)</label>
                        <input type="text" id="program" name="program" class="ui-input" value="<?= e($user['program'] ?? '') ?>" placeholder="e.g. Informatics Engineering (TI)">
                    </div>
                </div>

                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="class_name">Class</label>
                        <input type="text" id="class_name" name="class_name" class="ui-input" value="<?= e($user['class_name'] ?? '') ?>" placeholder="e.g. TI-2H">
                    </div>
                    <div class="ui-field">
                        <label for="semester">Semester</label>
                        <input type="number" id="semester" name="semester" class="ui-input" min="1" max="14" value="<?= e($user['semester'] ?? '') ?>" placeholder="1 - 14">
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div style="display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap;">
            <span style="font-size:0.78rem; color:#64748B;">Changes apply immediately to your profile and future loan receipts.</span>
            <div class="ui-hdr-actions">
                <a href="profile.php" class="ui-btn ui-btn-white">Cancel</a>
                <button type="submit" class="ui-btn ui-btn-yellow" style="padding-left:26px; padding-right:26px;">Save Changes</button>
            </div>
        </div>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
