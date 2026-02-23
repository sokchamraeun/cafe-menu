<?php
require_once 'config/database.php';

logActivity('logout', 'User logged out');

// Destroy session
$_SESSION = array();
session_destroy();

// Redirect to login
redirect('login.php');
?>