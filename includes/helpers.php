<?php
/*
 * helpers.php - small shared functions.
 * Incoming data: none.  Table affected: none.  Redirect: none.
 */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function flash(string $message, string $type = 'ok'): void {
    $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
}

function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $type = $f['type'] === 'err' ? 'err' : 'ok';
        echo '<div class="flash ' . $type . '" role="status">' . e($f['msg']) . '</div>';
        unset($_SESSION['flash']);
    }
}

// Picks an emoji for a menu item from its name (the database has no food photos).
function food_icon(string $name): string {
    $n = strtolower($name);
    $map = [
        'laksa' => '🍜', 'mee' => '🍜', 'mi ' => '🍜', 'nasi' => '🍛', 'rice' => '🍛',
        'teh' => '🧋', 'kopi' => '☕', 'milo' => '🧋', 'air' => '🥤', 'jus' => '🥤', 'ais' => '🧋',
        'kuih' => '🍰', 'kek' => '🍰', 'roti' => '🫓', 'ayam' => '🍗', 'burger' => '🍔',
    ];
    foreach ($map as $word => $icon) {
        if (str_contains($n, $word)) return $icon;
    }
    return '🍽️';
}

// Pickup slots students can choose in the cart (checkout.php accepts any valid HH:MM).
// Also shown on the homepage banner.
const PICKUP_SLOTS = ['10:15', '11:45', '12:15', '13:45', '15:15'];

// The order steps a student sees, in order (cancelled is shown as a badge only).
const ORDER_FLOW = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];

function status_badge(string $status): string {
    return '<span class="status ' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function status_steps(string $status): string {
    $now = array_search($status, ORDER_FLOW, true);
    if ($now === false) return '';
    $html = '<div class="steps" aria-hidden="true">';
    foreach (ORDER_FLOW as $k => $_) {
        $html .= '<div class="' . ($k < $now ? 'done' : ($k === $now ? 'now' : '')) . '"></div>';
    }
    return $html . '</div>';
}

/* ---------- menu photos (vendor/add_menu.php, vendor/update_menu.php, vendor/delete_menu.php) ---------- */

// Thrown when an uploaded photo is not acceptable; its message is shown to the vendor.
class PhotoException extends Exception {}

/*
 * save_menu_photo() - checks one uploaded photo and moves it into uploads/menu/.
 * Incoming data: $_FILES['photo'] from the vendor's add or edit form.
 * Returns: the path to store in menu_item.image_path (e.g. "uploads/menu/3f9a...c1.jpg"),
 *          or null when the vendor did not choose a file (the photo is optional).
 * Throws PhotoException when the file is too big, not a real JPG/PNG/WebP, or cannot be saved.
 */
function save_menu_photo(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new PhotoException('The photo could not be uploaded. Please try again.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new PhotoException('The photo must be 2 MB or smaller.');
    }
    // Check the real file content, never the file name or type the browser sent.
    // getimagesize() reads the image header (false = not an image); the fileinfo extension
    // double-checks the type when the server has it (some free hosts do not).
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info  = getimagesize($file['tmp_name']);
    $mime  = class_exists('finfo')
        ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])
        : ($info['mime'] ?? '');
    if ($info === false || !isset($types[$mime])) {
        throw new PhotoException('The photo must be a JPG, PNG or WebP image.');
    }
    $dir = __DIR__ . '/../uploads/menu';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    // Random file name: two photos never overwrite each other and names cannot be guessed
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        throw new PhotoException('The photo could not be saved. Please try again.');
    }
    return 'uploads/menu/' . $name;
}

/* delete_menu_photo() - removes a photo file that is no longer used (replaced, or its item was deleted). */
function delete_menu_photo(?string $path): void {
    if ($path && str_starts_with($path, 'uploads/menu/')) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) {
            unlink($full);
        }
    }
}
