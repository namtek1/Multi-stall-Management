<?php
session_start();

// Clear all session data
$_SESSION = [];
session_unset();
session_destroy();

// Optional: clear session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Redirect based on user type (if needed)
// You can detect from GET param, or just send everyone to main index
if (isset($_GET['role']) && $_GET['role'] === 'admin') {
    header("Location: index.html"); // admin login button is on index.html
} else {
    header("Location: staff_login.php"); // staff login page
}

exit;
?>
