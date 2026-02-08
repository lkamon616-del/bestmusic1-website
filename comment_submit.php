<?php
session_start();
require_once __DIR__ . '/connect.php';

// Handle POST: save comment then redirect to avoid resubmission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['comment'])) {
  $comment = trim($_POST['comment']);
  $comment = mb_substr($comment, 0, 1000); // limit length
  $comment = str_replace(["\r","\n"], ['',' '], $comment);
  $id = uniqid('', true);

  // Determine author: prefer logged-in user's display name (from users.json), else fall back to provided name or 'Anonymous'
  $author = 'Anonymous';
  if (!empty($_SESSION['user'])) {
    $users = get_users();
    $email = $_SESSION['user'];
    if (isset($users[$email]['username']) && $users[$email]['username']) {
      $author = $users[$email]['username'];
    } else {
      $author = $email;
    }
  } elseif (!empty($_POST['name'])) {
    $name = trim($_POST['name']);
    if ($name !== '') $author = mb_substr($name, 0, 64);
  }

  $entry = ['id' => $id, 'time' => time(), 'text' => $comment, 'likes' => 0, 'author' => $author];
  file_put_contents(__DIR__ . '/comments.txt', json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
  header('Location: ' . basename($_SERVER['PHP_SELF']));
  exit;
}

// Read existing comments
$comments = [];
$path = __DIR__ . '/comments.txt';
if (is_readable($path)) {
  $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
  foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (is_array($data) && isset($data['time'], $data['text'])) {
      // normalize likes, id and author
      if (!isset($data['likes'])) {
        $data['likes'] = 0;
      }
      if (!isset($data['id'])) {
        $data['id'] = uniqid('legacy_', true);
      }
      if (!isset($data['author']) || $data['author'] === '') {
        $data['author'] = 'Anonymous';
      }
      $comments[] = $data;
    }
  }
}

// track which comments this session has liked
$userLiked = &$_SESSION['liked_comments'];
if (!is_array($userLiked)) {
  $userLiked = [];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Comments</title>
<style>
body{font-family:Segoe UI,Arial,sans-serif;margin:20px}
textarea{width:100%;height:100px;border-radius: 9px;background-color: floralwhite;}
.comment{border-bottom:1px solid #ddd;padding:8px 0;}
.meta{color:#666;font-size:0.9em;margin-bottom:4px}
.button {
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
</head>
<link rel="stylesheet" href="style.css">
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
        <li><a href="sign in.php"style="background-color: #e91dc7">Sign In</a></li>
    <?php endif; ?>
  </ul>
</nav>
    </div>
  </header>
<h1>Leave a comment</h1>
<form method="post" action="<?= htmlspecialchars(basename($_SERVER['PHP_SELF']), ENT_QUOTES) ?>">
  <?php if (empty($_SESSION['user'])): ?>
    <label for="name">Name (optional):</label><br>
    <input id="name" name="name" type="text" placeholder="Your name" style="padding:.5rem;border-radius:6px;margin-bottom:.5rem;width:100%"><br>
  <?php endif; ?>
  <label for="comment">Comment:</label><br>
  <textarea id="comment" name="comment" required></textarea><br>
    <button type="submit" style="
    align-self: flex-start;
    padding: 10px 18px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(90deg, #e91dc7, #12cbeb);
    color: white;font-weight: 700;cursor: pointer;
    box-shadow: 0 12px 30px rgba(37, 117, 252, 0.12);
    transition: transform 0.16s ease, box-shadow 0.16s ease;
">Submit</button>
</form>

<h2>Previous comments</h2>
<?php if (empty($comments)): ?>
  <p>No comments yet.</p>
<?php else: ?>
  <?php foreach (array_reverse($comments) as $c): 
    $liked = in_array($c['id'], $userLiked, true);
  ?>
    <div class="comment" data-id="<?= htmlspecialchars($c['id'], ENT_QUOTES) ?>">
      <div class="meta"><strong><?= htmlspecialchars($c['author'], ENT_QUOTES) ?></strong> — <?= htmlspecialchars(date('Y-m-d H:i:s', (int)$c['time']), ENT_QUOTES) ?></div>
      <div><?= nl2br(htmlspecialchars($c['text'], ENT_QUOTES)) ?></div>
      <div style="margin-top:6px;display:flex;gap:8px;align-items:center;">
        <button class="button like-btn" data-id="<?= htmlspecialchars($c['id'], ENT_QUOTES) ?>" data-liked="<?= $liked ? '1' : '0' ?>">
          <?= $liked ? 'Unlike' : 'Like' ?>
        </button>
        <span class="likes-count"><?= (int)($c['likes'] ?? 0) ?></span>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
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
<script>
// Like/unlike handler
(function(){
  async function toggleLike(id, btn){
    const fd = new FormData();
    fd.append('id', id);
    try{
      const res = await fetch('like_comment.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (!data || !data.success) return;
      const container = btn.closest('.comment');
      const countEl = container.querySelector('.likes-count');
      countEl.textContent = data.likes;
      btn.textContent = data.liked ? 'Unlike' : 'Like';
      btn.setAttribute('data-liked', data.liked ? '1' : '0');
    }catch(e){
      console.error(e);
    }
  }

  document.addEventListener('click', function(e){
    const btn = e.target.closest('.like-btn');
    if (!btn) return;
    const id = btn.getAttribute('data-id');
    if (!id) return;
    toggleLike(id, btn);
  });
})();
</script>
</body>
</html>
