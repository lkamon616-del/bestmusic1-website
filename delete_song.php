<?php
require 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$email = $_SESSION['user'];
$action = $_GET['action'] ?? $_POST['action'] ?? null;
$songId = $_GET['song_id'] ?? $_POST['song_id'] ?? null;

if ($action !== 'delete' || !$songId) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$dbPath = __DIR__ . '/database.json';
$dbSongs = json_decode(@file_get_contents($dbPath), true) ?: [];

// Find and verify song ownership
$songIndex = null;
$song = null;
foreach ($dbSongs as $i => $s) {
    if (($s['id'] ?? null) === $songId) {
        $songIndex = $i;
        $song = $s;
        break;
    }
}

if ($songIndex === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Song not found']);
    exit;
}

// Verify ownership
if (($song['uploader'] ?? null) !== $email) {
    http_response_code(403);
    echo json_encode(['error' => 'You do not own this song']);
    exit;
}

// Delete the file if it exists
$filePath = $song['src'] ?? null;
if ($filePath && file_exists($filePath)) {
    @unlink($filePath);
}

// Remove from database
array_splice($dbSongs, $songIndex, 1);
file_put_contents($dbPath, json_encode($dbSongs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo json_encode(['success' => true, 'message' => 'Song deleted successfully']);
?>
