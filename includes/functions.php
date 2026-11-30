<?php
/**
 * includes/functions.php  —  SMALL HELPER FUNCTIONS ("the toolbox")
 * ------------------------------------------------------------
 * WHAT THIS FILE DOES
 *   Holds little functions that many pages need, so we write them
 *   ONCE here instead of copy-pasting them into every page.
 *   It is loaded automatically by includes/header.php (and by the
 *   login / register / API files that need it).
 *
 * NEW IN THIS VERSION
 *   Your old version had no shared helpers. Everything here is new,
 *   but it does not change how your database or API works.
 * ------------------------------------------------------------
 */

/* ============================================================
   1. SAFE OUTPUT
   ============================================================ */

/**
 * e()  =  "escape".
 * Any text that comes from a user or the database MUST pass through
 * this before being printed in HTML. It turns characters like < and >
 * into harmless text, which stops "XSS" attacks (someone typing
 * <script> into a form field).
 *
 * Usage in a page:   <?= e($row['full_name']) ?>
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ============================================================
   2. IMAGE SLOTS  (this is where YOUR images go)
   ============================================================ */

/**
 * img_slot()  —  shows an image if the file exists, otherwise a BLANK box.
 *
 * You asked for every image to be left blank so you can add them yourself.
 * So all images in the site are printed with this function:
 *
 *   - If you drop a file into  assets/img/  with the right name,
 *     it appears automatically (no code change needed).
 *   - If the file is missing, a blank dashed box is shown instead.
 *
 * $base  = file name WITHOUT the extension, for example 'logo'.
 *          Allowed extensions: png, jpg, jpeg, webp, svg, gif
 * $class = extra CSS class(es) to control the size/shape.
 * $alt   = text for screen readers.
 *
 * Example:  img_slot('logo', 'brand-logo', 'GoTake')
 *           -> looks for assets/img/logo.png (or .jpg, .svg ...)
 */
function img_slot(string $base, string $class = '', string $alt = ''): string
{
    // Keep only safe characters so nobody can sneak in "../" tricks.
    $base = preg_replace('/[^A-Za-z0-9_\-\/]/', '', $base);

    // WHERE IMAGES LIVE (two folders, two jobs):
    //   uploads/branding/  = images CHANGED from the website (e.g. admin uploads a new logo in Settings)
    //   assets/img/        = STATIC images that ship with the site and never change (default logo, banner, placeholder)
    // The changed copy in uploads/ wins; if there is none, the static one is used.
    $folders = ['uploads/branding/', 'assets/img/'];

    foreach ($folders as $folder) {
        foreach (['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif'] as $ext) {
            $relative = $folder . $base . '.' . $ext;
            if (is_file(__DIR__ . '/../' . $relative)) {
                // filemtime makes the browser reload the picture after it was replaced
                return '<img src="' . e($relative) . '?v=' . filemtime(__DIR__ . '/../' . $relative)
                     . '" alt="' . e($alt) . '" class="' . e($class) . '">';
            }
        }
    }

    // File not found -> blank placeholder. Hover over it to see the file name it wants.
    return '<div class="img-placeholder ' . e($class) . '" '
         . 'title="Put your image here: assets/img/' . e($base) . '.png"></div>';
}

/**
 * item_placeholder_html()  —  the picture shown for an item that has NO uploaded photo yet.
 * It is a STATIC file (assets/img/item-placeholder.svg). Real item photos are only
 * ever read from uploads/items/<item id>/ (one place, no second folder to keep in sync).
 */
function item_placeholder_html(string $name = ''): string
{
    return '<img src="assets/img/item-placeholder.svg" alt="' . e($name ?: 'No photo yet') . '" class="item-placeholder">';
}

/* ============================================================
   3. PASSWORDS
   ============================================================ */

/**
 * hash_new_password()  —  turns a password into a scrambled "hash".
 * We store the hash in the database, never the real password.
 */
function hash_new_password(string $plain): string
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

/**
 * verify_password()  —  checks a typed password against what is stored.
 *
 * Your OLD version saved passwords as plain text and compared them
 * directly. To keep your existing accounts working, this function
 * accepts BOTH:
 *   - a real hash (starts with $2y$ ...)  -> checked with password_verify()
 *   - an old plain-text password          -> compared directly
 * New accounts (register / admin-created / password reset) always
 * get a real hash.
 */
function verify_password(string $typed, string $stored): bool
{
    if (is_hashed($stored)) {
        return password_verify($typed, $stored);
    }
    return hash_equals($stored, $typed);   // legacy plain-text comparison
}

/**
 * is_hashed()  —  does this stored value LOOK like a real password hash?
 * bcrypt hashes start with $2y$ (PHP) or $2a$ / $2b$ (other tools);
 * argon2 hashes start with $argon2.
 */
function is_hashed(string $stored): bool
{
    return (bool)preg_match('/^\$(2[abxy]|argon2)/', $stored);
}

/* ============================================================
   4. SETTINGS TABLE (key / value pairs)
   ============================================================ */

/**
 * get_setting()  —  reads one value from the `settings` table.
 * Returns $default if the key (or the table) does not exist,
 * so a missing setting never crashes the page.
 */
function get_setting(PDO $pdo, string $key, $default = null)
{
    try {
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return ($value === false || $value === null) ? $default : $value;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * set_setting()  —  saves one value into the `settings` table.
 * "UPSERT": inserts the key, or updates it if it already exists.
 */
function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO settings (key, value) VALUES (?, ?)
         ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value, updated_at = now()"
    );
    $stmt->execute([$key, $value]);
}

/**
 * setting_bool()  —  reads a yes/no setting.
 * Your database stores yes/no settings as the TEXT 'true' or 'false'
 * (see the seed data in gotake_schema.sql), so we compare with that.
 * ('1' and 'yes' are accepted too, just in case.)
 */
function setting_bool(PDO $pdo, string $key, bool $default = false): bool
{
    $value = get_setting($pdo, $key, $default ? 'true' : 'false');
    return in_array(strtolower((string)$value), ['true', '1', 'yes', 'on'], true);
}

/* ============================================================
   5. LOGIN / ROLE CHECKS
   ============================================================ */

/**
 * require_role()  —  "only admins (or only students) may see this page".
 * If the logged-in user has the wrong role, send them to THEIR OWN
 * dashboard instead.
 */
function require_role(string $role): void
{
    $current = $_SESSION['role'] ?? '';
    if ($current !== $role) {
        header('Location: ' . ($current === 'admin' ? 'index.php' : 'student_dashboard.php'));
        exit;
    }
}

/**
 * current_user()  —  loads the full database row of the logged-in user.
 * Used by the profile pages.
 */
function current_user(PDO $pdo): array
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: [];
}

/* ============================================================
   6. SMALL DISPLAY HELPERS
   ============================================================ */

/**
 * initials()  —  "Abu Dzar Gifari" -> "AD"   (used for the round avatar)
 */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first  = isset($parts[0]) ? substr($parts[0], 0, 1) : '';
    $second = isset($parts[1]) ? substr($parts[1], 0, 1) : '';
    return strtoupper($first . $second);
}

/**
 * status_badge()  —  prints the coloured pill for a loan status.
 * The database says "requested"; the design says "Pending", so we
 * translate it here. (Loan statuses in your database: requested, approved,
 * rejected, borrowed, returned. "overdue" is calculated by the view.) The CSS class (e.g. .badge.approved) gives the colour.
 */
function status_badge(string $status): string
{
    $class  = strtolower($status);
    $labels = ['requested' => 'Pending'];
    $label  = $labels[$class] ?? ucwords(str_replace('_', ' ', $class));
    return '<span class="badge ' . e($class) . '">' . e($label) . '</span>';
}

/**
 * format_date()  —  "2026-09-17" -> "17 Sep 2026"  (the format used in the design)
 */
function format_date($date, string $format = 'd M Y'): string
{
    if (empty($date)) return '—';
    return date($format, strtotime($date));
}

/* ============================================================
   7. FLASH MESSAGES  (a message that shows ONCE after a redirect)
   ============================================================ */

/**
 * flash_set()   saves a message in the session.
 * flash_render() prints it (and deletes it so it only shows once).
 * $type = 'success' | 'danger' | 'info'  (matches the .alert-* CSS classes)
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) return '';
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);   // show only once

    if (!USE_BOOTSTRAP) {
        return '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
    }

    // Bootstrap TOAST in the top-right corner (it fades away by itself; errors stay a bit longer)
    $style = ['success' => 'text-bg-success', 'danger' => 'text-bg-danger', 'info' => 'text-bg-primary'];
    $cls   = $style[$flash['type']] ?? 'text-bg-primary';
    $delay = $flash['type'] === 'danger' ? 9000 : 6000;
    return '<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:3000;">'
         . '<div class="toast gt-flash align-items-center border-0 ' . $cls . '" role="alert" aria-live="assertive" aria-atomic="true" data-gt-show data-bs-delay="' . $delay . '">'
         . '<div class="d-flex"><div class="toast-body">' . e($flash['msg']) . '</div>'
         . '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>'
         . '</div></div></div>';
}

/* ============================================================
   8. PAGINATION  ( [1] [2] [3] buttons under tables )
   ============================================================ */

/**
 * render_pagination()
 * $page         = the page we are on now
 * $total_pages  = how many pages exist
 * $params       = other URL parameters to keep (search text, filters ...)
 */
function render_pagination(int $page, int $total_pages, array $params = []): string
{
    if ($total_pages <= 1) return '';

    $html = '<div class="pagination">';
    for ($i = 1; $i <= $total_pages; $i++) {
        $query = http_build_query(array_merge($params, ['page' => $i]));
        $html .= '<a href="?' . e($query) . '" class="' . ($i === $page ? 'active' : '') . '">' . $i . '</a>';
    }
    return $html . '</div>';
}

/* ============================================================
   9. JSON ANSWERS FOR THE api/ FILES
   ============================================================ */

/**
 * json_out()  —  sends a JSON answer to the browser and stops.
 * The JavaScript on the page reads {success: true/false, error: "..."}.
 */
function json_out(array $data): void
{
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * api_require_admin()  —  used at the top of admin-only api/ files.
 * Stops with an "Unauthorized" JSON answer if the caller is not a logged-in admin.
 */
function api_require_admin(): void
{
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        json_out(['success' => false, 'error' => 'Unauthorized.']);
    }
}

/* ============================================================
   10. PHOTOS  (item photos + pick-up / return evidence photos)  — NEW in v3
   ============================================================ */

/**
 * The sides that can be photographed, and which of them are REQUIRED.
 * Required sides are shown with a red * in the forms. To change the rule
 * (for example make "top" required too), edit PHOTO_REQUIRED here only.
 */
const PHOTO_SIDES    = ['front' => 'Front', 'back' => 'Back', 'left' => 'Left', 'right' => 'Right', 'top' => 'Top'];
const PHOTO_REQUIRED = ['front', 'back', 'left', 'right'];

/**
 * save_photo()  —  safely stores ONE uploaded photo and returns its path.
 *
 * $file     = the entry from $_FILES (for example $_FILES['photo'])
 * $subdir   = folder inside /uploads, e.g. 'loans/12'
 * $basename = start of the file name, e.g. 'pickup_5_front'
 *
 * Safety checks (never trust what the browser says):
 *   - the upload really succeeded and is smaller than 5 MB
 *   - the file CONTENT is a JPG, PNG or WEBP picture (checked with finfo,
 *     not just the file name ending)
 *   - the final file name is generated by us, so nobody can upload "x.php"
 * Throws an Exception with a readable message if anything is wrong.
 */
function save_photo(array $file, string $subdir, string $basename): string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new Exception('Photo is bigger than the server limit. Raise upload_max_filesize and post_max_size in php.ini (or use a smaller photo).');
    }
    if ($error !== UPLOAD_ERR_OK) throw new Exception('Please choose a photo to upload.');
    if ($file['size'] > 5 * 1024 * 1024) throw new Exception('Photo must be smaller than 5 MB.');

    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new Exception('Only JPG, PNG or WEBP photos are allowed.');

    $subdir = preg_replace('/[^A-Za-z0-9_\-\/]/', '', $subdir);
    $dir    = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new Exception('Could not create the uploads folder.');

    // time() in the name makes a replaced photo get a NEW address, so the browser never shows the old picture
    $name = preg_replace('/[^A-Za-z0-9_\-]/', '', $basename) . '_' . time() . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new Exception('Could not save the photo. Is the uploads folder writable?');
    }
    return 'uploads/' . $subdir . '/' . $name;
}

/**
 * delete_photo_file()  —  removes a photo file from disk.
 * Only files inside /uploads can be deleted (protects the rest of the site).
 */
function delete_photo_file(?string $path): void
{
    if (!$path || strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) return;
    $full = __DIR__ . '/../' . $path;
    if (is_file($full)) @unlink($full);
}

/**
 * photo_box()  —  one photo for display (read-only), or a blank box if missing.
 */
function photo_box(?string $path, string $alt = '', string $group = ''): string
{
    if ($path) {
        // With a $group, clicking opens the full-screen viewer with all photos of that group
        $viewer = $group !== '' ? ' class="lb" data-group="' . e($group) . '" data-label="' . e($alt) . '"' : '';
        return '<a href="' . e($path) . '" target="_blank"' . $viewer . '><img src="' . e($path) . '" alt="' . e($alt) . '"></a>';
    }
    return '<span class="photo-empty">No photo</span>';
}

/**
 * item_photo_html()  —  the picture of an item in the catalog / borrow request.
 * Uses the admin-uploaded FRONT photo (uploads/items/<id>/) if there is one;
 * otherwise the static placeholder.
 */
function item_photo_html(?string $front_path, string $code, string $name): string
{
    if ($front_path && is_file(__DIR__ . '/../' . $front_path)) {
        return '<img src="' . e($front_path) . '" alt="' . e($name) . '">';
    }
    return item_placeholder_html($name);
}

/* ------------------------------------------------------------
   WHERE THINGS ARE STORED  (no database changes needed)
   ------------------------------------------------------------
   Everything new in v3 lives in the  uploads/  folder:

     uploads/items/<item id>/<side>_<time>.jpg                     reference photos of an item
     uploads/items/<item id>/meta.json                             {"jurusan": "Informatics"}
     uploads/loans/<loan id>/<phase>_<item id>_<side>_<time>.jpg   pick-up / return photos
     uploads/loans/<loan id>/meta.json                             verification, fine paid, damage text

   Your database keeps what it already had: condition_after, the fine
   (returns.compensation_amount), the note (returns.notes) and notifications.
   ------------------------------------------------------------ */

/**
 * meta_read() / meta_write()  —  tiny JSON "notes" file kept next to the photos.
 * $dir is relative to /uploads, e.g. 'loans/12'.
 */
function meta_read(string $dir): array
{
    $file = __DIR__ . '/../uploads/' . $dir . '/meta.json';
    if (!is_file($file)) return [];
    $data = json_decode((string)file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function meta_write(string $dir, array $data): void
{
    $dir  = preg_replace('/[^A-Za-z0-9_\-\/]/', '', $dir);
    $path = __DIR__ . '/../uploads/' . $dir;
    if (!is_dir($path) && !mkdir($path, 0755, true)) throw new Exception('Could not create the uploads folder.');
    // LOCK_EX = nobody else can write at the same moment
    file_put_contents($path . '/meta.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * item_photos()  —  reference photos of an item:  ['front' => 'uploads/items/5/front_1730.jpg', ...]
 * If a side has several files (it should not), the newest one wins.
 */
function item_photos(int $item_id): array
{
    $found = [];
    foreach (glob(__DIR__ . '/../uploads/items/' . $item_id . '/*') ?: [] as $file) {
        if (!preg_match('/^(front|back|left|right|top)_(\d+)\.(jpg|png|webp)$/', basename($file), $m)) continue;
        if (!isset($found[$m[1]]) || (int)$m[2] > $found[$m[1]][0]) {
            $found[$m[1]] = [(int)$m[2], 'uploads/items/' . $item_id . '/' . basename($file)];
        }
    }
    return array_map(function ($x) { return $x[1]; }, $found);
}

/**
 * loan_photos()  —  pick-up / return photos of a loan, as $photos[item_id][phase][side] = path
 */
function loan_photos(int $loan_id): array
{
    $found = [];
    foreach (glob(__DIR__ . '/../uploads/loans/' . $loan_id . '/*') ?: [] as $file) {
        if (!preg_match('/^(pickup|return)_(\d+)_(front|back|left|right|top)_(\d+)\.(jpg|png|webp)$/', basename($file), $m)) continue;
        [, $phase, $item, $side, $time] = $m;
        if (!isset($found[$item][$phase][$side]) || (int)$time > $found[$item][$phase][$side][0]) {
            $found[$item][$phase][$side] = [(int)$time, 'uploads/loans/' . $loan_id . '/' . basename($file)];
        }
    }
    $result = [];
    foreach ($found as $item => $phases)
        foreach ($phases as $phase => $sides)
            foreach ($sides as $side => $x) $result[(int)$item][$phase][$side] = $x[1];
    return $result;
}

/**
 * remove_photo_files()  —  deletes every stored file of ONE photo slot.
 * $dir = 'items/5' or 'loans/12',  $prefix = 'front' or 'pickup_7_front'
 */
function remove_photo_files(string $dir, string $prefix): void
{
    $dir    = preg_replace('/[^A-Za-z0-9_\-\/]/', '', $dir);
    $prefix = preg_replace('/[^A-Za-z0-9_\-]/', '', $prefix);
    foreach (glob(__DIR__ . '/../uploads/' . $dir . '/' . $prefix . '_*') ?: [] as $file) {
        if (preg_match('/_\d+\.(jpg|png|webp)$/', $file)) @unlink($file);
    }
}

/**
 * item_jurusan()  —  the jurusan (department) an item belongs to ('' = shared by all)
 */
function item_jurusan(int $item_id): string
{
    return (string)(meta_read('items/' . $item_id)['jurusan'] ?? '');
}

/**
 * missing_photo_sides()  —  which REQUIRED photos are still missing for a loan?
 * Returns a list of readable messages, e.g. ["Epson Projector: Front, Left"].
 * An empty list means everything required is there.   $phase = 'pickup' or 'return'
 * $only_item_ids (optional) limits the check to those item ids; null = every item of the loan.
 */
function missing_photo_sides(PDO $pdo, int $loan_id, string $phase, ?array $only_item_ids = null): array
{
    $stmt = $pdo->prepare("SELECT li.item_id, i.name FROM loan_items li JOIN items i ON i.id = li.item_id WHERE li.loan_id = ? ORDER BY i.name");
    $stmt->execute([$loan_id]);
    $have = loan_photos($loan_id);

    $problems = [];
    foreach ($stmt->fetchAll() as $it) {
        // $only_item_ids = check just these items (used for returns: only DAMAGED items need photos)
        if ($only_item_ids !== null && !in_array((int)$it['item_id'], $only_item_ids, true)) continue;
        $missing = [];
        foreach (PHOTO_REQUIRED as $side) {
            if (empty($have[$it['item_id']][$phase][$side])) $missing[] = PHOTO_SIDES[$side];
        }
        if ($missing) $problems[] = $it['name'] . ': ' . implode(', ', $missing);
    }
    return $problems;
}

/**
 * render_photo_compare()  —  R7 Redesign: Item Switcher Tabs + 2x2 Side-by-Side
 * 4-Angle Photo Evidence Comparator (Pick-up vs Return).
 * Used by both admin_loan_detail.php and student_loan_detail.php.
 */
function render_photo_compare(array $items, array $photos): string
{
    if (empty($items)) return '';

    $uid  = 'pc_' . mt_rand(1000, 9999);
    $html = '<div class="ui-photo-compare" id="' . $uid . '">';

    // Item Switcher Tabs (clean tabs instead of stacking endless vertical tables)
    if (count($items) > 1) {
        $html .= '<div class="ui-photo-tabs" role="tablist">';
        foreach ($items as $idx => $it) {
            $id = (int)$it['item_id'];
            $pick_cnt = count($photos[$id]['pickup'] ?? []);
            $ret_cnt  = count($photos[$id]['return'] ?? []);
            $active   = $idx === 0 ? ' active' : '';
            $html .= '<button type="button" class="ui-photo-tab' . $active . '" data-pc-tab="' . $uid . '" data-pc-idx="' . $idx . '">'
                   . ui_icon('camera', 15) . ' ' . e($it['name']) . ' (' . e($it['code']) . ')'
                   . ' · ' . $pick_cnt . ' Pick-up' . ($ret_cnt > 0 ? ' / ' . $ret_cnt . ' Return' : '')
                   . '</button>';
        }
        $html .= '</div>';
    }

    // Per-Item 2x2 Side-by-Side 4-Angle Grid
    foreach ($items as $idx => $it) {
        $id      = (int)$it['item_id'];
        $display = ($idx === 0) ? '' : ' style="display:none;"';
        $html   .= '<div class="ui-pc-panel" data-pc-panel="' . $uid . '" data-pc-idx="' . $idx . '"' . $display . '>';

        if (count($items) === 1) {
            $pick_cnt = count($photos[$id]['pickup'] ?? []);
            $ret_cnt  = count($photos[$id]['return'] ?? []);
            $html .= '<div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:14px;">'
                   . '<strong style="font-size:0.96rem; color:#0F172A; display:inline-flex; align-items:center; gap:6px;">' . ui_icon('camera', 16) . ' ' . e($it['name']) . ' <span style="color:#64748B; font-weight:600;">(' . e($it['code']) . ') ×' . (int)$it['qty'] . '</span></strong>'
                   . '<span class="ui-pill blue">' . $pick_cnt . ' Pick-up · ' . $ret_cnt . ' Return photo' . ($ret_cnt === 1 ? '' : 's') . '</span>'
                   . '</div>';
        }

        $html .= '<div class="ui-angle-grid">';
        $shown_any = false;
        foreach (PHOTO_SIDES as $side => $label) {
            $pick = $photos[$id]['pickup'][$side] ?? null;
            $ret  = $photos[$id]['return'][$side] ?? null;
            if (!$pick && !$ret) continue;
            $shown_any = true;
            $group = 'item-' . $id;

            $pick_html = $pick
                ? '<div class="ui-angle-box"><a href="' . e($pick) . '" target="_blank" class="lb" data-group="' . e($group) . '" data-label="' . e($it['name'] . ' — ' . $label . ' (At Pick-up)') . '"><img src="' . e($pick) . '" alt="' . e($label) . ' at pick-up"></a></div>'
                : '<div class="ui-angle-box empty">' . ui_icon('camera', 22) . '<span>No pick-up photo</span></div>';

            $ret_html = $ret
                ? '<div class="ui-angle-box"><a href="' . e($ret) . '" target="_blank" class="lb" data-group="' . e($group) . '" data-label="' . e($it['name'] . ' — ' . $label . ' (At Return)') . '"><img src="' . e($ret) . '" alt="' . e($label) . ' at return"></a></div>'
                : '<div class="ui-angle-box empty">' . ui_icon('camera', 22) . '<span>No return photo</span></div>';

            $zoom_href = $pick ?: $ret;
            $html .= '<div class="ui-angle-card">'
                   . '<div class="ui-angle-hdr">'
                   . '<strong>' . e($label) . ' Angle</strong>'
                   . ($zoom_href ? '<a href="' . e($zoom_href) . '" class="lb" data-group="' . e($group) . '" data-label="' . e($it['name'] . ' — ' . $label) . '" style="font-size:0.76rem; font-weight:700; color:#1E6FD9; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">' . ui_icon('search', 14) . ' Zoom Compare</a>' : '')
                   . '</div>'
                   . '<div class="ui-angle-pair">'
                   . '<div><div class="ui-angle-slot-lbl ' . ($pick ? 'ok' : 'missing') . '">At Pick-up ' . ($pick ? ui_icon('check', 12) : '') . '</div>' . $pick_html . '</div>'
                   . '<div><div class="ui-angle-slot-lbl ' . ($ret ? 'ok' : 'missing') . '">At Return ' . ($ret ? ui_icon('check', 12) : '') . '</div>' . $ret_html . '</div>'
                   . '</div>'
                   . '</div>';
        }
        if (!$shown_any) {
            $html .= '<div class="ui-card" style="grid-column:1/-1; text-align:center; padding:28px; margin:0;"><p class="muted" style="margin:0;">No photos uploaded for this item yet.</p></div>';
        }
        $html .= '</div></div>';
    }

    if (count($items) > 1) {
        $html .= '<script>(function(){var r=document.getElementById("' . $uid . '");if(!r)return;'
               . 'var tabs=r.querySelectorAll("[data-pc-tab=\'' . $uid . '\']");'
               . 'var panels=r.querySelectorAll("[data-pc-panel=\'' . $uid . '\']");'
               . 'tabs.forEach(function(t){t.addEventListener("click",function(){'
               . 'var idx=t.getAttribute("data-pc-idx");'
               . 'tabs.forEach(function(b){b.classList.toggle("active",b===t);});'
               . 'panels.forEach(function(p){p.style.display=(p.getAttribute("data-pc-idx")===idx)?"":"none";});'
               . '});});})();</script>';
    }

    return $html . '</div>';
}

/**
 * add_notification()  —  writes an in-app notification for a user.
 * The student sees it as a pop-up (includes/footer.php) the next time a page loads.
 * $type examples: picked_up, returned, damage_fine, fine_paid
 */
function add_notification(PDO $pdo, int $user_id, ?int $loan_id, string $type, string $message): void
{
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, loan_id, type, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $loan_id, $type, $message]);
}

/**
 * format_rupiah()  —  25000 -> "Rp 25.000"
 */
function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/**
 * item_gallery_html()  —  the picture of an item WITH ARROWS to see the other angles.
 * $photos = what item_photos($item_id) returns: ['front' => 'uploads/...', 'back' => ..., ...]
 * Angles are shown in this order: front, back, left, right, top.
 *   2+ photos : picture + ‹ › arrows + "Front · 1/5" badge; click the picture = full-screen viewer
 *   1 photo   : just the picture (click to enlarge)
 *   no photo  : the static placeholder (assets/img/item-placeholder.svg)
 */
function item_gallery_html(array $photos, string $code, string $name): string
{
    $list = [];
    foreach (PHOTO_SIDES as $side => $label) {
        if (!empty($photos[$side]) && is_file(__DIR__ . '/../' . $photos[$side])) {
            $list[] = ['src' => $photos[$side], 'label' => $label];
        }
    }
    if (!$list) return item_placeholder_html($name);

    $html = '<div class="gallery" data-photos="' . e(json_encode($list)) . '">'
          . '<img src="' . e($list[0]['src']) . '" alt="' . e($name) . '">';
    if (count($list) > 1) {
        $html .= '<button type="button" class="gallery-arrow prev" aria-label="Previous angle">‹</button>'
               . '<button type="button" class="gallery-arrow next" aria-label="Next angle">›</button>'
               . '<span class="gallery-count" data-text="' . e($list[0]['label'] . ' · 1/' . count($list)) . '"></span>';
    }
    return $html . '</div>';
}

/**
 * item_thumb_html()  —  ADMIN: small FRONT picture shown beside an item's name.
 * Click it = the full-screen viewer with every angle of the item (arrows to move
 * between angles, click the dark area / x / Esc to close). Without a photo it shows
 * the static placeholder (not clickable).
 * $item_id = items.id.  The photos are read from uploads/items/<id>/.
 */
function item_thumb_html(int $item_id, string $name): string
{
    $photos = item_photos($item_id);
    $list   = [];
    foreach (PHOTO_SIDES as $side => $label) {
        if (!empty($photos[$side]) && is_file(__DIR__ . '/../' . $photos[$side])) {
            $list[$side] = ['src' => $photos[$side], 'label' => $label];
        }
    }
    if (!$list) return '<span class="item-thumb empty" title="No photo yet">' . item_placeholder_html($name) . '</span>';

    $group = 'thumb-' . $item_id . '-' . mt_rand(1000, 9999);   // unique per use, so two lists on one page never mix
    $first = true;
    $html  = '';
    foreach ($list as $side => $p) {
        $label = $name . ' - ' . $p['label'];
        if ($first) {   // the visible thumbnail = the front photo (or the first angle that exists)
            $html .= '<a href="' . e($p['src']) . '" class="lb item-thumb" data-group="' . e($group) . '" data-label="' . e($label) . '" title="Click to enlarge">'
                   . '<img src="' . e($p['src']) . '" alt="' . e($name) . '"></a>';
            $first = false;
        } else {        // other angles: invisible links that only feed the viewer
            $html .= '<a href="' . e($p['src']) . '" class="lb" hidden data-group="' . e($group) . '" data-label="' . e($label) . '"></a>';
        }
    }
    return $html;
}

/**
 * item_name_cell()  —  thumbnail + item name side by side (admin tables).
 */
function item_name_cell(int $item_id, string $name, string $extra = ''): string
{
    return '<div class="item-cell">' . item_thumb_html($item_id, $name)
         . '<div class="item-cell-text"><strong>' . e($name) . '</strong>' . ($extra !== '' ? '<small>' . e($extra) . '</small>' : '') . '</div></div>';
}

/**
 * ui_icon()  —  clean outline SVG icon (matches the sidebar icons in includes/header.php).
 * Works offline and inherits text color via stroke="currentColor".
 */
function ui_icon(string $name, int $size = 16): string
{
    static $icons = [
        'alert'       => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'bell'        => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'box'         => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'building'    => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4h6v4"/><line x1="9" y1="10" x2="9.01" y2="10"/><line x1="15" y1="10" x2="15.01" y2="10"/><line x1="9" y1="14" x2="9.01" y2="14"/><line x1="15" y1="14" x2="15.01" y2="14"/>',
        'calendar'    => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'camera'      => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'chart-bar'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'check'       => '<polyline points="20 6 9 17 4 12"/>',
        'check-circle'=> '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'clipboard'   => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'cloud-upload'=> '<polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>',
        'dollar'      => '<circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><line x1="12" y1="6" x2="12" y2="8"/><line x1="12" y1="16" x2="12" y2="18"/>',
        'download'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'edit'        => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'eye'         => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'file'        => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'graduation'  => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"/>',
        'id-card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><line x1="14" y1="10" x2="18" y2="10"/><line x1="14" y1="14" x2="18" y2="14"/>',
        'info'        => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'lightbulb'   => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.74V17h8v-2.26A7 7 0 0 0 12 2z"/>',
        'lock'        => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'mail'        => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'palette'     => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'phone'       => '<rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
        'pin'         => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'printer'     => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'search'      => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'sparkles'    => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>',
        'trash'       => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'trending-up' => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'user'        => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'x'           => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'zap'         => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
    ];
    if (!isset($icons[$name])) return '';
    return '<svg class="ui-ico" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
}

// Permission-form helpers for high-clearance items (needs meta_read() above)
require_once __DIR__ . '/clearance.php';
// Bootstrap on/off switch + <link>/<script> helpers
require_once __DIR__ . '/bootstrap_assets.php';
