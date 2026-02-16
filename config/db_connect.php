<?php
// Start session only if not already started and not in CLI mode
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    session_start();
}

$servername = "localhost";
$username = "root";
$password = "";
$db = "bethel_garments";

// PROCEDURAL METHOD
$conn = mysqli_connect($servername, $username, $password, $db);

if (!$conn) {
    die("Unable to connect to the server " .mysqli_connect_error());
}
?>