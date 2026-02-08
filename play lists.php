<?php
session_start();
$users = json_decode(file_get_contents('users.json'), true);
$my_songs = $users[$_SESSION['user']]['playlist'] ?? [];

foreach ($my_songs as $song) {
    echo "<div class='song-card'>";
    echo "<h3>" . htmlspecialchars($song['title']) . "</h3>";
    echo "<audio controls src='" . $song['src'] . "'></audio>";
    echo "</div>";
}
?>