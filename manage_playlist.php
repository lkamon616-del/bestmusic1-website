<?php
session_start();
if (!isset($_SESSION['user'])) exit("Not logged in");

$users_file = 'users.json';
$users = json_decode(file_get_contents($users_file), true);
$user_email = $_SESSION['user'];

if ($_GET['action'] == 'add') {
    $song = [
        'title' => $_GET['title'],
        'artist' => $_GET['artist'],
        'src' => $_GET['src']
    ];
    
    // Check for duplicates
    foreach($users[$user_email]['playlist'] as $existing) {
        if($existing['src'] == $song['src']) exit("Already in playlist");
    }

    $users[$user_email]['playlist'][] = $song;
    file_put_contents($users_file, json_encode($users));
    echo "Success";
}
?>