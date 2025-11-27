<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$userRes = $conn->query("SELECT * FROM users WHERE user_id = '$user_id'");
$user = $userRes->fetch_assoc();


// ✅ Fetch Walk-ins (excluding Pending)
$sql = "
    SELECT 
    w.walk_in_id,
    w.walkin_number,
    w.walk_in_user,
    w.pax_count,
    w.walk_in_datetime,
    CASE
        WHEN s.status_name = 'Reserved'
             AND NOW() BETWEEN w.walk_in_datetime 
                          AND DATE_ADD(w.walk_in_datetime, INTERVAL 2 HOUR)
        THEN 'Reserved'
        ELSE s.status_name
    END AS status_name,
    s.status_id,
    GROUP_CONCAT(t.table_number ORDER BY t.table_number ASC SEPARATOR ', ') AS table_numbers
FROM walk_ins w
LEFT JOIN walk_ins_status s ON w.status_id = s.status_id
LEFT JOIN walk_in_tables wt ON w.walk_in_id = wt.walk_in_id
LEFT JOIN tables t ON wt.table_id = t.table_id
WHERE s.status_name != 'Pending'
GROUP BY w.walk_in_id
ORDER BY 
    CASE WHEN status_name = 'Reserved' THEN 1 ELSE 2 END,
    w.walk_in_datetime DESC;

";

$walkInsRes = $conn->query($sql);

// ✅ Statuses for modal (exclude Pending)
$statuses_for_modal = [];
$res = $conn->query("SELECT * FROM walk_ins_status WHERE status_name != 'Pending' ORDER BY status_id ASC");
if ($res) $statuses_for_modal = $res->fetch_all(MYSQLI_ASSOC);

// ✅ Available tables logic (exclude Pending entirely)
$chosenDatetime = isset($_POST['walk_in_datetime'])
    ? mysqli_real_escape_string($conn, $_POST['walk_in_datetime'])
    : date('Y-m-d H:i:s');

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

$availableTablesRes = $conn->query($availableTablesSql);
$availableTables = $availableTablesRes ? $availableTablesRes->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Walk-ins - Topix</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

        /* Main Content */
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

        /* Filter Container */
        .filter-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
            gap: 0.75rem;
        }

        .filters-left {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .filter-container input,
        .filter-container select {
            padding: 0.65rem 1rem;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: rgba(40, 40, 40, 0.8);
            color: #f0f0f0;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s ease;
            min-width: 200px;
        }

        .filter-container input:focus,
        .filter-container select:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        .filter-container input::placeholder {
            color: #888;
        }

        .seat-btn {
            background: linear-gradient(135deg, #a00000, #800000);
            color: #fff;
            border: none;
            padding: 0.7rem 1.5rem;
            font-size: 0.95rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(160, 0, 0, 0.3);
        }

        .seat-btn:hover {
            background: linear-gradient(135deg, #c00000, #a00000);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        .seat-btn:active {
            transform: translateY(0);
        }

        /* Table */
        .table-container {
            max-height: 70vh;
            overflow-y: auto;
            border: 1px solid #333;
            border-radius: 12px;
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem 1.2rem;
            text-align: left;
            font-size: 0.95rem;
        }

        th {
            background: rgba(40, 40, 40, 0.95);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 2;
            font-weight: 600;
            border-bottom: 2px solid #444;
        }

        tr {
            border-bottom: 1px solid #2a2a2a;
        }

        tr:nth-child(even) {
            background: rgba(40, 40, 40, 0.3);
        }

        tr:nth-child(odd) {
            background: rgba(35, 35, 35, 0.3);
        }

        tr:hover {
            background: rgba(50, 50, 50, 0.5) !important;
        }

        /* Status buttons */
        .status-btn {
            padding: 0.45rem 0.9rem;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
            min-width: 90px;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .status-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .pending { background-color: #eecd56; color: #333; }
        .reserved { background-color: #16a34a; color: #fff; }
        .completed { background-color: #3b82f6; color: #fff; }
        .cancelled { background-color: #dc2626; color: #fff; }

        /* Scrollbar */
        .table-container::-webkit-scrollbar {
            width: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: rgba(30, 30, 30, 0.5);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: #555;
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: #666;
        }

        /* Pagination */
        .pagination {
            margin-top: 1.5rem;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .pagination button {
            background: rgba(40, 40, 40, 0.8);
            color: #f0f0f0;
            border: 1px solid #3a3a3a;
            border-radius: 8px;
            padding: 0.5rem 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .pagination button:hover:not(:disabled) {
            background: rgba(50, 50, 50, 0.9);
            border-color: #555;
        }

        .pagination button.active {
            background: linear-gradient(135deg, #a00000, #800000);
            border-color: #a00000;
            color: #fff;
            font-weight: 600;
        }

        .pagination button:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: rgba(30, 30, 30, 0.98);
            backdrop-filter: blur(20px);
            padding: 2rem;
            border-radius: 16px;
            width: 500px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
            border: 1px solid #333;
            color: #f0f0f0;
            animation: modalFadeIn 0.2s ease;
            position: relative;
        }

        /* Status-specific modal accents */
        .modal-content.status-reserved {
            border-top: 4px solid #16a34a;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(22, 163, 74, 0.2);
        }

        .modal-content.status-completed {
            border-top: 4px solid #3b82f6;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(59, 130, 246, 0.2);
        }

        .modal-content.status-cancelled {
            border-top: 4px solid #dc2626;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(220, 38, 38, 0.2);
        }

        .modal-content.status-pending {
            border-top: 4px solid #eecd56;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(238, 205, 86, 0.2);
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h3 {
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
        }

        .required {
            color: #ff6b6b;
            font-weight: 600;
        }

        .modal-content label {
            display: block;
            margin-top: 1rem;
            margin-bottom: 0.4rem;
            font-weight: 500;
            font-size: 0.9rem;
            color: #ddd;
        }

        .modal-content select,
        .modal-content input,
        .modal-content textarea {
            width: 100%;
            padding: 0.7rem;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: rgba(40, 40, 40, 0.8);
            color: #fff;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .modal-content select:focus,
        .modal-content input:focus,
        .modal-content textarea:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        /* Time Warning */
        .time-warning {
            background: rgba(238, 205, 86, 0.2);
            border: 1px solid #eecd56;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            margin-top: 0.5rem;
            color: #eecd56;
            font-size: 0.9rem;
            font-weight: 500;
            display: none;
        }

        .time-warning.show {
            display: block;
        }

        /* Table Selection Grid */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin-top: 0.5rem;
            max-height: 300px;
            overflow-y: auto;
            padding: 0.5rem;
            background: rgba(20, 20, 20, 0.5);
            border-radius: 10px;
            border: 1px solid #3a3a3a;
        }

        .tables-grid::-webkit-scrollbar {
            width: 6px;
        }

        .tables-grid::-webkit-scrollbar-thumb {
            background: #555;
            border-radius: 4px;
        }

        .tables-grid::-webkit-scrollbar-track {
            background: transparent;
        }

        .table-card {
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(40, 40, 40, 0.8);
            border: 2px solid #3a3a3a;
            border-radius: 10px;
            padding: 1.25rem;
            cursor: pointer;
            font-weight: 600;
            color: #ddd;
            transition: all 0.2s ease;
            user-select: none;
            text-align: center;
            position: relative;
        }

        .table-card input[type="checkbox"] {
            display: none;
        }

        .table-card:hover {
            background: rgba(50, 50, 50, 0.9);
            border-color: #555;
            transform: translateY(-2px);
        }

        .table-card:has(input[type="checkbox"]:checked) {
            background: linear-gradient(135deg, #16a34a, #15803d);
            border-color: #16a34a;
            color: #fff;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.4);
        }

        /* Modal Buttons */
        .modal-buttons {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .modal-content button {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .close-btn {
            background: rgba(60, 60, 60, 0.8);
            color: #fff;
        }

        .close-btn:hover {
            background: rgba(80, 80, 80, 0.9);
            transform: translateY(-1px);
        }

        .save-btn {
            background: linear-gradient(135deg, #a00000, #800000);
            color: #fff;
        }

        .save-btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #c00000, #a00000);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        .save-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .filter-container {
                flex-direction: column;
                align-items: stretch;
            }

            .filters-left {
                flex-direction: column;
            }

            .filter-container input,
            .filter-container select {
                min-width: 100%;
            }

            .tables-grid {
                grid-template-columns: repeat(2, 1fr);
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
        <h2>Walk-ins</h2>

        <div class="filter-container">
            <div class="filters-left">
                <input type="text" id="searchInput" placeholder="🔍 Search customer or table...">
                <select id="statusFilter">
                    <option value="">All Status</option>
                    <?php foreach ($statuses_for_modal as $s): ?>
                        <option value="<?= htmlspecialchars($s['status_name']) ?>"><?= htmlspecialchars($s['status_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="seat-btn" onclick="openSeatModal()">+ Seat Guest</button>
        </div>

        <div class="table-container">
            <table id="walkinsTable">
                <thead>
                    <tr>
                        <th>Walk-in No.</th>
                        <th>Guest</th>
                        <th>Pax</th>
                        <th>Table No/s.</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($walkInsRes && $walkInsRes->num_rows > 0): ?>
                        <?php while ($row = $walkInsRes->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['walkin_number']) ?></td>
                                <td><?= htmlspecialchars($row['walk_in_user']) ?></td>
                                <td><?= htmlspecialchars($row['pax_count']) ?></td>
                                <td><?= htmlspecialchars($row['table_numbers'] ?? '—') ?></td>
                                <td><?= date('M d, Y h:i A', strtotime($row['walk_in_datetime'])) ?></td>
                                <td>
                                    <button 
                                        class="status-btn <?= strtolower($row['status_name']) ?>" 
                                        onclick="openStatusModal(<?= $row['walk_in_id'] ?>, '<?= $row['status_name'] ?>', <?= $row['status_id'] ?>)">
                                        <?= htmlspecialchars($row['status_name']) ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">No walk-ins found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination" id="pagination"></div>
    </main>

    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <h3>Update Walk-in Status</h3>
            <form id="statusForm" method="POST" action="update_walkin_status.php">
                <input type="hidden" name="walk_in_id" id="walk_in_id">

                <label for="status">Status <span class="required">*</span></label>
                <select name="status_id" id="status" required>
                    <?php foreach ($statuses_for_modal as $s): ?>
                        <option value="<?= $s['status_id'] ?>"><?= htmlspecialchars($s['status_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="modal-buttons">
                    <button type="button" class="close-btn" onclick="closeStatusModal()">Cancel</button>
                    <button type="submit" class="save-btn">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Seat Guest Modal -->
    <div id="seatModal" class="modal">
        <div class="modal-content">
            <h3>Seat Guest</h3>
            <form method="POST" action="add_walkins.php">

                <label for="walk_in_user">Guest Name <span class="required">*</span></label>
                <input type="text" name="walk_in_user" id="walk_in_user" placeholder="Enter guest name" required>

                <label for="pax_count">Number of Guests <span class="required">*</span></label>
                <input type="number" name="pax_count" id="pax_count" min="1" placeholder="Enter number of guests" required>

                <label for="walk_in_datetime">Date & Time <span class="required">*</span></label>
                <input type="datetime-local" name="walk_in_datetime" id="walk_in_datetime" required>
                <div class="time-warning" id="timeWarning">
                    ⚠️ Note: You can only seat guests until 2:00 AM
                </div>

                <label for="tables">Select Table(s) <span class="required">*</span></label>
                <div class="tables-grid" id="tablesGrid">
                    <?php foreach ($availableTables as $t): ?>
                        <label class="table-card">
                            <input type="checkbox" name="table_ids[]" value="<?= $t['table_id'] ?>">
                            <span>Table <?= htmlspecialchars($t['table_number']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="close-btn" onclick="closeSeatModal()">Cancel</button>
                    <button type="submit" class="save-btn">Seat Guest</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openStatusModal(walkInId, currentStatusName, currentStatusId) {
            const modal = document.getElementById("statusModal");
            const modalContent = modal.querySelector(".modal-content");
            const statusSelect = document.getElementById("status");
            const saveBtn = modal.querySelector(".save-btn");

            document.getElementById("walk_in_id").value = walkInId;
            statusSelect.value = currentStatusId;

            statusSelect.disabled = false;
            saveBtn.disabled = false;
            Array.from(statusSelect.options).forEach(opt => opt.disabled = false);

            const current = currentStatusName.toLowerCase();

            // Remove previous status classes
            modalContent.classList.remove('status-reserved', 'status-completed', 'status-cancelled', 'status-pending');
            
            // Add current status class for accent color
            modalContent.classList.add('status-' + current);

            if (current === "completed" || current === "cancelled") {
                statusSelect.disabled = true;
                saveBtn.disabled = true;
            }

            modal.style.display = "flex";
        }

        function closeStatusModal() {
            document.getElementById("statusModal").style.display = "none";
        }

        function openSeatModal() {
            document.getElementById("seatModal").style.display = "flex";
        }

        function closeSeatModal() {
            const modal = document.getElementById("seatModal");
            modal.style.display = "none";
            document.getElementById("timeWarning").classList.remove("show");
            document.querySelector("#seatModal form").reset();
            document.querySelector("#seatModal .save-btn").disabled = true;
            document.getElementById("tablesGrid").innerHTML = '<p style="color:#888;">Please select a date and time first</p>';
        }

        const seatForm = document.querySelector("#seatModal form");

        function formatDateTime(datetime) {
            const d = new Date(datetime);
            return d.toLocaleString("en-US", {
                month: "short",
                day: "2-digit",
                year: "numeric",
                hour: "2-digit",
                minute: "2-digit",
                hour12: true
            });
        }

        function getStatusPriority(status) {
            return status.toLowerCase() === "reserved" ? 1 : 2;
        }

        seatForm.addEventListener("submit", function(e) {
            e.preventDefault();
            
            const chosenTime = document.getElementById("walk_in_datetime").value;
            
            // Validate time before submission
            const chosen = new Date(chosenTime);
            const hours = chosen.getHours();
            const minutes = chosen.getMinutes();
            const timeInMinutes = hours * 60 + minutes;
            const fivePM = 17 * 60;
            const twoAM = 2 * 60;
            
            const isValid = (timeInMinutes >= fivePM) || (timeInMinutes >= 0 && timeInMinutes < twoAM);
            
            if (!isValid) {
                alert("❌ Seating is only available from 5:00 PM to 2:00 AM");
                return;
            }
            
            const formData = new FormData(this);

            fetch("add_walkins.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    closeSeatModal();

                    const tbody = document.querySelector("#walkinsTable tbody");
                    const walkin = data.walkin;

                    const tr = document.createElement("tr");
                    tr.innerHTML = `
                        <td>${walkin.walkin_number}</td>
                        <td>${walkin.walk_in_user}</td>
                        <td>${walkin.pax_count}</td>
                        <td>${walkin.tables}</td>
                        <td>${formatDateTime(walkin.walk_in_datetime)}</td>
                        <td>
                            <button 
                                class="status-btn ${walkin.status_name.toLowerCase()}" 
                                onclick="openStatusModal(${walkin.walk_in_id}, '${walkin.status_name}', ${walkin.status_id})">
                                ${walkin.status_name}
                            </button>
                        </td>
                    `;

                    const newPriority = getStatusPriority(walkin.status_name);
                    const newTime = new Date(walkin.walk_in_datetime);

                    const rows = Array.from(tbody.querySelectorAll("tr"));
                    let inserted = false;

                    for (let row of rows) {
                        const rowStatus = row.querySelector(".status-btn")?.innerText.trim();
                        const rowPriority = getStatusPriority(rowStatus);

                        const rowTimeText = row.cells[4]?.innerText;
                        const rowTime = rowTimeText ? new Date(rowTimeText) : null;

                        if (newPriority < rowPriority) {
                            tbody.insertBefore(tr, row);
                            inserted = true;
                            break;
                        }
                        if (newPriority === rowPriority && rowTime && newTime > rowTime) {
                            tbody.insertBefore(tr, row);
                            inserted = true;
                            break;
                        }
                    }

                    if (!inserted) tbody.appendChild(tr);

                    seatForm.reset();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert("Something went wrong.");
            });
        });

        // Pagination and Filters
        const rowsPerPage = 10;
        const tableBody = document.querySelector("#walkinsTable tbody");
        const pagination = document.getElementById("pagination");
        const searchInput = document.getElementById("searchInput");
        const statusFilter = document.getElementById("statusFilter");

        function applyFilters() {
            const searchValue = searchInput.value.toLowerCase();
            const statusValue = statusFilter.value.toLowerCase();

            Array.from(tableBody.rows).forEach(row => {
                const walkinNo = row.cells[0]?.innerText.toLowerCase() || "";
                const guest = row.cells[1]?.innerText.toLowerCase() || "";
                const tables = row.cells[3]?.innerText.toLowerCase() || "";
                const status = row.cells[5]?.innerText.toLowerCase() || "";

                const matchesSearch =
                    walkinNo.includes(searchValue) ||
                    guest.includes(searchValue) ||
                    tables.includes(searchValue);

                const matchesStatus = !statusValue || status.includes(statusValue);

                row.dataset.visible = (matchesSearch && matchesStatus) ? "true" : "false";
            });

            pagination.dataset.current = "1";
            renderPagination();
        }

        function renderPagination() {
            const visibleRows = Array.from(tableBody.rows).filter(r => r.dataset.visible === "true");
            const totalPages = Math.ceil(visibleRows.length / rowsPerPage);
            let currentPage = Math.min(parseInt(pagination.dataset.current) || 1, totalPages || 1);

            Array.from(tableBody.rows).forEach(row => row.style.display = "none");

            visibleRows.forEach((row, i) => {
                if (i >= (currentPage - 1) * rowsPerPage && i < currentPage * rowsPerPage) {
                    row.style.display = "";
                }
            });

            pagination.innerHTML = "";

            if (totalPages > 1) {
                const prev = document.createElement("button");
                prev.textContent = "Previous";
                prev.disabled = currentPage === 1;
                prev.onclick = () => {
                    pagination.dataset.current = currentPage - 1;
                    renderPagination();
                };
                pagination.appendChild(prev);

                let start = Math.max(1, currentPage - 2);
                let end = Math.min(totalPages, start + 4);
                if (end - start < 4) start = Math.max(1, end - 4);

                for (let i = start; i <= end; i++) {
                    const btn = document.createElement("button");
                    btn.textContent = i;
                    if (i === currentPage) btn.classList.add("active");
                    btn.onclick = () => {
                        pagination.dataset.current = i;
                        renderPagination();
                    };
                    pagination.appendChild(btn);
                }

                const next = document.createElement("button");
                next.textContent = "Next";
                next.disabled = currentPage === totalPages;
                next.onclick = () => {
                    pagination.dataset.current = currentPage + 1;
                    renderPagination();
                };
                pagination.appendChild(next);
            }
        }

        document.addEventListener("DOMContentLoaded", () => {
            Array.from(tableBody.rows).forEach(row => row.dataset.visible = "true");
            pagination.dataset.current = "1";
            renderPagination();
        });

        searchInput.addEventListener("input", applyFilters);
        statusFilter.addEventListener("change", applyFilters);

        // Dynamic Table Loading with Time Constraints
        document.addEventListener("DOMContentLoaded", () => {
            const dateTimeInput = document.getElementById("walk_in_datetime");
            const tablesGrid = document.querySelector(".tables-grid");
            const timeWarning = document.getElementById("timeWarning");
            const submitBtn = seatForm.querySelector(".save-btn");

            function validateTimeConstraints(datetime) {
                const chosen = new Date(datetime);
                const hours = chosen.getHours();
                const minutes = chosen.getMinutes();
                
                // Convert to minutes for easier comparison
                const timeInMinutes = hours * 60 + minutes;
                
                // 5:00 PM = 17:00 = 1020 minutes
                // 2:00 AM = 02:00 = 120 minutes
                const fivePM = 17 * 60; // 1020
                const twoAM = 2 * 60;   // 120
                const oneAM = 1 * 60;   // 60
                
                // Show warning between 1:00 AM and 2:00 AM
                if (timeInMinutes >= oneAM && timeInMinutes < twoAM) {
                    timeWarning.classList.add("show");
                } else {
                    timeWarning.classList.remove("show");
                }
                
                // Valid times: 5:00 PM (1020) to 11:59 PM (1439) OR 12:00 AM (0) to 2:00 AM (120)
                const isValid = (timeInMinutes >= fivePM) || (timeInMinutes >= 0 && timeInMinutes < twoAM);
                
                return isValid;
            }

            dateTimeInput.addEventListener("change", () => {
                const chosenTime = dateTimeInput.value;

                if (!chosenTime) {
                    tablesGrid.innerHTML = '<p style="color:#888;">Please select a date and time first</p>';
                    submitBtn.disabled = true;
                    return;
                }

                // Validate time constraints
                if (!validateTimeConstraints(chosenTime)) {
                    tablesGrid.innerHTML = '<p style="color:#ff6b6b;">⚠️ Seating is only available from 5:00 PM to 2:00 AM</p>';
                    submitBtn.disabled = true;
                    timeWarning.classList.remove("show");
                    return;
                }

                submitBtn.disabled = false;

                fetch("fetch_available_tables.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: new URLSearchParams({
                        walk_in_datetime: chosenTime
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.text();
                })
                .then(html => {
                    tablesGrid.innerHTML = html;
                })
                .catch(error => {
                    tablesGrid.innerHTML = `<p style='color:#ff6b6b;'>Error loading tables: ${error.message}</p>`;
                    console.error("Fetch error:", error);
                });
            });

            // Initial state - disable submit until valid time is selected
            submitBtn.disabled = true;
        });

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>