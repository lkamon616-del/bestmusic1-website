<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$id = $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'error' => 'missing_id']);
    exit;
}

$path = __DIR__ . '/comments.txt';
if (!is_readable($path)) {
    echo json_encode(['success' => false, 'error' => 'no_comments_file']);
    exit;
}

$lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$changed = false;
$out = [];

$liked = &$_SESSION['liked_comments'];
if (!is_array($liked)) $liked = [];

foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (!is_array($data)) continue;
    if (isset($data['id']) && $data['id'] === $id) {
        $currentLikes = isset($data['likes']) ? (int)$data['likes'] : 0;
        $already = in_array($id, $liked, true);
        if ($already) {
            // unlike
            $data['likes'] = max(0, $currentLikes - 1);
            // remove from session list
            $liked = array_values(array_filter($liked, function($v) use ($id){ return $v !== $id; }));
            $resultLiked = false;
        } else {
            // like
            $data['likes'] = $currentLikes + 1;
            $liked[] = $id;
            $resultLiked = true;
        }
        $changed = true;
        $resultLikes = $data['likes'];
    }
    $out[] = json_encode($data, JSON_UNESCAPED_UNICODE);
}

if ($changed) {
    // overwrite file atomically
    $tmp = $path . '.tmp';
    file_put_contents($tmp, implode(PHP_EOL, $out) . PHP_EOL, LOCK_EX);
    rename($tmp, $path);
    echo json_encode(['success' => true, 'likes' => $resultLikes, 'liked' => $resultLiked]);
    exit;
} else {
    echo json_encode(['success' => false, 'error' => 'id_not_found']);
    exit;
}

?>
