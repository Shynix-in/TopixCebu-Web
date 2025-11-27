<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $table_id = intval($_POST['table_id']);
    $current_status = intval($_POST['current_status']);

    // Assuming: 1 = Available, 2 = Reserved
    $new_status = ($current_status == 1) ? 2 : 1;

    $stmt = $conn->prepare("UPDATE tables SET status_id = ? WHERE table_id = ?");
    $stmt->bind_param("ii", $new_status, $table_id);
    $stmt->execute();
    $stmt->close();

    header("Location: tables.php");
    exit();
} else {
    header("Location: tables.php");
    exit();
}
?>
