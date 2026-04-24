<?php
// Session start karna zaroori hai taaki usse band kiya ja sake
session_start();

// Saare session variables ko khali kar do
$_SESSION = array();

// Agar session cookie use ho rahi hai (jo ki hoti hi hai), toh usse bhi destroy karo
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finaly, session destroy kar do
session_destroy();

// User ko login page ya home page par redirect kar do
header("Location: login.php");
exit();
?>