<?php
session_start(); 
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 60*60,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
unset($_SESSION['alogin'], $_SESSION['emplogin'], $_SESSION['eid'], $_SESSION['empid'], $_SESSION['csrf_token']);
session_destroy(); // destroy session
session_write_close();
header("location:../index.php");
exit;
?>
