<?php
require 'config.php';

$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

$sql = "
    SELECT DATE(reservation_date) as date,
           COUNT(*) as reservations,
           SUM(pax_count) as guests
    FROM reservations
    WHERE DATE(reservation_date) BETWEEN ? AND ?
    GROUP BY DATE(reservation_date)
    ORDER BY date ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode($data);
?>
