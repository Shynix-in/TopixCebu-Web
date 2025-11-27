<?php

$host = "localhost";  
$username = "u987478351_Shynix";  
$password = "0X1=lovesongs"; 
$database = "u987478351_topix_db";  

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn)  {
    die("Connection failed: " . mysqli_connect_error());
}

// Force Manila timezone for PHP
date_default_timezone_set('Asia/Manila');

// Optional: also set MySQL timezone
mysqli_query($conn, "SET time_zone = '+08:00';");
?>
