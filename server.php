PHP

<?php
session_start();

// Helper to save/load data
function getData($file) {
    return json_decode(file_get_contents("data/$file.json"), true) ?: [];
}

function saveData($file, $data) {
    file_put_contents("data/$file.json", json_encode($data, JSON_PRETTY_PRINT));
}

// 1. ACCOUNT: SIGN UP
if (isset($_POST['action']) && $_POST['action'] == 'register') {
    $users = getData('users');
    $email = $_POST['email'];
    
    if (isset($users[$email])) {
        die("User already exists!");
    }

    $users[$email] = [
        'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
        'playlist' => []
    ];
    saveData('users', $users);
    $_SESSION['user'] = $email;
    header("Location: home.php");
}

// 2. ACCOUNT: SIGN IN
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    $users = getData('users');
    $email = $_POST['email'];

    if (isset($users[$email]) && password_verify($_POST['password'], $users[$email]['password'])) {
        $_SESSION['user'] = $email;
        header("Location: home.php");
    } else {
        die("Invalid login.");
    }
}

// 3. PLAYLIST: ADD SONG
if (isset($_GET['add_to_playlist'])) {
    if (!isset($_SESSION['user'])) die("Login required");
    
    $users = getData('users');
    $song_id = $_GET['song_id'];
    $user_email = $_SESSION['user'];

    if (!in_array($song_id, $users[$user_email]['playlist'])) {
        $users[$user_email]['playlist'][] = $song_id;
        saveData('users', $users);
    }
    echo "Added!";
}
?>