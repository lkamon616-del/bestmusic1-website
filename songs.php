<?php require 'connect.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>XHEYmusic — Songs</title>
  <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
  <link rel="stylesheet" href="style.css">
</head>
<style>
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
    <li><a href="upload.php">Upload</a>
</li>
  <?php if(isset($_SESSION['user'])): ?>
    <li><a href="user_account.php" style="background-color: #4a5f63;" class= "btn small outline">Account</a></li>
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
        </div>
    </section>

    <section class="section container">
      <div class="controls" style="display:flex; gap:.75rem; align-items:center; margin-bottom:1rem; flex-wrap:wrap;">
        <label for="search" class="sr-only">Search songs</label>
        <input id="search" class="search-input" type="search" placeholder="Search by title or artist" aria-label="Search songs" />

        <label for="genre" class="sr-only">Filter by genre</label>
        <select id="genre" aria-label="Filter songs by genre" style="padding:.55rem; border-radius:8px; background:var(--panel); color:var(--text); border:1px solid rgba(255,255,255,0.04);">
          <option value="all">All genres</option>
          <option>Pop</option>
          <option>Afro music</option>
          <option>Rock</option>
          <option>Hip-Hop</option>
          <option>Electronic</option>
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

        <div class="genre-chips" style="display:flex; gap:.5rem; flex-wrap:wrap">
          <!-- Quick chips for common genres -->
          <button class="chip" data-genre="all">All</button>
          <button class="chip" data-genre="Pop">Pop</button>
          <button class="chip" data-genre="Rock">Rock</button>
          <button class="chip" data-genre="Afro music">Afro music</button>
          <button class="chip" data-genre="Hip-Hop">Hip-Hop</button>
          <button class="chip" data-genre="Electronic">Electronic</button>
        </div>
      </div>

   <p id="no-results" class="muted" style="display:none; margin-top:1rem;">No songs match your search.</p>

    </section>

      <?php $currentUser = $_SESSION['user'] ?? null; ?>
      <?php
      // Render uploaded songs from database.json (appears first so recent uploads are visible)
      $dbPath = __DIR__ . '/database.json';
      $dbSongs = json_decode(@file_get_contents($dbPath), true) ?: [];
      // Normalize existing entries: ensure uploader and created_at exist, persist if we added them
      $dbUpdated = false;
      foreach ($dbSongs as $i => $song) {
        if (!isset($song['uploader'])) {
          $dbSongs[$i]['uploader'] = null;
          $dbUpdated = true;
        }
        if (!isset($song['created_at'])) {
          $dbSongs[$i]['created_at'] = date('Y-m-d H:i:s');
          $dbUpdated = true;
        }
      }
      if ($dbUpdated) {
        @file_put_contents($dbPath, json_encode($dbSongs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
      }

      if (!empty($dbSongs)):
        foreach ($dbSongs as $song):
          $s_title = htmlspecialchars($song['title'] ?? 'Untitled');
          $s_artist = htmlspecialchars($song['artist'] ?? 'Unknown Artist');
          $s_genre = htmlspecialchars($song['genre'] ?? 'Unknown');
          $s_src = htmlspecialchars($song['src'] ?? '');
          $s_uploader = $song['uploader'] ?? null;
          // Resolve uploader email to a nicer display name when possible
          $uploader_display = null;
          if ($s_uploader) {
            $users_map = function_exists('get_users') ? get_users() : [];
            if (isset($users_map[$s_uploader]['username']) && $users_map[$s_uploader]['username']) {
              $uploader_display = $users_map[$s_uploader]['username'];
            } else {
              // Try DB lookup as a fallback
              $dbUser = function_exists('get_user_by_email_db') ? get_user_by_email_db($s_uploader) : null;
              if ($dbUser && !empty($dbUser['username'])) {
                $uploader_display = $dbUser['username'];
              } else {
                $uploader_display = $s_uploader;
              }
            }
          }
      ?>
          <article class="song-card" data-genre="<?= $s_genre ?>">
            <div class="card-row">
              <div>
                <h3><?= $s_title ?></h3>
                <div class="meta">Artist: <?= $s_artist ?> <span class="duration"></span></div>
                <?php if ($s_uploader): ?>
                  <div class="meta" style="font-size:0.85rem; color:var(--muted);">Uploaded by: <?= htmlspecialchars($s_uploader) ?></div>
                <?php endif; ?>
              </div>
              <div class="controls-row">
                <span class="genre-pill"><?= $s_genre ?></span>
                <audio controls preload="none" src="<?= $s_src ?>"></audio>
                <?php if ($currentUser && $s_uploader === $currentUser): ?>
                  <button class="delete-song-btn" data-song-id="<?= htmlspecialchars($song['id'] ?? '') ?>" style="background: rgba(255,0,0,0.2); color: #ff6b6b; border: 1px solid #ff6b6b; padding: 0.4rem 0.6rem; border-radius: 4px; cursor: pointer; font-size: 0.85rem; margin-left: 0.5rem;">Delete</button>
                <?php endif; ?>
              </div>
            </div>
          </article>
      <?php
          endforeach;
      endif;
      ?>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>© 2026 <strong>XHEYmusic</strong>. Built by LK❤️</p>
      <nav class="footer-nav" aria-label="Social links">
        <a href="http//x.com">X</a>
        <a href="http//instagram.com">Instagram</a>
        <a href="#">Contact</a>
      </nav>
    </div>
  </footer>

  <script>

async function addToPlaylist(title, artist, src) {
  // We send the data to our PHP script
  const response = await fetch(`manage_playlist.php?action=add&title=${title}&artist=${artist}&src=${src}`);
  const result = await response.text();
  
  if (result === "Success") {
    alert("Saved to your account! You can access this on any device.");
  } else {
    alert(result);
  }
}

    // mobile nav toggle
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

    // Delete song handler
    (function(){
      const deleteButtons = document.querySelectorAll('.delete-song-btn');
      deleteButtons.forEach(btn => {
        btn.addEventListener('click', async function() {
          const songId = this.getAttribute('data-song-id');
          if (!songId) {
            alert('Invalid song ID');
            return;
          }
          if (!confirm('Are you sure you want to delete this song?')) {
            return;
          }
          try {
            const response = await fetch('delete_song.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'delete', song_id: songId }),
              credentials: 'same-origin'
            });
            const data = await response.json();
            if (response.ok && data.success) {
              alert('Song deleted successfully');
              location.reload();
            } else {
              alert('Error: ' + (data.error || 'Failed to delete song'));
            }
          } catch (e) {
            alert('Error deleting song: ' + e.message);
          }
        });
      });
    })();

    // Genre filter, search and audio management
    (function(){
      const select = document.getElementById('genre');
      const chips = document.querySelectorAll('.chip');
      const cards = Array.from(document.querySelectorAll('.song-card'));
      const search = document.getElementById('search');
      const noResults = document.getElementById('no-results');

      function matchesQuery(card, q){
        if(!q) return true;
        q = q.trim().toLowerCase();
        const title = (card.querySelector('h3')?.textContent || '').toLowerCase();
        const artist = (card.querySelector('.meta')?.textContent || '').toLowerCase();
        return title.includes(q) || artist.includes(q);
      }

      function applyFilter(genre, q=''){
        let visible = 0;
        cards.forEach(c => {
          const g = c.getAttribute('data-genre');
          const genreMatch = (genre === 'all' || g === genre);
          const queryMatch = matchesQuery(c, q);
          const show = genreMatch && queryMatch;
          c.style.display = show ? '' : 'none';
          if(show) visible++;
        });
        noResults.style.display = visible ? 'none' : '';
      }

      select.addEventListener('change', () => applyFilter(select.value, search.value));
      chips.forEach(ch => ch.addEventListener('click', () => {
        const g = ch.getAttribute('data-genre');
        select.value = g === 'all' ? 'all' : g;
        applyFilter(select.value, search.value);
      }));
      search.addEventListener('input', () => applyFilter(select.value, search.value));

      // Pause other audios when one plays
      document.addEventListener('play', function(e){
        const audios = document.querySelectorAll('audio');
        audios.forEach(a => { if(a !== e.target) a.pause(); });
      }, true);

      // initial apply
      applyFilter(select.value, '');
    })();

</script>

  <script>
    // Playlist: single robust handler that tries server-side add then falls back to localStorage.
    async function addToPlaylist(title, artist, src) {
        title = title || '';
        artist = artist || '';
        src = src || '';

        try {
          const res = await fetch(`manage_playlist.php?action=add&title=${encodeURIComponent(title)}&artist=${encodeURIComponent(artist)}&src=${encodeURIComponent(src)}`, { credentials: 'same-origin' });
          const text = await res.text();
          if (text.trim() === 'Success') {
            alert('Saved to your account!');
            return;
          }
          // If server returned something else, fall back to localStorage and show server message
          console.warn('manage_playlist response:', text);
        } catch (e) {
          console.warn('manage_playlist failed:', e);
        }

      // Fallback: save to localStorage
      try {
        const key = 'xhey_playlist';
        const list = JSON.parse(localStorage.getItem(key) || '[]');
        if (src && list.some(s => s.src === src)) {
          alert('Song is already in your playlist!');
          return;
        }
        list.push({ title, artist, src });
        localStorage.setItem(key, JSON.stringify(list));
        alert((title || 'Song') + ' added to playlist (saved locally).');
      } catch (e) {
        alert('Unable to save playlist.');
      }
    }

    // Inject an action area under each song card's controls row: playlist button, like button, and stats
    (function injectButtons(){
      const cards = document.querySelectorAll('.song-card');
      const incremented = new Set();
      cards.forEach(card => {
        const controls = card.querySelector('.controls-row');
        if (!controls) return;

        const next = controls.nextElementSibling;
        if (next && next.classList && next.classList.contains('add-playlist-action')) return;

        const title = (card.querySelector('.song-title')?.textContent || card.querySelector('h3')?.textContent || '').trim();
        let artist = '';
        const artistSpan = card.querySelector('.artist-name');
        if (artistSpan) artist = artistSpan.textContent.trim();
        else {
          const meta = card.querySelector('.meta')?.textContent || '';
          const parts = meta.split('•');
          if (parts.length) artist = parts[0].replace('Artist:', '').trim();
        }

        const audio = controls.querySelector('audio');
        const src = audio ? (audio.getAttribute('src') || '') : '';
        const key = src || (title + '|' + artist);

        const wrapper = document.createElement('div');
        wrapper.className = 'add-playlist-action';
        wrapper.style.display = 'flex';
        wrapper.style.flexWrap = 'wrap';
        wrapper.style.gap = '0.5rem';
        wrapper.style.marginTop = '0.5rem';
        wrapper.style.alignItems = 'center';

        // Playlist button
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn small outline add-playlist-btn';
        btn.textContent = '+ Playlist';
        btn.addEventListener('click', () => addToPlaylist(title, artist, src));

        // Like button and likes count
        const likeBtn = document.createElement('button');
        likeBtn.type = 'button';
        likeBtn.className = 'btn small outline like-btn';
        likeBtn.textContent = '♡ Like';

        const likesSpan = document.createElement('span');
        likesSpan.className = 'likes-count';
        likesSpan.style.fontSize = '0.9rem';
        likesSpan.textContent = '0';

        likeBtn.addEventListener('click', async () => {
          try {
            const res = await fetch(`manage_song.php?action=like&key=${encodeURIComponent(key)}`, { credentials: 'same-origin' });
            const json = await res.json();
            if (!json.ok) {
              if (res.status === 401) { alert('Please sign in to like songs.'); return; }
              throw new Error(json.error || 'Like failed');
            }
            likesSpan.textContent = json.likes;
            likeBtn.textContent = json.liked ? '♥ Liked' : '♡ Like';
          } catch (e) {
            alert('Unable to like song');
            console.warn(e);
          }
        });

        // Listens count
        const listensSpan = document.createElement('span');
        listensSpan.className = 'listens-count';
        listensSpan.style.fontSize = '0.9rem';
        listensSpan.textContent = '0 listens';

        // Populate initial stats
        fetch(`manage_song.php?action=get&key=${encodeURIComponent(key)}`, { credentials: 'same-origin' })
          .then(r => r.json())
          .then(j => {
            if (j && j.ok) {
              likesSpan.textContent = j.likes;
              listensSpan.textContent = j.listens + ' listens';
            }
          }).catch(() => {});

        // Increment listens on first play per page
        if (audio) {
          audio.addEventListener('play', async () => {
            if (incremented.has(key)) return;
            incremented.add(key);
            try {
              const res = await fetch(`manage_song.php?action=listen&key=${encodeURIComponent(key)}`, { credentials: 'same-origin' });
              const json = await res.json();
              if (json && json.ok) listensSpan.textContent = json.listens + ' listens';
            } catch (e) { console.warn(e); }
          });
        }

        wrapper.appendChild(btn);
        wrapper.appendChild(likeBtn);
        wrapper.appendChild(likesSpan);
        wrapper.appendChild(listensSpan);

        controls.insertAdjacentElement('afterend', wrapper);
      });
    })();
  </script>
</body>
</html>