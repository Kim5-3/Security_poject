<?php
declare(strict_types=1);

/*
 * /photo?id=N - serves one listing photo.
 * Files live outside the web root; this route applies the SAME visibility
 * rule as the details page (listing_can_view), so a pending or rejected
 * listing's photos cannot be opened by guessing ids. Answers are always
 * image/jpeg (every stored file was re-encoded by the server) with nosniff.
 */

$user = current_user();
$id = preg_match('/^\d{1,9}$/', (string)($_GET['id'] ?? '')) ? (int)$_GET['id'] : 0;
$row = null;
if ($user && $id) {
    $stmt = db()->prepare(
        'SELECT p.file_name, b.status, b.owner_id FROM boarding_house_photos p JOIN boarding_houses b ON b.id = p.house_id WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch() ?: null;
}
$file = $row ? listing_upload_dir() . '/' . $row['file_name'] : '';
if (!$row || !listing_can_view($row, $user) || !preg_match('/^[a-f0-9]{32}\.jpg$/', $row['file_name']) || !is_file($file)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=300');
header('Content-Disposition: inline; filename="photo-' . $id . '.jpg"');
readfile($file);
