<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($query);

// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);

// === DATE RANGE HANDLING ===
$startDate = !empty($_GET['start']) ? $_GET['start'] : date('Y-m-d');
$endDate   = !empty($_GET['end']) ? $_GET['end'] : date('Y-m-d');
$viewBy    = $_GET['viewBy'] ?? 'daily';

// === DASHBOARD DATA ===
// Today's reservations
$sqlToday = "SELECT COUNT(*) AS total_today 
             FROM reservations 
             WHERE DATE(reservation_datetime) = CURDATE() 
             AND status_id != 3";
$todayRes = $conn->query($sqlToday)->fetch_assoc()['total_today'] ?? 0;

// Guests seated today (including both reservations and walk-ins)
$sqlSeated = "
    SELECT 
        (COALESCE((
            SELECT SUM(r.pax_count)
            FROM reservations r
            JOIN reservation_status rs ON r.status_id = rs.status_id
            WHERE DATE(r.reservation_datetime) = CURDATE()
              AND rs.status_name IN ('Reserved', 'Completed')
        ), 0) + 
        COALESCE((
            SELECT SUM(w.pax_count)
            FROM walk_ins w
            JOIN walk_ins_status ws ON w.status_id = ws.status_id
            WHERE DATE(w.walk_in_datetime) = CURDATE()
              AND ws.status_name IN ('Reserved', 'Completed')
        ), 0)) AS total_seated
";

$guestsSeated = $conn->query($sqlSeated)->fetch_assoc()['total_seated'] ?? 0;

// Available tables (excluding both reservations and walk-ins)
$sqlAvailable = "
    SELECT COUNT(*) AS available_tables
    FROM tables t
    WHERE t.table_id NOT IN (
        -- Exclude tables with active reservations
        SELECT rt.table_id
        FROM reservation_tables rt
        JOIN reservations r ON rt.reservation_id = r.reservation_id
        JOIN reservation_status s ON r.status_id = s.status_id
        WHERE s.status_name IN ('Reserved', 'Occupied')
        AND DATE(r.reservation_datetime) = CURDATE()
        
        UNION
        
        -- Exclude tables with active walk-ins
        SELECT wt.table_id
        FROM walk_in_tables wt
        JOIN walk_ins w ON wt.walk_in_id = w.walk_in_id
        JOIN walk_ins_status ws ON w.status_id = ws.status_id
        WHERE ws.status_name IN ('Reserved', 'Occupied')
        AND DATE(w.walk_in_datetime) = CURDATE()
    )
";
$availableTables = $conn->query($sqlAvailable)->fetch_assoc()['available_tables'] ?? 0;

// Total tables
$totalTablesRes = $conn->query("SELECT COUNT(*) AS total FROM tables")->fetch_assoc();
$totalTables = $totalTablesRes['total'] ?? 0;

// === RESERVATION TREND DATA ===
$trendData = [];
$totalRangeReservations = 0;

// Daily: generate all dates in range
if ($viewBy === 'daily') {
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1D'),
        (new DateTime($endDate))->modify('+1 day') // include end date
    );

    $allDates = [];
    foreach ($period as $date) {
        $allDates[$date->format('Y-m-d')] = 0;
    }

    $stmt = $conn->prepare("
        SELECT DATE(reservation_datetime) AS date, COUNT(*) AS count
        FROM reservations
        WHERE DATE(reservation_datetime) BETWEEN ? AND ?
        AND status_id != 3
        GROUP BY DATE(reservation_datetime)
        ORDER BY date ASC
    ");
    $stmt->bind_param("ss", $startDate, $endDate);
    $stmt->execute();
    $resTrend = $stmt->get_result();
    while ($row = $resTrend->fetch_assoc()) {
        $allDates[$row['date']] = (int)$row['count'];
        $totalRangeReservations += (int)$row['count'];
    }
    $stmt->close();

    $trendData = [
        'labels' => array_keys($allDates),
        'counts' => array_values($allDates)
    ];

} else {
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);

    $labels = [];
    $counts = [];

    if ($viewBy === 'weekly') {
        // Generate all week ranges within the date range
        $weeks = [];
        $period = new DatePeriod(clone $start, new DateInterval('P1W'), (clone $end)->modify('+1 week'));
        foreach ($period as $weekStart) {
            $weekEnd = (clone $weekStart)->modify('+6 days');
            if ($weekEnd > $end) $weekEnd = clone $end;
            $label = $weekStart->format('M j') . '–' . $weekEnd->format('j, Y');
            $key = $weekStart->format('oW'); // year-week
            $weeks[$key] = ['label' => $label, 'count' => 0];
        }

        // Fetch counts
        $stmt = $conn->prepare("
            SELECT YEAR(reservation_datetime) AS year, WEEK(reservation_datetime, 1) AS week, COUNT(*) AS count
            FROM reservations
            WHERE DATE(reservation_datetime) BETWEEN ? AND ?
            AND status_id != 3
            GROUP BY YEAR(reservation_datetime), WEEK(reservation_datetime, 1)
            ORDER BY YEAR(reservation_datetime), WEEK(reservation_datetime, 1)
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $resTrend = $stmt->get_result();

        while ($row = $resTrend->fetch_assoc()) {
            $key = sprintf("%d%02d", $row['year'], $row['week']);
            if (isset($weeks[$key])) {
                $weeks[$key]['count'] = (int)$row['count'];
            }
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();

        $labels = array_column($weeks, 'label');
        $counts = array_column($weeks, 'count');

    } elseif ($viewBy === 'monthly') {
        // Generate all months within the range
        $months = [];
        $period = new DatePeriod(clone $start, new DateInterval('P1M'), (clone $end)->modify('first day of next month'));
        foreach ($period as $monthStart) {
            $monthName = $monthStart->format('F Y');
            $key = $monthStart->format('Y-m');
            $months[$key] = ['label' => $monthName, 'count' => 0];
        }

        // Fetch counts
        $stmt = $conn->prepare("
            SELECT YEAR(reservation_datetime) AS year, MONTH(reservation_datetime) AS month, COUNT(*) AS count
            FROM reservations
            WHERE DATE(reservation_datetime) BETWEEN ? AND ?
            AND status_id != 3
            GROUP BY YEAR(reservation_datetime), MONTH(reservation_datetime)
            ORDER BY YEAR(reservation_datetime), MONTH(reservation_datetime)
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $resTrend = $stmt->get_result();

        while ($row = $resTrend->fetch_assoc()) {
            $key = sprintf("%04d-%02d", $row['year'], $row['month']);
            if (isset($months[$key])) {
                $months[$key]['count'] = (int)$row['count'];
            }
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();

        $labels = array_column($months, 'label');
        $counts = array_column($months, 'count');

    } else { // annually
        // Generate all years in range
        $years = [];
        for ($y = (int)$start->format('Y'); $y <= (int)$end->format('Y'); $y++) {
            $years[$y] = ['label' => $y, 'count' => 0];
        }

        $stmt = $conn->prepare("
            SELECT YEAR(reservation_datetime) AS year, COUNT(*) AS count
            FROM reservations
            WHERE DATE(reservation_datetime) BETWEEN ? AND ?
            AND status_id != 3
            GROUP BY YEAR(reservation_datetime)
            ORDER BY YEAR(reservation_datetime)
        ");
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $resTrend = $stmt->get_result();

        while ($row = $resTrend->fetch_assoc()) {
            if (isset($years[$row['year']])) {
                $years[$row['year']]['count'] = (int)$row['count'];
            }
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();

        $labels = array_column($years, 'label');
        $counts = array_column($years, 'count');
    }

    $trendData = [
        'labels' => $labels,
        'counts' => $counts
    ];
}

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Restaurant Dashboard - Topix</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0f0f0f 0%, #1e1e1e 100%);
            color: #f0f0f0;
            height: 100vh;
            display: flex;
        }

        /* Sidebar */
        nav {
            width: 280px;
            background: rgba(30, 30, 30, 0.95);
            backdrop-filter: blur(10px);
            display: flex;
            flex-direction: column;
            border-radius: 0 20px 20px 0;
            box-shadow: 4px 0 30px rgba(0, 0, 0, 0.5);
        }

        nav .brand {
            padding: 1.8rem 1.2rem;
            font-size: 1.8rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #333;
        }

        nav ul {
            list-style: none;
            padding: 1.5rem 1rem;
        }

        nav ul li {
            margin-bottom: 0.5rem;
        }

        nav ul li a {
            display: block;
            padding: 0.9rem 1.2rem;
            border-radius: 10px;
            text-decoration: none;
            color: #ddd;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        nav ul li a:hover,
        nav ul li a.active {
            background: linear-gradient(135deg, #a00000, #800000);
            color: #fff;
            transform: translateX(3px);
        }

        nav .footer {
            margin-top: auto;
            padding: 1.5rem 1rem;
            border-top: 1px solid #333;
            font-size: 0.95rem;
            color: #bbb;
        }

        nav .footer .user-name {
            font-weight: 600;
            margin: 0.5rem 0;
            font-size: 1.05rem;
            color: #fff;
        }

        nav .footer a {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, #800000, #a00000);
            color: #fff;
            padding: 0.75rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        nav .footer a:hover {
            background: linear-gradient(135deg, #a00000, #c00000);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        /* Main */
        main {
            flex: 1;
            padding: 2rem 2.5rem;
            overflow-y: auto;
        }

        main h2 {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: #fff;
            font-weight: 600;
            letter-spacing: -0.3px;
        }

        /* Dashboard Grid */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        main .card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
            transition: all 0.2s ease;
        }

        main .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.5);
        }

        main .card h3 {
            margin-bottom: 0.75rem;
            color: #ddd;
            font-size: 0.95rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        main .card p {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .text-blue { color: #e67e22; }
        .text-green { color: #6aaa64; }
        .text-purple { color: #9b59b6; }
        .text-orange { color: #5f9ea0; }

        /* Date Filter */
        .date-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1.25rem;
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
        }

        .date-filter label {
            font-weight: 500;
            color: #ddd;
            font-size: 0.95rem;
        }

        .date-filter input[type="date"],
        .date-filter select {
            padding: 0.65rem 1rem;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: rgba(40, 40, 40, 0.8);
            color: #f0f0f0;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .date-filter input[type="date"]:focus,
        .date-filter select:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        .date-filter select {
            cursor: pointer;
        }

        /* Charts Section */
        .charts-section {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
            margin-top: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            color: #fff;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .chart-card canvas {
            width: 100% !important;
            height: 350px !important;
        }

        /* Notifications Card */
        .notifications-card {
            margin-top: 1.5rem;
            padding: 1.5rem;
        }

        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .notifications-header .left-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notifications-header h3 {
            margin: 0;
            color: #fff;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .notifications-header .subtext {
            color: #999;
            font-weight: 400;
            font-size: 0.9rem;
        }

        .accent-bar {
            display: inline-block;
            width: 4px;
            height: 24px;
            background: linear-gradient(180deg, #eecd56, #d4b944);
            border-radius: 2px;
        }

        .view-all-link {
            color: #eecd56;
            font-size: 0.9rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
        }

        .view-all-link:hover {
            background: rgba(238, 205, 86, 0.1);
            color: #fff;
        }

        .notifications-list {
            list-style: none;
            padding: 0;
            margin-top: 0.75rem;
        }

        .notification-item {
            padding: 0.9rem 0;
            border-bottom: 1px solid #2a2a2a;
            color: #f0f0f0;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .notification-item:hover {
            padding-left: 0.5rem;
            background: rgba(40, 40, 40, 0.3);
            border-radius: 6px;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item .time {
            color: #eecd56;
            font-weight: 500;
        }

        .notification-item small {
            color: #888;
            font-size: 0.85rem;
        }

        .no-notifications {
            margin-top: 0.75rem;
            color: #999;
            font-size: 0.95rem;
            text-align: center;
            padding: 1.5rem;
        }

        #last-updated {
            font-size: 0.85rem;
            color: #777;
            margin-top: 1rem;
            text-align: right;
        }

        /* Scrollbar styling */
        main::-webkit-scrollbar {
            width: 8px;
        }

        main::-webkit-scrollbar-track {
            background: rgba(30, 30, 30, 0.5);
            border-radius: 10px;
        }

        main::-webkit-scrollbar-thumb {
            background: #555;
            border-radius: 10px;
        }

        main::-webkit-scrollbar-thumb:hover {
            background: #666;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: 1fr;
            }

            .date-filter {
                flex-direction: column;
                align-items: stretch;
            }

            main {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main>
        <h2>Welcome, <?= htmlspecialchars($user['first_name']); ?>!</h2>

        <div class="grid">
            <div class="card">
                <h3>Today's Reservations</h3>
                <p class="text-blue"><?= $todayRes; ?></p>
            </div>
            <div class="card">
                <h3>Guests Seated</h3>
                <p class="text-green"><?= $guestsSeated ?: 0; ?></p>
            </div>
            <div class="card">
                <h3>Available Tables</h3>
                <p class="text-purple"><?= $availableTables; ?> / <?= $totalTables; ?></p>
            </div>
        </div>

        <!-- Date filter -->
        <form method="GET" class="date-filter" id="dateFilter">
            <label for="start">Start Date:</label>
            <input type="date" id="start" name="start" value="<?= htmlspecialchars($startDate); ?>">

            <label for="end">End Date:</label>
            <input type="date" id="end" name="end" value="<?= htmlspecialchars($endDate); ?>">

            <label for="viewBy">View By:</label>
            <select name="viewBy" id="viewBy">
                <?php
                    $viewByOptions = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'annually' => 'Annually'];
                    foreach ($viewByOptions as $value => $label) {
                        $sel = ($value === $viewBy) ? 'selected' : '';
                        echo "<option value='$value' $sel>$label</option>";
                    }
                ?>
            </select>
        </form>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <h3>Reservation Trends</h3>
                <canvas id="reservationChart"></canvas>
            </div>
            <div class="card" style="width: 100%;">
                <h3>Total Reservations</h3>
                <p class="text-orange"><?= $totalRangeReservations; ?></p>
            </div>
        </div>

        <!-- Notifications Card -->
        <div class="card notifications-card">
            <div class="notifications-header">
                <div class="left-section">
                    <span class="accent-bar"></span>
                    <h3>Notifications <span class="subtext">(Pending Reservations)</span></h3>
                </div>
                <a href="reservations.php" class="view-all-link">View all →</a>
            </div>

            <div id="notifications-container">
                <?php if ($pendingRes->num_rows > 0): ?>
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
            </div>

            <p id="last-updated">Last updated: just now</p>
        </div>
    </main>

    <script>
        // Auto-submit form when date is changed
        document.querySelectorAll('#dateFilter input, #viewBy').forEach(input => {
            input.addEventListener('change', () => document.getElementById('dateFilter').submit());
        });

        const trendData = <?= json_encode($trendData); ?>;
        const ctx = document.getElementById('reservationChart').getContext('2d');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [{
                    label: 'Reservations',
                    data: trendData.counts,
                    borderColor: '#5f9ea0',
                    backgroundColor: 'rgba(95,158,160,0.2)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#5f9ea0',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e3e3e3',
                            font: { size: 12, family: 'Inter, Segoe UI' }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: '#999', font: { size: 11 } },
                        grid: { color: '#2a2a2a' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#999', font: { size: 11 } },
                        grid: { color: '#2a2a2a' }
                    }
                }
            }
        });

        function fetchNotifications() {
            fetch('fetch_notifications.php')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('notifications-container').innerHTML = data;

                    const now = new Date();
                    document.getElementById('last-updated').textContent =
                        "Last updated: " + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                })
                .catch(err => console.error('Error fetching notifications:', err));
        }

        // Load immediately when page opens
        fetchNotifications();

        // Auto-refresh every 30 seconds
        setInterval(fetchNotifications, 30000);
    </script>
</body>
</html>