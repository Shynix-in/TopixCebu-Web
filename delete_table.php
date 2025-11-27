<?php
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['table_id'])) {
    $table_id = intval($_POST['table_id']);

    $stmt = $conn->prepare("DELETE FROM tables WHERE table_id = ?");
    $stmt->bind_param("i", $table_id);

    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "✅ Table deleted successfully.";
        $_SESSION['flash_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "❌ Failed to delete table.";
        $_SESSION['flash_type'] = "error";
    }

    $stmt->close();
} else {
    $_SESSION['flash_message'] = "⚠️ Invalid request.";
    $_SESSION['flash_type'] = "error";
}

// Redirect back to tables page
header("Location: tables.php");
exit();
