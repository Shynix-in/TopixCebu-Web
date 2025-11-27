<?php
session_start();
require 'config.php';

// Always return JSON
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in."
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $table_ids    = $_POST['table_ids'] ?? [];
    $walk_in_user = trim($_POST['walk_in_user']);
    $pax_count    = intval($_POST['pax_count']);
    $user_id      = $_SESSION['user_id'];

    // 🕒 Use given time or current time
    $walk_in_datetime = !empty($_POST['walk_in_datetime'])
        ? $_POST['walk_in_datetime']
        : date("Y-m-d H:i:s");

    if (!empty($table_ids) && !empty($walk_in_user) && $pax_count > 0) {

        // ✅ Always set status as "Reserved"
        $status_name = 'Reserved';
        $statusQuery = $conn->prepare("SELECT status_id FROM walk_ins_status WHERE status_name = ?");
        $statusQuery->bind_param("s", $status_name);
        $statusQuery->execute();
        $status_id = $statusQuery->get_result()->fetch_assoc()['status_id'];
        $statusQuery->close();

        // 🕐 Check table time conflict (1-hour buffer before/after)
        $check_conflict = $conn->prepare("
            SELECT COUNT(*) AS conflict_count
            FROM walk_ins w
            JOIN walk_in_tables wt ON w.walk_in_id = wt.walk_in_id
            WHERE wt.table_id IN (" . implode(',', array_map('intval', $table_ids)) . ")
            AND w.status_id IN (
                SELECT status_id FROM walk_ins_status WHERE status_name IN ('Reserved', 'Ongoing')
            )
            AND ABS(TIMESTAMPDIFF(MINUTE, w.walk_in_datetime, ?)) < 60
        ");
        $check_conflict->bind_param("s", $walk_in_datetime);
        $check_conflict->execute();
        $conflict = $check_conflict->get_result()->fetch_assoc()['conflict_count'];
        $check_conflict->close();

        if ($conflict > 0) {
            echo json_encode([
                "success" => false,
                "message" => "One or more selected tables are already reserved within 1 hour of this time."
            ]);
            exit();
        }

        // ✅ Proceed with insert
        $success = false;
        $walkin_number = '';

        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
                INSERT INTO walk_ins 
                (walk_in_user, walk_in_datetime, pax_count, status_id, user_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->bind_param("ssiii", $walk_in_user, $walk_in_datetime, $pax_count, $status_id, $user_id);
            $stmt->execute();
            $walk_in_id = $stmt->insert_id;
            $stmt->close();

            // Fetch the generated walkin_number
            $result = $conn->query("SELECT walkin_number FROM walk_ins WHERE walk_in_id = $walk_in_id");
            $walkin_number = $result->fetch_assoc()['walkin_number'];

            // Link selected tables
            foreach ($table_ids as $table_id) {
                $table_id = intval($table_id);
                $link = $conn->prepare("INSERT INTO walk_in_tables (walk_in_id, table_id) VALUES (?, ?)");
                $link->bind_param("ii", $walk_in_id, $table_id);
                $link->execute();
                $link->close();

                // Mark as reserved
                $update = $conn->prepare("UPDATE tables SET status_id = 2 WHERE table_id = ?");
                $update->bind_param("i", $table_id);
                $update->execute();
                $update->close();
            }

            $conn->commit();
            $success = true;

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode([
                "success" => false,
                "message" => "Database error: " . $e->getMessage()
            ]);
            exit();
        }

        if ($success) {
            echo json_encode([
                "success" => true,
                "walkin" => [
                    "walk_in_id"       => $walk_in_id,
                    "walkin_number"    => $walkin_number,
                    "walk_in_user"     => $walk_in_user,
                    "pax_count"        => $pax_count,
                    "tables"           => implode(", ", $table_ids),
                    "walk_in_datetime" => $walk_in_datetime,
                    "status_id"        => $status_id,
                    "status_name"      => "Reserved"
                ]
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Failed to seat guest."
            ]);
        }

    } else {
        echo json_encode([
            "success" => false,
            "message" => "Invalid input."
        ]);
    }
    exit();
}
?>
