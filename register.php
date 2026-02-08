<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'xheymusic');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Global PDO connection
$_pdo_connection = null;

function pdo_connect() {
    global $_pdo_connection;

    if ($_pdo_connection !== null) {
        return $_pdo_connection;
    }

    $host = DB_HOST;
    $name = DB_NAME;
    $user = DB_USER;
    $pass = DB_PASS;

    try {
        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
        $_pdo_connection = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Ensure users table exists
        $_pdo_connection->exec(
            "CREATE TABLE IF NOT EXISTS xheymusic_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) UNIQUE NOT NULL,
                username VARCHAR(255) NOT NULL,
                password VARCHAR(255) NOT NULL,
                remember_token VARCHAR(255),
                remember_expiry INT,
                playlist JSON DEFAULT '[]',
                likes JSON DEFAULT '[]',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )"
        );

        return $_pdo_connection;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " pdo_connect error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_email_db($email) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM xheymusic_users WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) return null;

        return [
            'email' => $row['email'],
            'username' => $row['username'],
            'password' => $row['password'],
            'remember_token' => $row['remember_token'],
            'remember_expiry' => $row['remember_expiry'],
            'playlist' => json_decode($row['playlist'], true) ?: [],
            'likes' => json_decode($row['likes'], true) ?: [],
            'created_at' => $row['created_at']
        ];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_user_by_email_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_username_db($username) {
    $pdo = pdo_connect();
    if (!$pdo) return null;

    try {
        $stmt = $pdo->prepare("SELECT * FROM xheymusic_users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if (!$row) return null;

        return [
            'email' => $row['email'],
            'username' => $row['username'],
            'password' => $row['password'],
            'remember_token' => $row['remember_token'],
            'remember_expiry' => $row['remember_expiry'],
            'playlist' => json_decode($row['playlist'], true) ?: [],
            'likes' => json_decode($row['likes'], true) ?: [],
            'created_at' => $row['created_at']
        ];
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " get_user_by_username_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return null;
    }
}

function get_user_by_identifier_db($identifier) {
    $identifier = trim((string)$identifier);
    if (strpos($identifier, '@') !== false) {
        return get_user_by_email_db($identifier);
    }
    return get_user_by_username_db($identifier);
}

function create_user_db($email, $username, $password) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("INSERT INTO xheymusic_users (email, username, password, playlist, likes, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$email, $username, $password, json_encode([]), json_encode([])]);
        return true;
    } catch (Exception $e) {
        file_put_contents(__DIR__ . '/register_debug.log', date('c') . " create_user_db error: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return false;
    }
}

function update_user_remember_token_db($email, $token, $expiry) {
    $pdo = pdo_connect();
    if (!$pdo) return false;

    try {
        $stmt = $pdo->prepare("UPDATE xheymusic_users SET remember_token = ?, remember_expiry = ? WHERE email = ?");
        $stmt->execute([$token, $expiry, $email]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

$error = '';
$success = '';

// Handle Sign Up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signup') {
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email.';
    } elseif (!$username || strlen($username) < 2) {
        $error = 'Username must be at least 2 characters.';
    } elseif (!$password || strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if user exists
        $existing_user = get_user_by_email_db($email);
        if ($existing_user) {
            $error = 'Email already registered. Try signing in instead.';
        } else {
            // Create new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            if (create_user_db($email, $username, $hashed_password)) {
                $_SESSION['user'] = $email;
                header('Location: home.php');
                exit;
            } else {
                $error = 'Failed to create account. Please try again.';
            }
        }
    }
}

// Handle Sign In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'signin') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) ? true : false;

    // Validation
    if (!$email) {
        $error = 'Please provide your email or username.';
    } elseif (strpos($email, '@') !== false && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (!$password) {
        $error = 'Password is required.';
    } else {
        // Verify user
        $user = get_user_by_identifier_db($email);
        if ($user && password_verify($password, $user['password'])) {
            // Use email as canonical session identifier
            $_SESSION['user'] = $user['email'];
            
            // Handle Remember Me - set persistent cookie for 30 days
            if ($remember_me) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                
                // Store token in database
                update_user_remember_token_db($user['email'], $token, $expiry);
                
                // Set cookie
                setcookie('remember_token', $token, $expiry, '/', '', false, true);
                setcookie('remember_email', $user['email'], $expiry, '/', '', false, true);
            }
            
            header('Location: home.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

// If already signed in, redirect to home
if (isset($_SESSION['user'])) {
    header('Location: home.php');
    exit;
}

// Display error if there is one
if ($error) {
    $_SESSION['form_error'] = $error;
    // Redirect back to appropriate form based on action
    $action = $_POST['action'] ?? 'signin';
    if ($action === 'signup') {
        header('Location: sign up.php?error=' . urlencode($error));
    } else {
        header('Location: sign in.php?error=' . urlencode($error));
    }
    exit;
}

// Fallback: redirect to home if no action
header('Location: home.php');
exit;
?>
