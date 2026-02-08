<?php
require 'connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['song_file'])) {
    $target_dir = "uploads/";
    $file_name = time() . "_" . basename($_FILES["song_file"]["name"]);
    $target_file = $target_dir . $file_name;

    if (move_uploaded_file($_FILES["song_file"]["tmp_name"], $target_file)) {
        $new_song = [
            "id" => uniqid(),
            "title" => $_POST['title'],
            "artist" => $_POST['artist'],
            "genre" => $_POST['genre'],
            "src" => $target_file,
            "uploader" => isset($_SESSION['user']) ? $_SESSION['user'] : null,
            "created_at" => date('Y-m-d H:i:s')
        ];

        $songs = json_decode(file_get_contents('database.json'), true) ?: [];
        $songs[] = $new_song;
        file_put_contents('database.json', json_encode($songs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        echo "Song uploaded successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="style.css">
    <title>Upload Song - XHEYmusic</title>
    <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
</head>
<style>
    .btn.primary{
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
    body{
        background-color: #121212;
        align-items: center;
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
    
<?php if(isset($_SESSION['user'])): ?>
    <li><a href="user_account.php" style="background-color: #4a5f63;" class="btn small outline">Account</a></li>
        <li><a href="logout.php" class="btn small">Log Out (<?= $_SESSION['user'] ?>)</a></li>
    <?php else: ?>
        <li><a href="sign in.php" style="background-color: #e91dc7;"> Sign In </a></li>
    <?php endif; ?>
  </ul>
</nav>
    </div>
  </header>
    <div class="container section">
        <h2>Upload a New Track</h2>
        <form action="upload.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; max-width: 400px;">
            <input type="text" name="title" placeholder="Song Title" required>
            <input type="text" name="artist" placeholder="Artist Name" required>
            <select name="genre" style="background: var(--panel); color: white; padding: 10px; border-radius: 8px; margin-bottom: 10px;">
                <option>Pop</option>
                <option>Rock</option>
                <option>Afro music</option>
                <option>Hip-Hop</option>
                 <option>Electronic</option>
                 <option>Other</option>
          <option>Jazz</option>
          <option>Classical</option>
          <option>Country</option>
          <option>R&B</option>
          <option>Metal</option>
          <option>Folk</option>
          <option>Reggae</option>
          <option>Blues</option>
          <option>Latin</option>
          <option>Indian</option>
          <option>EDM</option>
          <option>Soul</option>
            </select>
            <input type="file" name="song_file" accept="audio/*" required>
            <button type="submit" class="btn primary">Upload Song</button>
        </form>
    </div>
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