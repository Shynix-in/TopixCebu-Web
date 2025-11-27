<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
require 'config.php';

$chosenDatetime = $_POST['walk_in_datetime'] ?? date('Y-m-d H:i:s');
$chosenDatetime = mysqli_real_escape_string($conn, $chosenDatetime);
$chosenDate = date('Y-m-d', strtotime($chosenDatetime));
$dayEnd = "$chosenDate 23:59:59";

$availableTablesSql = "
    SELECT t.table_id, t.table_number
    FROM tables t
    WHERE t.table_id NOT IN (
        -- Reservations
        SELECT rt.table_id
        FROM reservation_tables rt
        JOIN reservations r ON rt.reservation_id = r.reservation_id
        JOIN reservation_status s ON r.status_id = s.status_id
        WHERE s.status_name IN ('Pending','Reserved')
          AND '$chosenDatetime' BETWEEN DATE_SUB(r.reservation_datetime, INTERVAL 1 HOUR) AND CONCAT(DATE(r.reservation_datetime),' 23:59:59')
        
        UNION

        -- Walk-ins
        SELECT wt.table_id
        FROM walk_in_tables wt
        JOIN walk_ins w ON wt.walk_in_id = w.walk_in_id
        JOIN walk_ins_status s2 ON w.status_id = s2.status_id
        WHERE s2.status_name IN ('Pending','Reserved')
          AND '$chosenDatetime' BETWEEN DATE_SUB(w.walk_in_datetime, INTERVAL 1 HOUR) AND CONCAT(DATE(w.walk_in_datetime),' 23:59:59')
    )
    ORDER BY CAST(t.table_number AS UNSIGNED)
";

$res = $conn->query($availableTablesSql);

if($res && $res->num_rows > 0){
    foreach($res->fetch_all(MYSQLI_ASSOC) as $t){
        echo "<label class='table-card'>
                <input type='checkbox' name='table_ids[]' value='{$t['table_id']}'>
                <span>Table {$t['table_number']}</span>
              </label>";
    }
} else {
    echo "<p style='color:red;'>No available tables at this time.</p>";
}
?>
