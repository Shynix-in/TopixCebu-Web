<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['save_business'])) {
    $business_id = $_POST['business_id'];
    $name = $_POST['name'];
    $address = $_POST['address'];
    $contact_number = $_POST['contact_number'];
    $email = $_POST['email'];
    $operating_hours = $_POST['operating_hours'];
    $social_links = $_POST['social_links'];
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("UPDATE business_info 
        SET name=?, address=?, contact_number=?, email=?, operating_hours=?, social_links=?, updated_by_user_id=?, updated_at=NOW() 
        WHERE business_id=?");
    $stmt->bind_param("ssssssii", $name, $address, $contact_number, $email, $operating_hours, $social_links, $user_id, $business_id);
    $stmt->execute();
}

header("Location: settings.php");
exit();
?>
