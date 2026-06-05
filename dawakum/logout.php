<?php
// logout.php — Ends the session and redirects to login page

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/auth.php';

logoutUser();
header('Location: ' . APP_URL . '/index.php?msg=logged_out');
exit;
