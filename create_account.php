<?php
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstName = $_POST['first_name'];
    $lastName  = $_POST['last_name'];
    $email     = $_POST['email'];
    $role_id   = $_POST['role_id'];

    // Default password
    $tempPassword = "TempPass123!";
    $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $firstName, $lastName, $email, $hashedPassword, $role_id);
    $stmt->execute();

    // Go back to accounts page
    header("Location: accounts.php");
    exit;
}
?>
