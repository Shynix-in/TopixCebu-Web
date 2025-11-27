<?php
session_start();
require 'config.php';

$pendingQuery = "
    SELECT 
        r.reservation_number,
        COALESCE(NULLIF(r.guest_name, ''), CONCAT(u.first_name, ' ', u.last_name)) AS customer_name,
        DATE_FORMAT(r.reservation_datetime, '%h:%i %p') AS time,
        r.pax_count
    FROM reservations r
    LEFT JOIN users u ON r.user_id = u.user_id
    JOIN reservation_status s ON r.status_id = s.status_id
    WHERE s.status_name = 'Pending'
      AND DATE(r.reservation_datetime) >= CURDATE()
    ORDER BY r.reservation_datetime ASC
    LIMIT 5;
";

$pendingRes = $conn->query($pendingQuery);

if ($pendingRes->num_rows > 0): ?>
    <ul class="notifications-list">
        <?php while ($notif = $pendingRes->fetch_assoc()): ?>
            <li class="notification-item">
                <strong><?php echo htmlspecialchars($notif['customer_name']); ?></strong>
                — Table for <?php echo $notif['pax_count']; ?> at 
                <span class="time"><?php echo $notif['time']; ?></span><br>
                <small>Res. No: <?php echo htmlspecialchars($notif['reservation_number']); ?></small>
            </li>
        <?php endwhile; ?>
    </ul>
<?php else: ?>
    <p class="no-notifications">No pending reservations currently.</p>
<?php endif; ?>
