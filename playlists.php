<?php require 'connect.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>XHEYmusic — My Playlists</title>
  <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
  <link rel="stylesheet" href="style.css">
</head>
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
  <main class="container section">
    <h1>Your Collection</h1>
    <div id="playlist-container" class="songs-grid">
      </div>
    <!-- Global player -->
    <div id="global-player" style="position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #eee;padding:8px 12px;display:flex;align-items:center;gap:12px;">
      <button id="prev-btn" style="background-color: darkturquoise;" class="btn small">Prev</button>
      <button id="play-btn" style="color: #eee;background-color:#e91dc7;margin:0%;" class="btn small">Play</button>
      <button id="next-btn" style="background-color: darkturquoise;margin:0%;" class="btn small">Next</button>
      <div id="now-playing" style="flex:1;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;color:black">Not playing</div>
      <div id="player-time" style="min-width:70px;text-align:right;color:#666;font-size:0.9em;">0:00</div>
    </div>
  </main>

  <script>
    const container = document.getElementById('playlist-container');
    const songs = JSON.parse(localStorage.getItem('xhey_playlist')) || [];

    if (songs.length === 0) {
      container.innerHTML = "<p class='muted'>Your playlist is empty. Browse songs to add some!</p>";
    } else {
      songs.forEach((song, index) => {
        container.innerHTML += `
          <article class="song-card" style="width:300px;">
            <div class="card-row">
              <div>
                <h3>${song.title}</h3>
                <div class="meta">Artist: ${song.artist}</div>
              </div>
              <div class="controls-row">
                <button class="btn small outline" onclick="removeFromPlaylist(${index})">Remove</button>
                <button class="btn small play-song" data-index="${index}">Play</button>
              </div>
            </div>
          </article>`;
      });
    }

    // Global player logic
    const player = new Audio();
    let currentIndex = -1;
    const playBtn = document.getElementById('play-btn');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    const nowPlaying = document.getElementById('now-playing');
    const timeEl = document.getElementById('player-time');

    function formatTime(s){
      s = Math.floor(s || 0);
      const m = Math.floor(s/60);
      const sec = (s%60).toString().padStart(2,'0');
      return m+':'+sec;
    }

    function loadAndPlay(index){
      if (index < 0 || index >= songs.length) return;
      const s = songs[index];
      player.src = s.src;
      player.play().catch(()=>{});
      currentIndex = index;
      nowPlaying.textContent = s.title + ' — ' + (s.artist || 'Unknown');
      playBtn.textContent = 'Pause';
    }

    function playPause(){
      if (!player.src && songs.length>0){
        loadAndPlay(0);
        return;
      }
      if (player.paused){ player.play(); playBtn.textContent='Pause'; }
      else { player.pause(); playBtn.textContent='Play'; }
    }

    function playNext(){
      if (currentIndex+1 < songs.length){ loadAndPlay(currentIndex+1); }
    }

    function playPrev(){
      if (currentIndex-1 >= 0){ loadAndPlay(currentIndex-1); }
    }

    // wire buttons
    playBtn.addEventListener('click', playPause);
    nextBtn.addEventListener('click', playNext);
    prevBtn.addEventListener('click', playPrev);

    // play buttons per song
    document.querySelectorAll('.play-song').forEach(btn => {
      btn.addEventListener('click', () => {
        const idx = Number(btn.getAttribute('data-index'));
        if (idx === currentIndex){
          // toggle
          playPause();
        } else {
          loadAndPlay(idx);
        }
      });
    });

    player.addEventListener('ended', function(){
      // autoplay next
      if (currentIndex+1 < songs.length){
        loadAndPlay(currentIndex+1);
      } else {
        // finished
        playBtn.textContent = 'Play';
        nowPlaying.textContent = 'Not playing';
        currentIndex = -1;
      }
    });

    player.addEventListener('timeupdate', function(){
      timeEl.textContent = formatTime(player.currentTime) + ' / ' + (player.duration ? formatTime(player.duration) : '0:00');
    });

    function removeFromPlaylist(index) {
      songs.splice(index, 1);
      localStorage.setItem('xhey_playlist', JSON.stringify(songs));
      location.reload();
    }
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