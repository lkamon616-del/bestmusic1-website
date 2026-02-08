<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);
// Central connection / helpers for the app
// - starts session
// - exposes helpers for JSON-backed storage (users/songs)
// - optional PDO connection via constants or env vars

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Check for Remember Me token if user is not already logged in
if (!isset($_SESSION['user']) && isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_email'])) {
	$email = $_COOKIE['remember_email'];
	$token = $_COOKIE['remember_token'];
	$user = get_user_by_email_db($email);
	
	if ($user) {
		// Check if token matches and hasn't expired
		if (isset($user['remember_token']) && $user['remember_token'] === $token && 
			isset($user['remember_expiry']) && $user['remember_expiry'] > time()) {
			// Token is valid, restore session
			$_SESSION['user'] = $email;
		}
	}
}

// Locate users.json and songs.json — prefer project root for backward compatibility,
// otherwise use data/ directory.
$root = __DIR__;
$users_file = file_exists($root . '/users.json') ? $root . '/users.json' : $root . '/data/users.json';
$songs_file = file_exists($root . '/songs.json') ? $root . '/songs.json' : $root . '/data/songs.json';

// Ensure files exist
if (!file_exists($users_file)) {
	file_put_contents($users_file, json_encode(new stdClass()));
}
if (!file_exists($songs_file)) {
	file_put_contents($songs_file, json_encode([]));
}

function get_users() {
	global $users_file;
	$raw = @file_get_contents($users_file);
	$data = json_decode($raw, true);
	$users = is_array($data) ? $data : [];
	
	// Ensure all users have created_at timestamp
	$updated = false;
	foreach ($users as $email => &$user) {
		if (!isset($user['created_at'])) {
			$user['created_at'] = date('Y-m-d H:i:s');
			$updated = true;
		}
	}
	
	// Save if we added missing created_at fields
	if ($updated) {
		save_users($users);
	}
	
	return $users;
}

function save_users(array $users) {
	global $users_file;
	file_put_contents($users_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function get_songs() {
	global $songs_file;
	$raw = @file_get_contents($songs_file);
	$data = json_decode($raw, true);
	return is_array($data) ? $data : [];
}

function save_songs(array $songs) {
	global $songs_file;
	file_put_contents($songs_file, json_encode($songs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Database configuration
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'xheymusic');
if (!defined('DB_USER')) define('DB_USER', 'root@localhost');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Global PDO connection
$_pdo_connection = null;

// PDO connection function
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
		
		// Create xheymusic_users table if it doesn't exist
		$_pdo_connection->exec("
			CREATE TABLE IF NOT EXISTS xheymusic_users (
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
			)
		");
		
		return $_pdo_connection;
	} catch (Exception $e) {
		return null;
	}
}

// Database user functions
function get_users_db() {
	$pdo = pdo_connect();
	if (!$pdo) return [];
	
	try {
		$stmt = $pdo->query("SELECT * FROM xheymusic_users");
		$rows = $stmt->fetchAll();
		
		$users = [];
		foreach ($rows as $row) {
			$users[$row['email']] = [
				'username' => $row['username'],
				'password' => $row['password'],
				'remember_token' => $row['remember_token'],
				'remember_expiry' => $row['remember_expiry'],
				'playlist' => json_decode($row['playlist'], true) ?: [],
				'likes' => json_decode($row['likes'], true) ?: [],
				'created_at' => $row['created_at']
			];
		}
		return $users;
	} catch (Exception $e) {
		return [];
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
			'username' => $row['username'],
			'password' => $row['password'],
			'remember_token' => $row['remember_token'],
			'remember_expiry' => $row['remember_expiry'],
			'playlist' => json_decode($row['playlist'], true) ?: [],
			'likes' => json_decode($row['likes'], true) ?: [],
			'created_at' => $row['created_at']
		];
	} catch (Exception $e) {
		return null;
	}
}

function create_user_db($email, $username, $password) {
	$pdo = pdo_connect();
	if (!$pdo) return false;
	
	try {
		$stmt = $pdo->prepare("INSERT INTO xheymusic_users (email, username, password, playlist, likes) VALUES (?, ?, ?, ?, ?)");
		$stmt->execute([$email, $username, $password, json_encode([]), json_encode([])]);
		return true;
	} catch (Exception $e) {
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

function clear_user_remember_token_db($email) {
	$pdo = pdo_connect();
	if (!$pdo) return false;
	
	try {
		$stmt = $pdo->prepare("UPDATE xheymusic_users SET remember_token = NULL, remember_expiry = NULL WHERE email = ?");
		$stmt->execute([$email]);
		return true;
	} catch (Exception $e) {
		return false;
	}
}

function require_login() {
	if (empty($_SESSION['user'])) {
		header('Location: sign in.php');
		exit;
	}
}

function sanitize($str) {
	return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Expose file paths for scripts that expect them
$GLOBALS['USERS_FILE'] = $users_file;
$GLOBALS['SONGS_FILE'] = $songs_file;

// End of file (no closing PHP tag to avoid accidental whitespace)

