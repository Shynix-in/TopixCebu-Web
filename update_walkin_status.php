<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $walk_in_id = intval($_POST['walk_in_id']);
    $status_id  = intval($_POST['status_id']);

    if ($walk_in_id > 0 && $status_id > 0) {
        // ✅ Update walk-in status
        $stmt = $conn->prepare("UPDATE walk_ins SET status_id = ?, updated_at = NOW() WHERE walk_in_id = ?");
        $stmt->bind_param("ii", $status_id, $walk_in_id);

        if ($stmt->execute()) {
            // ✅ Get all tables linked to this walk-in
            $tableQuery = $conn->prepare("
                SELECT table_id 
                FROM walk_in_tables 
                WHERE walk_in_id = ?
            ");
            $tableQuery->bind_param("i", $walk_in_id);
            $tableQuery->execute();
            $result = $tableQuery->get_result();
            $tables = $result->fetch_all(MYSQLI_ASSOC);
            $tableQuery->close();

            if (!empty($tables)) {
                foreach ($tables as $t) {
                    $table_id = $t['table_id'];

                    // ✅ Default: make tables Available (1)
                    $table_status_id = 1; // Available

                    // If walk-in is Reserved → set table to Reserved (2)
                    if ($status_id == 2) {  // Adjust ID if your Reserved is different
                        $table_status_id = 2; // Reserved
                    }

                    // If walk-in is Completed → also free the table (1)
                    if ($status_id == 3) { // Completed
                        $table_status_id = 1; // Available
                    }

                    // If Cancelled → also free the table (1)
                    if ($status_id == 4) { // Cancelled
                        $table_status_id = 1; // Available
                    }

                    // ✅ Update table status
                    $updateTable = $conn->prepare("UPDATE tables SET status_id = ? WHERE table_id = ?");
                    $updateTable->bind_param("ii", $table_status_id, $table_id);
                    $updateTable->execute();
                    $updateTable->close();
                }
            }

            $_SESSION['success'] = "Walk-in status updated.";
        } else {
            $_SESSION['error'] = "Failed to update status.";
        }

        $stmt->close();
    } else {
        $_SESSION['error'] = "Invalid request.";
    }

    // ✅ Redirect back to walkins.php
    header("Location: walkins.php");
    exit();
}

// Fallback if someone directly visits the file
header("Location: walkins.php");
exit();
