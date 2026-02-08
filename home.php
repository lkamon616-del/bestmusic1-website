<?php 
require 'connect.php';

// Get all songs and calculate top songs based on likes and listens
$allSongs = [];
$songStats = [];

// Try to load from database.json first
if (file_exists('database.json')) {
    $dbData = json_decode(file_get_contents('database.json'), true);
    if (is_array($dbData)) {
        $allSongs = $dbData;
    }
}

// Get song statistics (likes and listens) from data/songs.json
if (file_exists('data/songs.json')) {
    $statsData = json_decode(file_get_contents('data/songs.json'), true);
    if (is_array($statsData)) {
        $songStats = $statsData;
    }
}

// Merge stats into song data and calculate score
$topSongs = [];
foreach ($allSongs as $song) {
    $song['likes'] = 0;
    $song['listens'] = 0;
    $song['score'] = 0;
    
    // Check if we have stats for this song
    foreach ($songStats as $key => $stats) {
        if (strpos($song['src'], basename($key)) !== false || $song['src'] === $key) {
            $song['likes'] = $stats['likes'] ?? 0;
            $song['listens'] = $stats['listens'] ?? 0;
            break;
        }
    }
    
    // Calculate score (weighted: 60% likes, 40% listens)
    $song['score'] = ($song['likes'] * 0.6) + ($song['listens'] * 0.4);
    $topSongs[] = $song;
}

// Sort by score (descending)
usort($topSongs, function($a, $b) {
    return $b['score'] - $a['score'];
});

// Get top 3 songs
$topSongs = array_slice($topSongs, 0, 3);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>XHEYmusic — Home</title>
  <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
  <link rel="stylesheet" href="style.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<style>
  .p{
    color: goldenrod;
    animation: text 3s linear infinite;
  }
  @keyframes color{
    0%{color: goldenrod;}
    20%{color: deeppink;}
    50%{color:aqua;}
    100%{color: goldenrod;}
  }
  .comments button {
    align-self: flex-start;
    padding: 10px 18px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(90deg, #e91dc7, #12cbeb);
    color: white;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 12px 30px rgba(37, 117, 252, 0.12);
    transition: transform 0.16s ease, box-shadow 0.16s ease;
}
</style>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <div class="brand">
        <span class="logo"><b>XHEY</b><span class="accent">music</span></span>
      </div>
      <button class="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">☰</button>
      <nav id="main-nav" class="main-nav" aria-label="Main navigation">
  <ul>
    <li><a href="home.php">Home</a></li>
    <li><a href="songs.php">Songs</a></li>
    <li><a href="playlists.php">Playlists</a></li>
     <li><a href="upload.php">Upload</a></li>
    
<?php if(isset($_SESSION['user'])): ?>
    <li><a href="user_account.php" style="background-color: #4a5f63;" class="btn small outline">Account</a></li>
        <li><a href="logout.php" class="btn small">Log Out (<?= $_SESSION['user'] ?>)</a></li>
    <?php else: ?>
        <li><a href="sign in.php" style="background-color: #e91dc7;">Sign In</a></li>
    <?php endif; ?>
  </ul>
</nav>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="container hero-inner">
        <h1 style="color: chocolate;
        animation: color 3s linear infinite">Feel the Beat. Find Your Sound.</h1>
        <p class="lead">Curated playlists, exclusive releases, and upload your sound.</p>
        <div class="hero-cta">
          <a href="songs.php" class="btn primary">Listen Now</a>
        </div>
      </div>
    </section>

    <section id="songs" class="section songs container">
      <h2>Top Songs</h2>
      <div class="grid songs-grid">
        <?php if (!empty($topSongs)): ?>
          <?php foreach ($topSongs as $song): ?>
            <article class="card">
              <div class="thumb" aria-hidden="true">🎵</div>
              <h3><?= htmlspecialchars($song['title'] ?? 'Unknown Title') ?></h3>
              <p class="meta">Artist: <?= htmlspecialchars($song['artist'] ?? 'Unknown') ?> • <?= htmlspecialchars($song['genre'] ?? 'N/A') ?></p>
              <p class="meta" style="font-size: 0.85rem; color: #888;">
                ❤️ <?= $song['likes'] ?? 0 ?> likes • 🎧 <?= $song['listens'] ?? 0 ?> listens
              </p>
              <a href="songs.php" class="btn small">Play</a>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <article class="card">
            <div class="thumb" aria-hidden="true">🎵</div>
            <h3>No Songs Yet</h3>
            <p class="meta">Be the first to upload a song!</p>
            <a href="upload.php" class="btn small">Upload Now</a>
          </article>
          <article class="card">
            <div class="thumb" aria-hidden="true">🎧</div>
            <h3>Neon Nights</h3>
            <p class="meta">Artist: Luma • Pop</p>
            <p class="meta" style="font-size: 0.85rem; color: #888;">
              ❤️ 0 likes • 🎧 0 listens
            </p>
            <a href="songs.php" class="btn small">Play</a>
          </article>
          <article class="card">
            <div class="thumb" aria-hidden="true">🔥</div>
            <h3>Midnight Drive</h3>
            <p class="meta">Artist: Aster • Electronic</p>
            <p class="meta" style="font-size: 0.85rem; color: #888;">
              ❤️ 0 likes • 🎧 0 listens
            </p>
            <a href="songs.php" class="btn small">Play</a>
          </article>
        <?php endif; ?>
      </div>
    </section>

  </main>

<!--footer-->
  <footer class="site-footer">
    <div class="container footer-inner">
      <p>© 2026 <strong>XHEYmusic</strong>. Built by LK❤️</p>
      <nav class="footer-nav" aria-label="Social links">
        <a href="https://x.com">X</a>
        <a href="https://instagram.com">Instagram</a>
        <a href="#">Contact</a>
      </nav>
    </div>
  </footer>

<!-- Comments Section -->
<section class="comments">
    <h3 style="color: chocolate;">Leave a Comment On XHEYmusic</h3>
    <form action="comment_submit.php" method="POST">
        <textarea name="comment" placeholder="Write your comment..." required
        style="border-radius: 5px; margin:0%; width:6cm;
        height:2.5cm; padding: 9px; background-color:lemonchiffon"></textarea>
       <br>
        <button type="submit">Submit</button>
    </form>
</section>

  <script>
    // Mobile nav toggle (small, accessible)
    (function(){
      const btn = document.querySelector('.nav-toggle');
      const nav = document.getElementById('main-nav');
      btn.addEventListener('click', () => {
        const expanded = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', String(!expanded));
        nav.classList.toggle('open');
        btn.textContent = expanded ? '☰' : '✕';
      });
    })();
  </script>
</body>
</html>