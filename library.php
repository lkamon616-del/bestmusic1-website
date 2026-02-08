<?php
$songs_json = file_get_contents('database.json');
$songs = json_decode($songs_json, true) ?: [];

foreach ($songs as $song) {
    echo '
    <article class="song-card">
      <div class="card-row">
        <div>
          <h3>' . htmlspecialchars($song['title']) . '</h3>
          <div class="meta">Artist: ' . htmlspecialchars($song['artist']) . '</div>
        </div>
        <div class="controls-row">
          <button class="btn small outline" onclick="addToPlaylist(\'' . $song['title'] . '\')">+</button>
          <audio controls src="' . $song['src'] . '"></audio>
        </div>
      </div>
    </article>';
}
?>