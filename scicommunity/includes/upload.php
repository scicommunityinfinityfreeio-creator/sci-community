<?php
/**
 * Safe image uploads (Amit, Week 6), ready for photos on posts and profiles.
 * Dr Howard, Week 6: allow only some file types and check the real type, not just the name; refuse SVG
 * because it can carry JavaScript; set a size limit so nobody can flood the server; give files a name
 * made by the server; and keep them outside the public web folder.
 *
 * Usage:  $name = save_image_upload($_FILES['photo'], $error);   // null + $error when refused
 * Files go to C:/xampp/scic_uploads (next to htdocs, never inside it) unless config.php sets UPLOAD_DIR.
 */

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
const UPLOAD_TYPES     = [                   // real MIME type => extension we save with
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

function upload_dir(): string
{
    $dir = defined('UPLOAD_DIR') ? UPLOAD_DIR : dirname(__DIR__, 3) . '/scic_uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

function save_image_upload(?array $file, ?string &$error = null): ?string
{
    $error = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $error = 'Please choose a photo to upload.';
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $error = 'Photos must be 2 MB or smaller.';
        return null;
    }
    // The browser's file name and type can be faked, so look at the file's actual bytes
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $error = 'Only JPG, PNG or WebP photos can be uploaded.';
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_TYPES[$mime];   // server-made name, never the user's
    if (!move_uploaded_file($file['tmp_name'], upload_dir() . '/' . $name)) {
        $error = 'The photo could not be saved. Please try again.';
        return null;
    }
    return $name;
}

/** Sends a stored photo to the browser (for a small viewer page that checks permissions first). */
function send_upload(string $name): void
{
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) || !is_file($path = upload_dir() . '/' . $name)) {
        http_response_code(404);
        exit;
    }
    $mime = array_search(pathinfo($name, PATHINFO_EXTENSION), UPLOAD_TYPES, true);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}
