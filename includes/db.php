<?php
$conn = mysqli_connect("localhost", "root", "", "cookie_db");

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
