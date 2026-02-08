<?php
// Endpoint to manage song stats: likes and listens
// Actions: get, listen, like
require_once __DIR__ . '/connect.php';

header('Content-Type: application/json; charset=utf-8');
$action = $_REQUEST['action'] ?? '';
$key = $_REQUEST['key'] ?? '';
$title = $_REQUEST['title'] ?? '';
$artist = $_REQUEST['artist'] ?? '';
$src = $_REQUEST['src'] ?? '';

if (!$action) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'action required']);
    exit;
}

$songs = get_songs();
if (!is_array($songs)) $songs = [];

// Ensure song entry exists for key
function ensure_song_entry(&$songs, $key, $title, $artist, $src) {
    if (!isset($songs[$key])) {
        $songs[$key] = [
            'title' => $title,
            'artist' => $artist,
            'src' => $src,
            'listens' => 0,
            'likes' => 0,
        ];
    } else {
        // fill missing fields
        if (!isset($songs[$key]['title'])) $songs[$key]['title'] = $title;
        if (!isset($songs[$key]['artist'])) $songs[$key]['artist'] = $artist;
        if (!isset($songs[$key]['src'])) $songs[$key]['src'] = $src;
        if (!isset($songs[$key]['listens'])) $songs[$key]['listens'] = 0;
        if (!isset($songs[$key]['likes'])) $songs[$key]['likes'] = 0;
    }
}

if ($action === 'get') {
    if (!$key) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'key required']);
        exit;
    }
    ensure_song_entry($songs, $key, $title, $artist, $src);
    // don't modify file on get
    $entry = $songs[$key];
    echo json_encode(['ok' => true, 'likes' => (int)$entry['likes'], 'listens' => (int)$entry['listens']]);
    exit;
}

if (!$key) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'key required']);
    exit;
}

ensure_song_entry($songs, $key, $title, $artist, $src);

if ($action === 'listen') {
    $songs[$key]['listens'] = (int)($songs[$key]['listens'] ?? 0) + 1;
    save_songs($songs);
    echo json_encode(['ok' => true, 'listens' => (int)$songs[$key]['listens']]);
    exit;
}

if ($action === 'like') {
    // require login
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'not_logged_in']);
        exit;
    }

    $users = get_users();
    $user = $_SESSION['user'];
    if (!isset($users[$user])) {
        // create a minimal user entry to track likes
        $users[$user] = ['password' => '', 'playlist' => []];
    }
    if (!isset($users[$user]['likes']) || !is_array($users[$user]['likes'])) $users[$user]['likes'] = [];

    $likedBefore = in_array($key, $users[$user]['likes'], true);
    if ($likedBefore) {
        // unlike
        $users[$user]['likes'] = array_values(array_diff($users[$user]['likes'], [$key]));
        $songs[$key]['likes'] = max(0, (int)($songs[$key]['likes'] ?? 1) - 1);
        $liked = false;
    } else {
        $users[$user]['likes'][] = $key;
        $songs[$key]['likes'] = (int)($songs[$key]['likes'] ?? 0) + 1;
        $liked = true;
    }

    save_users($users);
    save_songs($songs);

    echo json_encode(['ok' => true, 'likes' => (int)$songs[$key]['likes'], 'liked' => $liked]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'unknown action']);

?>