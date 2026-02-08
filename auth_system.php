<?php
session_start();
$users_file = 'users.json';

// Initialize file if it doesn't exist
if (!file_exists($users_file)) {
    file_put_contents($users_file, json_encode([]));
}

function get_users() {
    global $users_file;
    return json_decode(file_get_contents($users_file), true);
}

// SIGN UP LOGIC
if (isset($_POST['signup'])) {
    $users = get_users();
    $email = $_POST['email'];
    
    if (!isset($users[$email])) {
        $users[$email] = [
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
            'playlist' => []
        ];
        file_put_contents($users_file, json_encode($users));
        $_SESSION['user'] = $email;
        header("Location: home.html");
    } else {
        echo "User already exists!";
    }
}

// SIGN IN LOGIC
if (isset($_POST['signin'])) {
    $users = get_users();
    $email = $_POST['email'];
    
    if (isset($users[$email]) && password_verify($_POST['password'], $users[$email]['password'])) {
        $_SESSION['user'] = $email;
        header("Location: home.html");
    } else {
        echo "Invalid credentials!";
    }
}
?>