<?php
require 'connect.php';

// Clear remember token from database
if (isset($_SESSION['user'])) {
	clear_user_remember_token_db($_SESSION['user']);
}

session_start();
session_unset();    // Clear all variables
session_destroy();  // Destroy the session

// Clear remember-me cookies
setcookie('remember_token', '', time() - 3600, '/', '', false, true);
setcookie('remember_email', '', time() - 3600, '/', '', false, true);

header("Location: sign in.php"); // Send them back to login
exit();