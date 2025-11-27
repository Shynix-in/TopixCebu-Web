<?php
require 'config.php';

$startDate = $_GET['start'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate   = $_GET['end'] ?? date('Y-m-d');

// Reservation trend
$sqlTrend = "
    SELECT DATE(reservation_datetime) AS date, COUNT(*) AS count
    FROM reservations
    WHERE DATE(reservation_datetime) BETWEEN ? AND ?
    GROUP BY DATE(reservation_datetime)
    ORDER BY date ASC
";
$stmt = $conn->prepare($sqlTrend);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$res = $stmt->get_result();

$trendData = [];
$totalRange = 0;
while ($row = $res->fetch_assoc()) {
    $trendData[] = $row;
    $totalRange += $row['count'];
}
$stmt->close();

echo json_encode([
    'trendData' => $trendData,
    'totalRange' => $totalRange
]);
