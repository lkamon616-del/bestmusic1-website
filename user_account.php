<?php
require 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header('Location: sign in.php');
    exit;
}

$email = $_SESSION['user'];
$users = get_users();
$currentUser = $users[$email] ?? null;

if (!$currentUser) {
    session_destroy();
    header('Location: sign in.php');
    exit;
}

// Ensure profile pictures directory exists
$profilePicDir = __DIR__ . '/uploads/profiles';
if (!is_dir($profilePicDir)) {
    mkdir($profilePicDir, 0755, true);
}

// Get user stats
$username = $currentUser['username'] ?? explode('@', $email)[0];
$joinedAt = $currentUser['created_at'] ?? 'Unknown';
$playlistCount = count($currentUser['playlist'] ?? []);
$likesCount = count($currentUser['likes'] ?? []);
$profilePicture = $currentUser['profile_picture'] ?? null;

// Handle profile picture upload
$uploadError = '';
$uploadSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_FILES['profile_picture']) || isset($_POST['cropped_image']))) {
    // Check if it's a cropped image (base64) or a regular file upload
    if (!empty($_POST['cropped_image'])) {
        // Handle base64 cropped image
        $croppedData = $_POST['cropped_image'];
        
        // Validate base64 data
        if (strpos($croppedData, 'data:image') === 0) {
            // Extract base64 data - handle different formats
            if (preg_match('/^data:image\/(\w+);base64,(.*)$/i', $croppedData, $matches)) {
                $imageType = $matches[1];
                $imageData = $matches[2];
                $data = base64_decode($imageData, true);
                
                if ($data === false) {
                    $uploadError = 'Invalid image data encoding.';
                } else {
                    // Generate unique filename
                    $filename = preg_replace('/[^a-z0-9]/i', '', md5($email . time())) . '.png';
                    $filepath = $profilePicDir . '/' . $filename;
                    
                    // Remove old profile picture if exists
                    if ($profilePicture && file_exists($profilePicDir . '/' . $profilePicture)) {
                        @unlink($profilePicDir . '/' . $profilePicture);
                    }
                    
                    // Save the cropped image
                    if (file_put_contents($filepath, $data) !== false) {
                        $currentUser['profile_picture'] = $filename;
                        $users[$email] = $currentUser;
                        save_users($users);
                        $profilePicture = $filename;
                        $uploadSuccess = 'Profile picture updated successfully!';
                    } else {
                        $uploadError = 'Failed to save file. Please check folder permissions.';
                    }
                }
            } else {
                $uploadError = 'Invalid image data format.';
            }
        } else {
            $uploadError = 'Invalid image data. Please try again.';
        }
    } elseif (isset($_FILES['profile_picture'])) {
        // Handle regular file upload (fallback if user uploads without cropping)
        $file = $_FILES['profile_picture'];
        
        // Validate file
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            $uploadError = 'Please select a file.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'File upload error. Please try again.';
        } else {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file['type'], $allowedTypes)) {
                $uploadError = 'Only JPEG, PNG, GIF, and WebP images are allowed.';
            } elseif ($file['size'] > $maxSize) {
                $uploadError = 'File size must be less than 5MB.';
            } else {
                // Generate unique filename
                $fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = preg_replace('/[^a-z0-9]/i', '', md5($email . time())) . '.' . $fileExt;
                $filepath = $profilePicDir . '/' . $filename;
                
                // Remove old profile picture if exists
                if ($profilePicture && file_exists($profilePicDir . '/' . $profilePicture)) {
                    @unlink($profilePicDir . '/' . $profilePicture);
                }
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $currentUser['profile_picture'] = $filename;
                    $users[$email] = $currentUser;
                    save_users($users);
                    $profilePicture = $filename;
                    $uploadSuccess = 'Profile picture updated successfully!';
                } else {
                    $uploadError = 'Failed to save file. Please try again.';
                }
            }
        }
    }
}

// Handle password change
$passwordError = '';
$passwordSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$currentPassword) {
        $passwordError = 'Current password is required.';
    } elseif (!$newPassword) {
        $passwordError = 'New password is required.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordError = 'New passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $passwordError = 'New password must be at least 6 characters.';
    } elseif (!password_verify($currentPassword, $currentUser['password'])) {
        $passwordError = 'Current password is incorrect.';
    } else {
        // Update password
        $currentUser['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        $users[$email] = $currentUser;
        save_users($users);
        $passwordSuccess = 'Password changed successfully!';
    }
}

// Load user's uploaded songs from database.json (if present)
$uploadedSongs = [];
$dbSongs = json_decode(@file_get_contents(__DIR__ . '/database.json'), true) ?: [];
foreach ($dbSongs as $s) {
    if (isset($s['uploader']) && $s['uploader'] === $email) {
        $uploadedSongs[] = $s;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - XHEYmusic</title>
    <link rel="icon" href="xheymusic_logo.png" type="logo/png image">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <style>
        .account-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .account-card {
            background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: 0 8px 28px rgba(0,0,0,0.5);
        }

        .account-card h3 {
            margin-bottom: 1rem;
            color: var(--accent);
        }

        .profile-section {
            grid-column: 1 / -1;
        }

        .profile-header {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            flex-shrink: 0;
            overflow: hidden;
            object-fit: cover;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-info {
            flex: 1;
        }

        .profile-info h2 {
            margin: 0 0 0.5rem 0;
            font-size: 1.8rem;
        }

        .profile-info .meta {
            margin: 0.25rem 0;
            font-size: 0.95rem;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .stat-box {
            background: rgba(255,255,255,0.03);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--muted);
            margin-top: 0.25rem;
        }

        .form-row {
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        label {
            font-size: 0.85rem;
            color: var(--muted);
            font-weight: 600;
        }

        input[type="password"],
        input[type="text"],
        input[type="email"] {
            padding: 0.65rem 0.75rem;
            border-radius: 8px;
            background: var(--panel);
            color: var(--text);
            border: 1px solid rgba(255,255,255,0.04);
            width: 100%;
            font-size: 0.95rem;
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(255,0,140,0.1);
        }

        .error {
            color: #ff6b6b;
            font-size: 0.85rem;
            margin-top: 0.35rem;
        }

        .success {
            color: #51cf66;
            font-size: 0.85rem;
            margin-top: 0.35rem;
        }

        .btn-group {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .btn {
            flex: 1;
        }

        /* Crop Modal Styles */
        .crop-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .crop-modal.active {
            display: flex;
        }

        .crop-modal-content {
            background: var(--panel);
            border-radius: var(--radius);
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
        }

        .crop-modal h3 {
            margin: 0;
            color: var(--accent);
            font-size: 1.3rem;
        }

        .crop-container {
            flex: 1;
            overflow: auto;
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
        }

        #cropImage {
            max-width: 100%;
            max-height: 100%;
        }

        .crop-controls {
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .crop-controls .btn {
            padding: 0.65rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .crop-controls .btn.primary {
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            color: white;
        }

        .crop-controls .btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(233, 29, 199, 0.4);
        }

        .crop-controls .btn.secondary {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .crop-controls .btn.secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        @media (max-width: 768px) {
            .account-container {
                grid-template-columns: 1fr;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .stat-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .crop-modal-content {
                padding: 1.5rem;
                width: 95%;
            }
        }
    </style>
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
                    <li><a href="logout.php" class="btn small">Log Out</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container section">
        <h1>My Account</h1>

        <!-- Profile Section -->
        <div class="account-container">
            <div class="account-card profile-section">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php if ($profilePicture): ?>
                            <img src="uploads/profiles/<?= htmlspecialchars($profilePicture) ?>" alt="<?= htmlspecialchars($username) ?>">
                        <?php else: ?>
                            <?= strtoupper(substr($username, 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div class="profile-info">
                        <h2><?= htmlspecialchars($username) ?></h2>
                        <div class="meta">📧 <?= htmlspecialchars($email) ?></div>
                        <div class="meta">📅 Joined <?= date('F d, Y \\a\\t H:i', strtotime($joinedAt)) ?></div>
                        
                        <div class="stat-grid">
                            <div class="stat-box">
                                <div class="stat-number"><?= $playlistCount ?></div>
                                <div class="stat-label">Playlists</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number"><?= $likesCount ?></div>
                                <div class="stat-label">Liked Songs</div>
                            </div>
                            <div class="stat-box">
                                <div class="stat-number">∞</div>
                                <div class="stat-label">Listener</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Change Password Section -->
            <div class="account-card">
                <h3>Change Password</h3>
                
                <?php if ($passwordSuccess): ?>
                    <div class="success"><?= htmlspecialchars($passwordSuccess) ?></div>
                <?php endif; ?>

                <?php if ($passwordError): ?>
                    <div class="error"><?= htmlspecialchars($passwordError) ?></div>
                <?php endif; ?>

                <form method="POST" action="user_account.php" novalidate>
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-row">
                        <label for="current_password">Current Password</label>
                        <input 
                            id="current_password" 
                            name="current_password" 
                            type="password" 
                            placeholder="Enter current password" 
                            required 
                            minlength="6"
                        />
                    </div>

                    <div class="form-row">
                        <label for="new_password">New Password</label>
                        <input 
                            id="new_password" 
                            name="new_password" 
                            type="password" 
                            placeholder="Enter new password" 
                            required 
                            minlength="6"
                        />
                    </div>

                    <div class="form-row">
                        <label for="confirm_password">Confirm New Password</label>
                        <input 
                            id="confirm_password" 
                            name="confirm_password" 
                            type="password" 
                            placeholder="Confirm new password" 
                            required 
                            minlength="6"
                        />
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn primary">Update Password</button>
                        <a href="home.php" class="btn outline">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- Profile Picture Upload Section -->
            <div class="account-card">
                <h3>Profile Picture</h3>
                
                <?php if ($uploadSuccess): ?>
                    <div class="success"><?= htmlspecialchars($uploadSuccess) ?></div>
                <?php endif; ?>

                <?php if ($uploadError): ?>
                    <div class="error"><?= htmlspecialchars($uploadError) ?></div>
                <?php endif; ?>

                <form method="POST" action="user_account.php" enctype="multipart/form-data" novalidate id="profileForm">
                    <input type="hidden" name="cropped_image" id="croppedImage" value="">
                    
                    <div class="form-row">
                        <label for="profile_picture">Choose Image</label>
                        <input 
                            id="profile_picture" 
                            name="profile_picture" 
                            type="file" 
                            accept="image/jpeg,image/png,image/gif,image/webp"
                            style="padding: 0.65rem 0.75rem; border-radius: 8px; background: var(--panel); color: var(--text); border: 1px solid rgba(255,255,255,0.04); cursor: pointer;"
                        />
                        <small style="color: var(--muted); font-size: 0.8rem; margin-top: 0.25rem;">Formats: JPEG, PNG, GIF, WebP (Max 5MB)</small>
                    </div>

                    <div class="btn-group">
                        <button type="button" class="btn primary" id="uploadBtn" style="display: none;">Upload Picture</button>
                        <button type="button" class="btn primary" id="cropBtn" style="display: none;" title="Open cropping tool">Crop & Upload</button>
                    </div>
                </form>

                <?php if ($profilePicture): ?>
                    <div style="margin-top: 1rem;">
                        <p style="color: var(--muted); font-size: 0.9rem; margin-bottom: 0.75rem;">Current picture:</p>
                        <img src="uploads/profiles/<?= htmlspecialchars($profilePicture) ?>" alt="<?= htmlspecialchars($username) ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                    </div>
                <?php endif; ?>
            </div>

            <!-- Account Info Section -->
            <div class="account-card">
                <h3>Account Information</h3>
                
                <div class="form-row">
                    <label>Username</label>
                    <input type="text" value="<?= htmlspecialchars($username) ?>" disabled />
                    <small style="color: var(--muted); font-size: 0.8rem; margin-top: 0.25rem;">Contact support to change your username</small>
                </div>

                <div class="form-row">
                    <label>Email</label>
                    <input type="email" value="<?= htmlspecialchars($email) ?>" disabled />
                    <small style="color: var(--muted); font-size: 0.8rem; margin-top: 0.25rem;">Contact support to change your email</small>
                </div>

                <div class="form-row">
                    <label>Account Created</label>
                    <input type="text" value="<?= date('F d, Y \\a\\t H:i', strtotime($joinedAt)) ?>" disabled />
                </div>

                <div class="btn-group">
                    <a href="logout.php" class="btn outline">Sign Out</a>
                </div>
            </div>

            <!-- Playlists Section -->
            <div class="account-card">
                <h3>My Playlists</h3>
                
                <?php if ($playlistCount === 0): ?>
                    <p style="color: var(--muted);">No playlists yet. <a href="songs.php" style="color: var(--accent); text-decoration: none;">Browse songs</a> to create one!</p>
                <?php else: ?>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <?php foreach (array_slice($currentUser['playlist'], 0, 5) as $song): ?>
                            <li style="padding: 0.5rem 0; border-bottom: 1px solid rgba(255,255,255,0.04); color: var(--muted);">
                                <strong><?= htmlspecialchars($song['title'] ?? 'Unknown') ?></strong><br>
                                <small><?= htmlspecialchars($song['artist'] ?? 'Unknown Artist') ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($playlistCount > 5): ?>
                        <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0.75rem;">
                            ... and <?= $playlistCount - 5 ?> more songs
                        </p>
                    <?php endif; ?>
                    <a href="playlists.php" class="btn outline" style="display: inline-block; margin-top: 1rem;">View All Playlists</a>
                <?php endif; ?>
            </div>

            <!-- Liked Songs Section -->
            <div class="account-card">
                <h3>My Liked Songs</h3>
                
                <?php if ($likesCount === 0): ?>
                    <p style="color: var(--muted);">No liked songs yet. <a href="songs.php" style="color: var(--accent); text-decoration: none;">Like songs</a> to see them here!</p>
                <?php else: ?>
                    <p style="color: var(--muted); margin-bottom: 1rem;">You have liked <strong><?= $likesCount ?></strong> songs.</p>
                    <a href="songs.php" class="btn outline">View All Liked Songs</a>
                <?php endif; ?>
            </div>

            <!-- Uploaded Songs Section -->
            <div class="account-card">
                <h3>My Uploads</h3>

                <?php if (empty($uploadedSongs)): ?>
                    <p style="color: var(--muted);">You haven't uploaded any songs yet. <a href="upload.php" style="color: var(--accent); text-decoration: none;">Upload a song</a> to see it here.</p>
                <?php else: ?>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <?php foreach (array_slice($uploadedSongs, 0, 5) as $song): ?>
                            <li style="padding: 0.5rem 0; border-bottom: 1px solid rgba(255,255,255,0.04); color: var(--muted);">
                                <strong><?= htmlspecialchars($song['title'] ?? 'Untitled') ?></strong><br>
                                <small><?= htmlspecialchars($song['artist'] ?? 'Unknown Artist') ?></small>
                                <div style="margin-top:0.5rem;">
                                    <audio controls preload="none" src="<?= htmlspecialchars($song['src']) ?>"></audio>
                                    <button class="delete-upload-btn" data-song-id="<?= htmlspecialchars($song['id'] ?? '') ?>" style="background: rgba(255,0,0,0.2); color: #ff6b6b; border: 1px solid #ff6b6b; padding: 0.3rem 0.5rem; border-radius: 4px; cursor: pointer; font-size: 0.8rem; margin-left: 0.5rem;">Delete</button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($uploadedSongs) > 5): ?>
                        <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0.75rem;">... and <?= count($uploadedSongs) - 5 ?> more uploaded tracks</p>
                    <?php endif; ?>
                    <a href="upload.php" class="btn outline" style="display: inline-block; margin-top: 1rem;">Upload More</a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Mobile nav toggle
        (function(){
            const btn = document.querySelector('.nav-toggle');
            const nav = document.getElementById('main-nav');
            btn.addEventListener('click', () => {
            <!-- Crop Modal -->
    <div class="crop-modal" id="cropModal">
        <div class="crop-modal-content">
            <h3>Crop Your Profile Picture</h3>
            <div class="crop-container">
                <img id="cropImage" src="" alt="Image to crop">
            </div>
            <div class="crop-controls">
                <button type="button" class="btn secondary" id="rotateCropBtn">↻ Rotate</button>
                <button type="button" class="btn secondary" id="resetCropBtn">↺ Reset</button>
                <button type="button" class="btn secondary" id="cancelCropBtn">Cancel</button>
                <button type="button" class="btn primary" id="confirmCropBtn">Crop & Upload</button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script>
        let cropper = null;
        let selectedFile = null;

        const fileInput = document.getElementById('profile_picture');
        const cropBtn = document.getElementById('cropBtn');
        const uploadBtn = document.getElementById('uploadBtn');
        const cropModal = document.getElementById('cropModal');
        const cropImage = document.getElementById('cropImage');
        const croppedImageInput = document.getElementById('croppedImage');
        const profileForm = document.getElementById('profileForm');

        // Validate DOM elements exist
        if (!fileInput || !cropModal || !profileForm) {
            console.error('Required DOM elements not found');
        }

        // Show crop modal when file is selected
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            selectedFile = file;

            // Validate file
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            const maxSize = 5 * 1024 * 1024; // 5MB

            if (!allowedTypes.includes(file.type)) {
                alert('Only JPEG, PNG, GIF, and WebP images are allowed.');
                fileInput.value = '';
                cropBtn.style.display = 'none';
                uploadBtn.style.display = 'none';
                return;
            }

            if (file.size > maxSize) {
                alert('File size must be less than 5MB.');
                fileInput.value = '';
                cropBtn.style.display = 'none';
                uploadBtn.style.display = 'none';
                return;
            }

            // Read file and show crop modal
            const reader = new FileReader();
            reader.onload = function(event) {
                cropImage.src = event.target.result;
                cropModal.classList.add('active');

                // Initialize cropper if not already done
                if (cropper) {
                    cropper.destroy();
                }

                // Add slight delay to ensure image is loaded
                setTimeout(function() {
                    cropper = new Cropper(cropImage, {
                        aspectRatio: 1, // Square for profile pictures
                        viewMode: 1,
                        autoCropArea: 0.8,
                        responsive: true,
                        restore: true,
                        guides: true,
                        center: true,
                        highlight: true,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: true,
                    });
                }, 100);
            };
            reader.readAsDataURL(file);

            cropBtn.style.display = 'inline-block';
            uploadBtn.style.display = 'none';
        });

        // Rotate button
        document.getElementById('rotateCropBtn').addEventListener('click', function() {
            if (cropper) {
                cropper.rotate(45);
            }
        });

        // Reset button
        document.getElementById('resetCropBtn').addEventListener('click', function() {
            if (cropper) {
                cropper.reset();
            }
        });

        // Crop button - just ensure modal is visible (modal opens automatically on file select)
        document.getElementById('cropBtn').addEventListener('click', function() {
            if (!cropModal.classList.contains('active')) {
                cropModal.classList.add('active');
            }
        });

        // Cancel button
        document.getElementById('cancelCropBtn').addEventListener('click', function() {
            cropModal.classList.remove('active');
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            fileInput.value = '';
            cropBtn.style.display = 'none';
            croppedImageInput.value = '';
        });

        // Confirm crop button
        document.getElementById('confirmCropBtn').addEventListener('click', function() {
            if (!cropper) {
                alert('Cropper not initialized. Please try again.');
                return;
            }

            try {
                const canvas = cropper.getCroppedCanvas({
                    maxWidth: 500,
                    maxHeight: 500,
                    fillColor: '#fff',
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });

                // Convert canvas directly to base64
                const croppedImageData = canvas.toDataURL('image/png');
                
                if (!croppedImageData) {
                    alert('Failed to process image. Please try again.');
                    return;
                }

                // Store cropped image as base64
                croppedImageInput.value = croppedImageData;
                
                // Close modal
                cropModal.classList.remove('active');
                if (cropper) {
                    cropper.destroy();
                    cropper = null;
                }

                // Submit form with a small delay to ensure value is set
                setTimeout(function() {
                    profileForm.submit();
                }, 50);
            } catch (error) {
                console.error('Crop error:', error);
                alert('Error processing image: ' + error.message);
            }
        });

        // Keep existing navigation toggle functionality
        (function() {
            const btn = document.querySelector('.nav-toggle');
            const nav = document.querySelector('.main-nav');
            
            if (btn) {
                btn.addEventListener('click', function() {
                    const expanded = btn.getAttribute('aria-expanded') === 'true';
                    btn.setAttribute('aria-expanded', String(!expanded));
                    nav.classList.toggle('open');
                    btn.textContent = expanded ? '☰' : '✕';
                });
            }
        })();

        // Delete uploaded song handler
        (function() {
            const deleteButtons = document.querySelectorAll('.delete-upload-btn');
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
    </script>
</body>
</html>