<?php
// Session Security Helper
// Include this file after session_start() in all protected pages

// 1. Session Timeout (30 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

// 2. Session Regeneration (every 5 minutes)
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 300) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// 3. Browser Fingerprint Check (prevent session hijacking)
$current_fingerprint = md5($_SERVER['HTTP_USER_AGENT'] . $_SERVER['REMOTE_ADDR']);
if (!isset($_SESSION['fingerprint'])) {
    $_SESSION['fingerprint'] = $current_fingerprint;
} else if ($_SESSION['fingerprint'] !== $current_fingerprint) {
    session_unset();
    session_destroy();
    header("Location: login.php?security=invalid");
    exit();
}
?>
