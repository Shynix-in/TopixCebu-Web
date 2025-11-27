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

$current_page = basename($_SERVER['PHP_SELF']);

// === DATE RANGE HANDLING ===
$startDate = !empty($_GET['start']) ? $_GET['start'] : date('Y-m-d');
$endDate   = !empty($_GET['end']) ? $_GET['end'] : date('Y-m-d');
$viewBy    = $_GET['viewBy'] ?? 'daily';

// === RESERVATION TREND DATA ===
$trendData = [];
$totalRangeReservations = 0;

if ($viewBy === 'daily') {
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1D'),
        (new DateTime($endDate))->modify('+1 day')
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
    // --- Weekly / Monthly / Annually ---
    $labels = [];
    $counts = [];

    if ($viewBy === 'weekly') {
        // Generate all week ranges in the period
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day');
        $weeks = [];

        while ($start < $end) {
            $weekStart = clone $start;
            $weekEnd = (clone $weekStart)->modify('+6 days');
            if ($weekEnd > $end) $weekEnd = clone $end;

            $label = $weekStart->format('M j') . "–" . $weekEnd->format('j, Y');
            $weeks[$label] = 0;

            $start->modify('+7 days');
        }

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

        $weekMap = [];
        while ($row = $resTrend->fetch_assoc()) {
            $weekMap[$row['year'] . '-' . $row['week']] = (int)$row['count'];
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();

        // Assign counts to generated weeks
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day');

        foreach ($weeks as $label => &$count) {
            $weekNum = (int)$start->format('W');
            $year = (int)$start->format('o');
            $key = $year . '-' . $weekNum;
            if (isset($weekMap[$key])) $count = $weekMap[$key];
            $start->modify('+7 days');
        }

        $labels = array_keys($weeks);
        $counts = array_values($weeks);
    } elseif ($viewBy === 'monthly') {
        // Generate all months in range
        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $months = [];

        while ($start <= $end) {
            $label = $start->format('F Y');
            $months[$label] = 0;
            $start->modify('first day of next month');
        }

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
            $label = DateTime::createFromFormat('!m', $row['month'])->format('F') . " " . $row['year'];
            $months[$label] = (int)$row['count'];
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();

        $labels = array_keys($months);
        $counts = array_values($months);
    } else {
        // Annually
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
            $labels[] = $row['year'];
            $counts[] = (int)$row['count'];
            $totalRangeReservations += (int)$row['count'];
        }
        $stmt->close();
    }

    $trendData = [
        'labels' => $labels,
        'counts' => $counts
    ];
}

// Export Handlers for Reservations
if (isset($_GET['export'])) {
    $format = $_GET['export'];
    
    if ($format === 'xls') {
        $filename = "reservation_report_" . date('Ymd_His') . ".xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=$filename");
        $output = fopen("php://output", "w");

        fwrite($output, ($viewBy === 'daily' ? 'Date' : ucfirst($viewBy)) . "\tReservations\n");
        foreach ($trendData['labels'] as $i => $label) {
            fwrite($output, $label . "\t" . $trendData['counts'][$i] . "\n");
        }
        fwrite($output, "Total\t" . $totalRangeReservations . "\n");

        fclose($output);
        exit();
    } elseif ($format === 'csv') {
        $filename = "reservation_report_" . date('Ymd_His') . ".csv";
        header("Content-Type: text/csv");
        header("Content-Disposition: attachment; filename=$filename");
        $output = fopen("php://output", "w");

        fputcsv($output, [$viewBy === 'daily' ? 'Date' : ucfirst($viewBy), 'Reservations']);
        foreach ($trendData['labels'] as $i => $label) {
            fputcsv($output, [$label, $trendData['counts'][$i]]);
        }
        fputcsv($output, ['Total', $totalRangeReservations]);

        fclose($output);
        exit();
    } elseif ($format === 'json') {
        $filename = "reservation_report_" . date('Ymd_His') . ".json";
        header("Content-Type: application/json");
        header("Content-Disposition: attachment; filename=$filename");
        
        $jsonData = [
            'report_type' => 'Reservation Report',
            'date_range' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'view_by' => $viewBy,
            'data' => [],
            'total' => $totalRangeReservations
        ];
        
        foreach ($trendData['labels'] as $i => $label) {
            $jsonData['data'][] = [
                'period' => $label,
                'reservations' => $trendData['counts'][$i]
            ];
        }
        
        echo json_encode($jsonData, JSON_PRETTY_PRINT);
        exit();
    }
}

// === WALK-IN DATE RANGE HANDLING ===
$walkinStart = !empty($_GET['walkin_start']) ? $_GET['walkin_start'] : date('Y-m-d');
$walkinEnd   = !empty($_GET['walkin_end']) ? $_GET['walkin_end'] : date('Y-m-d');
$walkinView  = $_GET['walkinView'] ?? 'daily';

// === WALK-IN TREND DATA ===
$walkinTrendData = [];
$totalWalkins = 0;

if ($walkinView === 'daily') {
    $period = new DatePeriod(
        new DateTime($walkinStart),
        new DateInterval('P1D'),
        (new DateTime($walkinEnd))->modify('+1 day')
    );

    $allDates = [];
    foreach ($period as $date) {
        $allDates[$date->format('Y-m-d')] = 0;
    }

    $stmt = $conn->prepare("
        SELECT DATE(walk_in_datetime) AS date, COUNT(*) AS count
        FROM walk_ins
        WHERE DATE(walk_in_datetime) BETWEEN ? AND ?
        AND status_id != 4
        GROUP BY DATE(walk_in_datetime)
        ORDER BY date ASC
    ");
    $stmt->bind_param("ss", $walkinStart, $walkinEnd);
    $stmt->execute();
    $resTrend = $stmt->get_result();
    while ($row = $resTrend->fetch_assoc()) {
        $allDates[$row['date']] = (int)$row['count'];
        $totalWalkins += (int)$row['count'];
    }
    $stmt->close();

    $walkinTrendData = [
        'labels' => array_keys($allDates),
        'counts' => array_values($allDates)
    ];
} else {
    $labels = [];
    $counts = [];

    if ($walkinView === 'weekly') {
        // Generate week ranges
        $start = new DateTime($walkinStart);
        $end = new DateTime($walkinEnd);
        $end->modify('+1 day');
        $weeks = [];

        while ($start < $end) {
            $weekStart = clone $start;
            $weekEnd = (clone $weekStart)->modify('+6 days');
            if ($weekEnd > $end) $weekEnd = clone $end;

            $label = $weekStart->format('M j') . "–" . $weekEnd->format('j, Y');
            $weeks[$label] = 0;
            $start->modify('+7 days');
        }

        $stmt = $conn->prepare("
            SELECT YEAR(walk_in_datetime) AS year, WEEK(walk_in_datetime, 1) AS week, COUNT(*) AS count
            FROM walk_ins
            WHERE DATE(walk_in_datetime) BETWEEN ? AND ?
            AND status_id != 4
            GROUP BY YEAR(walk_in_datetime), WEEK(walk_in_datetime, 1)
            ORDER BY YEAR(walk_in_datetime), WEEK(walk_in_datetime, 1)
        ");
        $stmt->bind_param("ss", $walkinStart, $walkinEnd);
        $stmt->execute();
        $resTrend = $stmt->get_result();

        $weekMap = [];
        while ($row = $resTrend->fetch_assoc()) {
            $weekMap[$row['year'] . '-' . $row['week']] = (int)$row['count'];
            $totalWalkins += (int)$row['count'];
        }
        $stmt->close();

        $start = new DateTime($walkinStart);
        $end = new DateTime($walkinEnd);
        $end->modify('+1 day');

        foreach ($weeks as $label => &$count) {
            $weekNum = (int)$start->format('W');
            $year = (int)$start->format('o');
            $key = $year . '-' . $weekNum;
            if (isset($weekMap[$key])) $count = $weekMap[$key];
            $start->modify('+7 days');
        }

        $labels = array_keys($weeks);
        $counts = array_values($weeks);
    } elseif ($walkinView === 'monthly') {
        $start = new DateTime($walkinStart);
        $end = new DateTime($walkinEnd);
        $months = [];

        while ($start <= $end) {
            $label = $start->format('F Y');
            $months[$label] = 0;
            $start->modify('first day of next month');
        }

        $stmt = $conn->prepare("
            SELECT YEAR(walk_in_datetime) AS year, MONTH(walk_in_datetime) AS month, COUNT(*) AS count
            FROM walk_ins
            WHERE DATE(walk_in_datetime) BETWEEN ? AND ?
            AND status_id != 4
            GROUP BY YEAR(walk_in_datetime), MONTH(walk_in_datetime)
            ORDER BY YEAR(walk_in_datetime), MONTH(walk_in_datetime)
        ");
        $stmt->bind_param("ss", $walkinStart, $walkinEnd);
        $stmt->execute();
        $resTrend = $stmt->get_result();

        while ($row = $resTrend->fetch_assoc()) {
            $label = DateTime::createFromFormat('!m', $row['month'])->format('F') . " " . $row['year'];
            $months[$label] = (int)$row['count'];
            $totalWalkins += (int)$row['count'];
        }
        $stmt->close();

        $labels = array_keys($months);
        $counts = array_values($months);
    } else {
        // Annually
        $stmt = $conn->prepare("
            SELECT YEAR(walk_in_datetime) AS year, COUNT(*) AS count
            FROM walk_ins
            WHERE DATE(walk_in_datetime) BETWEEN ? AND ?
            AND status_id != 4
            GROUP BY YEAR(walk_in_datetime)
            ORDER BY YEAR(walk_in_datetime)
        ");
        $stmt->bind_param("ss", $walkinStart, $walkinEnd);
        $stmt->execute();
        $resTrend = $stmt->get_result();
        while ($row = $resTrend->fetch_assoc()) {
            $labels[] = $row['year'];
            $counts[] = (int)$row['count'];
            $totalWalkins += (int)$row['count'];
        }
        $stmt->close();
    }

    $walkinTrendData = [
        'labels' => $labels,
        'counts' => $counts
    ];
}

// Export Handlers for Walk-ins
if (isset($_GET['walkin_export'])) {
    $format = $_GET['walkin_export'];
    
    if ($format === 'xls') {
        $filename = "walkins_report_" . date('Ymd_His') . ".xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=$filename");
        $output = fopen("php://output", "w");

        fwrite($output, ($walkinView === 'daily' ? 'Date' : ucfirst($walkinView)) . "\tWalk-ins\n");
        foreach ($walkinTrendData['labels'] as $i => $label) {
            fwrite($output, $label . "\t" . $walkinTrendData['counts'][$i] . "\n");
        }
        fwrite($output, "Total\t" . $totalWalkins . "\n");

        fclose($output);
        exit();
    } elseif ($format === 'csv') {
        $filename = "walkins_report_" . date('Ymd_His') . ".csv";
        header("Content-Type: text/csv");
        header("Content-Disposition: attachment; filename=$filename");
        $output = fopen("php://output", "w");

        fputcsv($output, [$walkinView === 'daily' ? 'Date' : ucfirst($walkinView), 'Walk-ins']);
        foreach ($walkinTrendData['labels'] as $i => $label) {
            fputcsv($output, [$label, $walkinTrendData['counts'][$i]]);
        }
        fputcsv($output, ['Total', $totalWalkins]);

        fclose($output);
        exit();
    } elseif ($format === 'json') {
        $filename = "walkins_report_" . date('Ymd_His') . ".json";
        header("Content-Type: application/json");
        header("Content-Disposition: attachment; filename=$filename");
        
        $jsonData = [
            'report_type' => 'Walk-in Report',
            'date_range' => [
                'start' => $walkinStart,
                'end' => $walkinEnd
            ],
            'view_by' => $walkinView,
            'data' => [],
            'total' => $totalWalkins
        ];
        
        foreach ($walkinTrendData['labels'] as $i => $label) {
            $jsonData['data'][] = [
                'period' => $label,
                'walk_ins' => $walkinTrendData['counts'][$i]
            ];
        }
        
        echo json_encode($jsonData, JSON_PRETTY_PRINT);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservation Reports - Topix</title>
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
            position: relative;
            z-index: 10;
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

        /* Export Dropdown */
        .export-dropdown {
            position: relative;
            margin-left: auto;
            z-index: 100;
        }

        .export-btn {
            padding: 0.7rem 1.2rem;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #a00000, #800000);
            color: #fff;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(160, 0, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .export-btn:hover {
            background: linear-gradient(135deg, #c00000, #a00000);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        .export-btn:active {
            transform: translateY(0);
        }

        .export-btn::after {
            content: '▼';
            font-size: 0.7rem;
            margin-left: 0.2rem;
        }

        .export-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 0.5rem;
            background: rgba(30, 30, 30, 0.98);
            backdrop-filter: blur(10px);
            border: 1px solid #333;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
            min-width: 180px;
            z-index: 1001;
            overflow: hidden;
        }

        .export-menu.show {
            display: block;
            animation: slideDown 0.2s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .export-menu a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.85rem 1.2rem;
            color: #ddd;
            text-decoration: none;
            transition: all 0.15s ease;
            font-size: 0.95rem;
        }

        .export-menu a:hover {
            background: rgba(160, 0, 0, 0.2);
            color: #fff;
        }

        .export-menu a:not(:last-child) {
            border-bottom: 1px solid #2a2a2a;
        }

        .export-icon {
            font-size: 1.1rem;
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
            position: relative;
            z-index: 1;
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            color: #fff;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .chart-card canvas {
            width: 100% !important;
            height: 400px !important;
        }

        /* Total Card */
        .card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
            transition: all 0.2s ease;
        }

        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.5);
        }

        .card h3 {
            margin-bottom: 0.75rem;
            color: #ddd;
            font-size: 0.95rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card p {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .text-orange {
            color: #5f9ea0;
        }

        .text-green {
            color: #6aaa64;
        }

        /* Section Divider */
        .section-divider {
            margin-top: 3rem;
            margin-bottom: 1.5rem;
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
            .date-filter {
                flex-direction: column;
                align-items: stretch;
            }

            .export-dropdown {
                margin-left: 0;
                width: 100%;
            }

            .export-btn {
                width: 100%;
                justify-content: center;
            }

            .export-menu {
                right: 0;
                left: 0;
            }

            main {
                padding: 1.5rem;
            }

            .chart-card canvas {
                height: 300px !important;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main>
        <h2 id="reservation">Reservation Reports</h2>

        <form method="GET" class="date-filter" id="dateFilter" action="<?= htmlspecialchars($current_page) ?>#reservation">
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

            <div class="export-dropdown">
                <button type="button" class="export-btn" onclick="toggleExportMenu('reservationExport')">
                    📊 Export Report
                </button>
                <div class="export-menu" id="reservationExport">
                    <a href="?start=<?= urlencode($startDate) ?>&end=<?= urlencode($endDate) ?>&viewBy=<?= urlencode($viewBy) ?>&export=xls#reservation">
                        <span class="export-icon">📑</span> Export as Excel (XLS)
                    </a>
                    <a href="?start=<?= urlencode($startDate) ?>&end=<?= urlencode($endDate) ?>&viewBy=<?= urlencode($viewBy) ?>&export=csv#reservation">
                        <span class="export-icon">📄</span> Export as CSV
                    </a>
                    <a href="?start=<?= urlencode($startDate) ?>&end=<?= urlencode($endDate) ?>&viewBy=<?= urlencode($viewBy) ?>&export=json#reservation">
                        <span class="export-icon">📦</span> Export as JSON
                    </a>
                </div>
            </div>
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

        <!-- Walk-in Reports -->
        <h2 class="section-divider" id="walkin">Walk-in Reports</h2>

        <form method="GET" class="date-filter" id="walkinFilter" action="<?= htmlspecialchars($current_page) ?>#walkin">
            <label for="walkin_start">Start Date:</label>
            <input type="date" id="walkin_start" name="walkin_start" value="<?= htmlspecialchars($walkinStart); ?>">

            <label for="walkin_end">End Date:</label>
            <input type="date" id="walkin_end" name="walkin_end" value="<?= htmlspecialchars($walkinEnd); ?>">

            <label for="walkinView">View By:</label>
            <select name="walkinView" id="walkinView">
                <?php
                    $viewByOptions = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'annually' => 'Annually'];
                    foreach ($viewByOptions as $value => $label) {
                        $sel = ($value === $walkinView) ? 'selected' : '';
                        echo "<option value='$value' $sel>$label</option>";
                    }
                ?>
            </select>

            <div class="export-dropdown">
                <button type="button" class="export-btn" onclick="toggleExportMenu('walkinExport')">
                    📊 Export Report
                </button>
                <div class="export-menu" id="walkinExport">
                    <a href="?walkin_start=<?= urlencode($walkinStart) ?>&walkin_end=<?= urlencode($walkinEnd) ?>&walkinView=<?= urlencode($walkinView) ?>&walkin_export=xls#walkin">
                        <span class="export-icon">📑</span> Export as Excel (XLS)
                    </a>
                    <a href="?walkin_start=<?= urlencode($walkinStart) ?>&walkin_end=<?= urlencode($walkinEnd) ?>&walkinView=<?= urlencode($walkinView) ?>&walkin_export=csv#walkin">
                        <span class="export-icon">📄</span> Export as CSV
                    </a>
                    <a href="?walkin_start=<?= urlencode($walkinStart) ?>&walkin_end=<?= urlencode($walkinEnd) ?>&walkinView=<?= urlencode($walkinView) ?>&walkin_export=json#walkin">
                        <span class="export-icon">📦</span> Export as JSON
                    </a>
                </div>
            </div>
        </form>

        <div class="charts-section">
            <div class="chart-card">
                <h3>Walk-in Trends</h3>
                <canvas id="walkinChart"></canvas>
            </div>
            <div class="card" style="width: 100%;">
                <h3>Total Walk-ins</h3>
                <p class="text-green"><?= $totalWalkins; ?></p>
            </div>
        </div>
    </main>

    <script>
        // Export dropdown toggle
        function toggleExportMenu(menuId) {
            const menu = document.getElementById(menuId);
            const allMenus = document.querySelectorAll('.export-menu');
            
            // Close all other menus
            allMenus.forEach(m => {
                if (m.id !== menuId) {
                    m.classList.remove('show');
                }
            });
            
            // Toggle current menu
            menu.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.export-dropdown')) {
                document.querySelectorAll('.export-menu').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });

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

        // Auto-submit Walk-in form
        document.querySelectorAll('#walkinFilter input, #walkinView').forEach(input => {
            input.addEventListener('change', () => document.getElementById('walkinFilter').submit());
        });

        const walkinData = <?= json_encode($walkinTrendData); ?>;
        const ctxWalkin = document.getElementById('walkinChart').getContext('2d');

        new Chart(ctxWalkin, {
            type: 'line',
            data: {
                labels: walkinData.labels,
                datasets: [{
                    label: 'Walk-ins',
                    data: walkinData.counts,
                    borderColor: '#6aaa64',
                    backgroundColor: 'rgba(106,170,100,0.2)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#6aaa64',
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

        // Save scroll position before reload
        window.addEventListener("beforeunload", () => {
            localStorage.setItem("scrollY", window.scrollY);
        });

        // Restore scroll after reload
        window.addEventListener("load", () => {
            if (localStorage.getItem("scrollY")) {
                window.scrollTo(0, localStorage.getItem("scrollY"));
            }
        });
    </script>
</body>
</html>