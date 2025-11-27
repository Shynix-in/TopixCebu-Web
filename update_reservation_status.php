<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = $_POST['reservation_id'];
    $status_name = $_POST['status']; // From admin form
    $remarks = trim($_POST['remarks']);
    $invalid_reason = trim($_POST['invalid_reason'] ?? '');

    // 🔹 Get status_id by status name
    $statusQuery = $conn->prepare("SELECT status_id FROM reservation_status WHERE status_name = ?");
    $statusQuery->bind_param("s", $status_name);
    $statusQuery->execute();
    $statusRes = $statusQuery->get_result();
    $statusRow = $statusRes->fetch_assoc();
    $status_id = $statusRow['status_id'] ?? null;

    if (!$status_id) {
        die("Invalid status.");
    }

    // 🔹 Check current status and rejection count
    $checkQuery = $conn->prepare("
        SELECT status_id, is_locked, 
               (SELECT COUNT(*) FROM reservation_status_history 
                WHERE reservation_id = ? AND status_id = (SELECT status_id FROM reservation_status WHERE status_name = 'Rejected')) as rejection_count
        FROM reservations 
        WHERE reservation_id = ?
    ");
    $checkQuery->bind_param("ii", $reservation_id, $reservation_id);
    $checkQuery->execute();
    $checkRes = $checkQuery->get_result();
    $currentData = $checkRes->fetch_assoc();
    $current_status_id = $currentData['status_id'] ?? null;
    $rejection_count = $currentData['rejection_count'] ?? 0;

    // 🔹 Determine lock status based on rejection logic
    $is_locked = 0;
    
    if ($status_name === 'Rejected') {
        // If this is the second rejection, lock it permanently
        if ($rejection_count >= 1) {
            $is_locked = 1;
        } else {
            // First rejection - allow re-upload
            $is_locked = 0;
        }
    } elseif ($status_name === 'Completed') {
        // Completed reservations are locked
        $is_locked = 1;
    }

    // 🔹 Log status change in history table (if you have one)
    $historyInsert = $conn->prepare("
        INSERT INTO reservation_status_history (reservation_id, status_id, changed_at, changed_by)
        VALUES (?, ?, NOW(), ?)
    ");
    if ($historyInsert) {
        $admin_id = $_SESSION['user_id'];
        $historyInsert->bind_param("iii", $reservation_id, $status_id, $admin_id);
        $historyInsert->execute();
    }

    // 🔹 Update reservation record
    $query = $conn->prepare("
        UPDATE reservations 
        SET status_id = ?, remarks = ?, is_locked = ? 
        WHERE reservation_id = ?
    ");
    $query->bind_param("isii", $status_id, $remarks, $is_locked, $reservation_id);
    $query->execute();

    // 🔹 Adjust payment status based on reservation status
    $payment_status = match ($status_name) {
        'Pending' => 'Invalid',     // ✅ re-upload allowed
        'Reserved' => 'Confirmed',
        'Rejected' => ($is_locked ? 'Rejected' : 'Invalid'), // First rejection = Invalid (can re-upload), Second = Rejected
        'Completed' => 'Completed',
        default => 'Pending',
    };

    // 🔹 Update payment info (status + reason)
    $paymentUpdate = $conn->prepare("
        UPDATE payments 
        SET payment_status = ?, invalid_reason = ? 
        WHERE reservation_id = ?
    ");
    if ($paymentUpdate) {
        $paymentUpdate->bind_param("ssi", $payment_status, $invalid_reason, $reservation_id);
        $paymentUpdate->execute();
    }

    // ✅ Send email receipt asynchronously to avoid website crash
    if ($status_name === 'Reserved' || $payment_status === 'Confirmed') {
        $backendUrl = 'https://topixcebu.swuitapp.com/app_backend/send_payment_receipt.php';
    
        $payload = json_encode(['reservation_id' => $reservation_id]);
    
        $ch = curl_init($backendUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
    
        error_log("Email receipt response for #$reservation_id: " . $response . " | Error: " . $error);
    }

    // 🔹 Fetch user_id for notifications
    $userQuery = $conn->prepare("
        SELECT user_id, reservation_number 
        FROM reservations 
        WHERE reservation_id = ?
    ");
    $userQuery->bind_param("i", $reservation_id);
    $userQuery->execute();
    $userRes = $userQuery->get_result();
    $userRow = $userRes->fetch_assoc();
    $target_user_id = $userRow['user_id'] ?? null;
    $reservation_number = $userRow['reservation_number'] ?? $reservation_id;

    if ($target_user_id) {
        // 🔹 Create notification text
        $message = "Reservation $reservation_number is $status_name";
        if (!empty($remarks)) {
            $message .= "\nRemarks: $remarks";
        }
        
        // Add message for locked rejections
        if ($status_name === 'Rejected' && $is_locked) {
            $message .= "\nThis reservation has been permanently rejected and cannot be modified.";
        } elseif ($status_name === 'Rejected' && !$is_locked) {
            $message .= "\nYou may re-upload your payment proof.";
        }

        // 🔹 Insert notification record
        $notif_sql = "
            INSERT INTO notifications (user_id, reservation_id, message, type, status, sent_at)
            VALUES (?, ?, ?, 'Reservation Update', 'unread', NOW())
        ";
        $notif_stmt = $conn->prepare($notif_sql);
        $notif_stmt->bind_param("iis", $target_user_id, $reservation_id, $message);
        $notif_stmt->execute();

        // 🔹 Optional: push notification
        $pushFile = 'app_backend/send_push_notification.php';
        if (file_exists($pushFile)) {
            require_once $pushFile;

            $tokenQuery = $conn->prepare("SELECT fcm_token FROM users WHERE user_id = ?");
            $tokenQuery->bind_param("i", $target_user_id);
            $tokenQuery->execute();
            $tokenRes = $tokenQuery->get_result();
            $tokenRow = $tokenRes->fetch_assoc();
            $fcmToken = $tokenRow['fcm_token'] ?? null;

            if ($fcmToken && function_exists('sendPushNotification')) {
                try {
                    $pushMessage = "Reservation $reservation_number is $status_name";
                    $result = sendPushNotification($fcmToken, 'Reservation Update', $pushMessage);
                    if (!$result['success']) {
                        error_log("Push notification failed: " . ($result['error'] ?? 'unknown'));
                    }
                } catch (Throwable $e) {
                    error_log("Push notification exception: " . $e->getMessage());
                }
            }
        }
    }

    header("Location: reservations.php");
    exit();
}
?>