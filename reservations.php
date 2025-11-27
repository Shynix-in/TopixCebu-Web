<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get logged-in user
$user_id = $_SESSION['user_id'];
$query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = '$user_id'");
$user = mysqli_fetch_assoc($query);

// Fetch reservations with rejection count
$sql = "
    SELECT 
        r.reservation_id,
        r.reservation_number,
        r.remarks,
        r.special_requests,
        r.is_locked,
        CASE 
            WHEN r.guest_name IS NOT NULL AND r.guest_name <> '' 
                THEN r.guest_name
            ELSE CONCAT(u.first_name, ' ', u.last_name)
        END AS customer_name,
        r.pax_count,
        DATE_FORMAT(r.reservation_datetime, '%b %d, %Y %h:%i %p') AS formatted_datetime,
        r.status_id,
        s.status_name,
        GROUP_CONCAT(CONCAT(t.table_number, '-', t.price) ORDER BY t.table_number SEPARATOR ', ') AS tables,
        SUM(t.price) AS total_price,
        p.transaction_reference,
        p.payment_method,
        p.proof_url,
        p.invalid_reason,
        (SELECT COUNT(*) FROM reservation_status_history rsh 
         WHERE rsh.reservation_id = r.reservation_id 
         AND rsh.status_id = (SELECT status_id FROM reservation_status WHERE status_name = 'Rejected')) as rejection_count
    FROM reservations r
    JOIN reservation_status s ON r.status_id = s.status_id
    LEFT JOIN users u ON r.user_id = u.user_id
    LEFT JOIN payments p ON r.reservation_id = p.reservation_id
    JOIN reservation_tables rt ON r.reservation_id = rt.reservation_id
    JOIN tables t ON rt.table_id = t.table_id
    GROUP BY r.reservation_id
    ORDER BY
    CASE
        WHEN s.status_name = 'Pending' THEN 1
        WHEN s.status_name = 'Reserved' THEN 2
        ELSE 3
    END,
    (s.status_name IN ('Rejected', 'Completed')) DESC,
    r.reservation_datetime DESC;
";

$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservations - Topix</title>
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

        /* Search + Filter */
        .filter-container {
            margin-bottom: 1.5rem;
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

        /* Scrollable table */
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
            cursor: pointer;
        }

        /* Locked/Disabled Row Styling */
        tr.locked-rejected {
            opacity: 0.5;
            background: rgba(30, 30, 30, 0.6) !important;
        }

        tr.locked-rejected:hover {
            background: rgba(35, 35, 35, 0.6) !important;
            cursor: default;
        }

        tr.locked-rejected td {
            color: #888;
        }

        /* Status button */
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

        .pending {
            background-color: #eecd56;
            color: #333;
        }

        .reserved {
            background-color: #189b48;
            color: #fff;
        }

        .rejected {
            background-color: #a00000;
            color: #fff;
        }

        .completed {
            background-color: #387deb;
            color: #fff;
        }

        /* Locked indicator */
        .locked-indicator {
            display: inline-block;
            margin-left: 0.5rem;
            font-size: 0.75rem;
            padding: 0.2rem 0.5rem;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 4px;
            color: #999;
        }

        /* Scrollbar styling */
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

        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            top: 0;
            left: 0;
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
            color: #f0f0f0;
            padding: 2rem;
            border-radius: 16px;
            width: 900px;
            max-width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
            border: 1px solid #333;
            animation: modalFadeIn 0.2s ease;
            display: flex;
            flex-direction: row;
            gap: 2rem;
            position: relative;
        }

        /* Status-specific modal accents */
        .modal-content.status-pending {
            border-top: 4px solid #eecd56;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(238, 205, 86, 0.2);
        }

        .modal-content.status-reserved {
            border-top: 4px solid #189b48;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(24, 155, 72, 0.2);
        }

        .modal-content.status-rejected {
            border-top: 4px solid #a00000;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(160, 0, 0, 0.2);
        }

        .modal-content.status-completed {
            border-top: 4px solid #387deb;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6), 0 0 20px rgba(56, 125, 235, 0.2);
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

        .modal-left, .modal-right {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .modal-content h3 {
            margin-bottom: 1.25rem;
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
            border-bottom: 2px solid #444;
            padding-bottom: 0.75rem;
        }

        #detailProofContainer {
            width: 100%;
            background: rgba(20, 20, 20, 0.8);
            padding: 0.75rem;
            border-radius: 12px;
            border: 1px solid #3a3a3a;
            margin: 1rem 0;
            display: flex;
            justify-content: center;
            align-items: center;
            flex: 1;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        #detailProofContainer:hover {
            border-color: #555;
            background: rgba(25, 25, 25, 0.9);
        }

        #detailProof {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 8px;
            display: none;
        }

        .modal-content ul {
            list-style: none;
            margin: 0 0 1rem 0;
            padding: 0;
        }

        .modal-content ul li {
            padding: 0.6rem 0;
            border-bottom: 1px solid #2a2a2a;
            font-size: 0.95rem;
            color: #ddd;
        }

        .modal-content ul li:last-child {
            border-bottom: none;
        }

        .modal-content p {
            margin: 0.6rem 0;
            line-height: 1.5;
            color: #ddd;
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
        .modal-content textarea:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        .modal-buttons {
            margin-top: 1.5rem;
            display: flex;
            gap: 0.75rem;
        }

        .close-btn, .save-btn {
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

        .save-btn:hover {
            background: linear-gradient(135deg, #c00000, #a00000);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        .modal-content.completed-mode h3,
        .modal-content.locked-mode h3 {
            color: #999;
        }

        .modal-content.completed-mode select,
        .modal-content.completed-mode textarea,
        .modal-content.locked-mode select,
        .modal-content.locked-mode textarea {
            background-color: rgba(30, 30, 30, 0.9);
            color: #999;
            cursor: not-allowed;
            opacity: 0.7;
        }

        .locked-notice {
            background: rgba(160, 0, 0, 0.2);
            border: 1px solid #a00000;
            border-radius: 8px;
            padding: 0.75rem;
            margin: 1rem 0;
            color: #ff6666;
            font-size: 0.9rem;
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

        @media (max-width: 768px) {
            .filter-container {
                flex-direction: column;
            }

            .filter-container input,
            .filter-container select {
                min-width: 100%;
            }

            .modal-content {
                flex-direction: column;
                width: 95%;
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
        <h2>Reservations</h2>

        <div class="filter-container">
            <input type="text" id="searchInput" placeholder="🔍 Search customer or reservation...">
            <select id="statusFilter">
                <option value="">All Status</option>
                <option value="Pending" selected>Pending</option>
                <option value="Reserved">Reserved</option>
                <option value="Rejected">Rejected</option>
                <option value="Completed">Completed</option>
            </select>
        </div>

        <div class="table-container">
            <table id="reservationsTable">
                <thead>
                    <tr>
                        <th>Res. No.</th>
                        <th>Customer</th>
                        <th>Date & Time</th>
                        <th>Number of Guests</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($res->num_rows > 0): ?>
                        <?php while($row = $res->fetch_assoc()): ?>
                            <?php 
                                $statusClass = strtolower($row['status_name']); 
                                $isLockedRejected = ($row['is_locked'] == 1 && $row['status_name'] === 'Rejected');
                                $rowClass = $isLockedRejected ? 'locked-rejected' : '';
                            ?>
                            <tr class="<?php echo $rowClass; ?>" data-reservation='<?php echo json_encode([
                                'reservation_number' => $row['reservation_number'],
                                'customer_name' => $row['customer_name'],
                                'formatted_datetime' => $row['formatted_datetime'],
                                'pax_count' => $row['pax_count'],
                                'tables' => $row['tables'],
                                'total_price' => $row['total_price'],
                                'reservation_id' => $row['reservation_id'],
                                'status_name' => $row['status_name'],
                                'special_requests' => $row['special_requests'] ?? '',
                                'remarks' => $row['remarks'] ?? '',
                                'invalid_reason' => $row['invalid_reason'] ?? '',
                                'transaction_reference' => $row['transaction_reference'] ?? '',
                                'payment_method' => $row['payment_method'] ?? '',
                                'proof_url' => $row['proof_url'] ?? '',
                                'is_locked' => $row['is_locked'],
                                'rejection_count' => $row['rejection_count']
                            ]); ?>'>
                                <td><?php echo htmlspecialchars($row['reservation_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['formatted_datetime']); ?></td>
                                <td><?php echo htmlspecialchars($row['pax_count']); ?></td>
                                <td>
                                    <span class="status-btn <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($row['status_name']); ?>
                                    </span>
                                    <?php if ($isLockedRejected): ?>
                                        <span class="locked-indicator">🔒 LOCKED</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">No reservations found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="pagination"></div>
    </main>

    <div id="detailsModal" class="modal">
        <form class="modal-content" method="POST" action="update_reservation_status.php">
            <div class="modal-left">
                <h3>Reservation Details</h3>
                
                <div id="lockedNotice" class="locked-notice" style="display:none;">
                    ⚠️ This reservation has been rejected twice and is now permanently locked. You can view details but cannot make changes.
                </div>

                <ul id="detailTables"></ul>

                <p style="margin-top: 0.5rem;"><strong>Total Price:</strong> ₱<span id="detailTotal"></span></p>

                <p><strong>Special Requests:</strong> <span id="detailRequests" style="color:#ccc;"></span></p>

                <label for="detailStatus">Status:</label>
                <select name="status" id="detailStatus" required>
                    <option value="Pending">Pending</option>
                    <option value="Reserved">Reserved</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Completed">Completed</option>
                </select>

                <label for="detailInvalidReason">Reason (if Invalid/Rejected):</label>
                <textarea name="invalid_reason" id="detailInvalidReason" rows="2" placeholder="Why was this payment invalid or rejected?"></textarea>

                <label for="detailRemarks">Admin Remarks:</label>
                <textarea name="remarks" id="detailRemarks" rows="3" placeholder="Additional notes about this reservation"></textarea>

                <input type="hidden" name="reservation_id" id="detailReservationId">

                <div class="modal-buttons" id="modalButtons">
                    <button type="button" class="close-btn" onclick="closeDetailsModal()">Cancel</button>
                    <button type="submit" class="save-btn">Save</button>
                </div>
            </div>

            <div class="modal-right">
                <h3>Payment Information</h3>
                <p><strong>Payment Method:</strong> <span id="detailPaymentMethod" style="color:#ccc;"></span></p>
                <p><strong>Transaction Reference:</strong> <span id="detailReference" style="color:#ccc;"></span></p>

                <label style="margin-top: 1rem; font-weight: 500;">Payment Proof:</label>
                <div id="detailProofContainer">
                    <img id="detailProof" src="" alt="Proof of Payment">
                </div>
            </div>
        </form>
    </div>

    <script>
        const tableBody = document.querySelector("#reservationsTable tbody");

        tableBody.addEventListener('click', function(e) {
            const row = e.target.closest('tr');
            if (row && row.dataset.reservation) {
                const data = JSON.parse(row.dataset.reservation);
                openDetailsModal(
                    data.reservation_number,
                    data.customer_name,
                    data.formatted_datetime,
                    data.pax_count,
                    data.tables,
                    data.total_price,
                    data.reservation_id,
                    data.status_name,
                    data.special_requests,
                    data.remarks,
                    data.transaction_reference,
                    data.payment_method,
                    data.proof_url,
                    data.invalid_reason,
                    data.is_locked,
                    data.rejection_count
                );
            }
        });

        const rowsPerPage = 10;
        const pagination = document.getElementById("pagination");
        const searchInput = document.getElementById("searchInput");
        const statusFilter = document.getElementById("statusFilter");

        function getVisibleRows() {
            return Array.from(tableBody.rows).filter(row => row.dataset.visible === "true");
        }

        function filterTable() {
            const searchValue = searchInput.value.toLowerCase().trim();
            const statusValue = statusFilter.value.toLowerCase().trim();

            Array.from(tableBody.rows).forEach(row => {
                if (!row.dataset.reservation) {
                    row.dataset.visible = "true";
                    return;
                }

                const resCell = row.cells[0]?.innerText.toLowerCase() || "";
                const customerCell = row.cells[1]?.innerText.toLowerCase() || "";
                const statusCell = row.cells[4]?.innerText.toLowerCase().trim() || "";

                const matchesSearch = !searchValue || resCell.includes(searchValue) || customerCell.includes(searchValue);
                const matchesStatus = !statusValue || statusCell.includes(statusValue);

                row.dataset.visible = (matchesSearch && matchesStatus) ? "true" : "false";
            });

            pagination.setAttribute("data-current", "1");
            renderPagination();
        }

        function renderPagination() {
            const visibleRows = getVisibleRows();
            const totalPages = Math.ceil(visibleRows.length / rowsPerPage);
            let currentPage = parseInt(pagination.getAttribute("data-current")) || 1;

            if (currentPage < 1) currentPage = 1;
            if (currentPage > totalPages) currentPage = totalPages || 1;

            Array.from(tableBody.rows).forEach(row => (row.style.display = "none"));

            visibleRows.forEach((row, i) => {
                if (i >= (currentPage - 1) * rowsPerPage && i < currentPage * rowsPerPage) {
                    row.style.display = "";
                }
            });

            pagination.innerHTML = "";
            if (totalPages > 1) {
                const prevBtn = document.createElement("button");
                prevBtn.textContent = "Previous";
                prevBtn.disabled = currentPage === 1;
                prevBtn.onclick = () => {
                    pagination.setAttribute("data-current", currentPage - 1);
                    renderPagination();
                };
                pagination.appendChild(prevBtn);

                let start = Math.max(1, currentPage - 2);
                let end = Math.min(totalPages, start + 4);
                if (end - start < 4) start = Math.max(1, end - 4);

                for (let i = start; i <= end; i++) {
                    const btn = document.createElement("button");
                    btn.textContent = i;
                    btn.classList.toggle("active", i === currentPage);
                    btn.onclick = () => {
                        pagination.setAttribute("data-current", i);
                        renderPagination();
                    };
                    pagination.appendChild(btn);
                }

                const nextBtn = document.createElement("button");
                nextBtn.textContent = "Next";
                nextBtn.disabled = currentPage === totalPages;
                nextBtn.onclick = () => {
                    pagination.setAttribute("data-current", currentPage + 1);
                    renderPagination();
                };
                pagination.appendChild(nextBtn);
            }
        }

        window.addEventListener("DOMContentLoaded", () => {
            Array.from(tableBody.rows).forEach(row => (row.dataset.visible = "true"));
            pagination.setAttribute("data-current", "1");
            filterTable();
        });

        searchInput.addEventListener("keyup", filterTable);
        statusFilter.addEventListener("change", filterTable);

        function openDetailsModal(resNo, customer, date, pax, tables, total, reservationId, currentStatus, specialRequests, remarks, reference, paymentMethod, proofUrl, invalidReason, isLocked, rejectionCount) {
            const tableList = document.getElementById("detailTables");
            tableList.innerHTML = "";

            if (tables.includes("-")) {
                tables.split(",").forEach(tbl => {
                    const [num, price] = tbl.trim().split("-");
                    const li = document.createElement("li");
                    li.innerText = "Table " + num.trim() + " – ₱" + price.trim();
                    tableList.appendChild(li);
                });
            } else {
                tables.split(",").forEach(tbl => {
                    const li = document.createElement("li");
                    li.innerText = "Table " + tbl.trim();
                    tableList.appendChild(li);
                });
            }

            document.getElementById("detailReference").innerText = reference || "N/A";
            document.getElementById("detailPaymentMethod").innerText = paymentMethod || "N/A";

            const proofImg = document.getElementById("detailProof");
            const proofContainer = document.getElementById("detailProofContainer");
            if (proofUrl && proofUrl.trim() !== "") {
                proofImg.src = proofUrl;
                proofImg.style.display = "block";
                
                // Make image clickable to open in new tab
                proofContainer.onclick = function() {
                    window.open(proofUrl, '_blank');
                };
            } else {
                proofImg.style.display = "none";
                proofContainer.onclick = null;
            }

            const statusSelect = document.getElementById("detailStatus");
            const saveBtn = document.querySelector("#detailsModal .save-btn");
            const modalButtons = document.getElementById("modalButtons");
            const remarksField = document.getElementById("detailRemarks");
            const invalidReasonField = document.getElementById("detailInvalidReason");
            const modalContent = document.querySelector("#detailsModal .modal-content");
            const lockedNotice = document.getElementById("lockedNotice");

            // Reset modal state
            modalContent.classList.remove("completed-mode", "locked-mode", "status-pending", "status-reserved", "status-rejected", "status-completed");
            remarksField.readOnly = false;
            remarksField.style.cursor = "text";
            invalidReasonField.readOnly = false;
            invalidReasonField.style.cursor = "text";
            lockedNotice.style.display = "none";

            // Add status-specific accent class
            const statusClass = 'status-' + currentStatus.toLowerCase();
            modalContent.classList.add(statusClass);

            Array.from(modalButtons.querySelectorAll("button")).forEach(btn => {
                btn.style.display = "inline-block";
                btn.disabled = false;
            });

            statusSelect.disabled = false;
            Array.from(statusSelect.options).forEach(opt => (opt.disabled = false));

            // Check if this is a locked rejected reservation (2nd rejection)
            const isLockedRejected = (isLocked == 1 && currentStatus === "Rejected");

            if (isLockedRejected) {
                // Permanently locked - view only mode
                modalContent.classList.add("locked-mode");
                statusSelect.disabled = true;
                saveBtn.style.display = "none";
                remarksField.readOnly = true;
                remarksField.style.cursor = "not-allowed";
                invalidReasonField.readOnly = true;
                invalidReasonField.style.cursor = "not-allowed";
                lockedNotice.style.display = "block";
            } else if (currentStatus === "Completed") {
                // Completed reservations are also locked
                modalContent.classList.add("completed-mode");
                statusSelect.disabled = true;
                saveBtn.style.display = "none";
                remarksField.readOnly = true;
                remarksField.style.cursor = "not-allowed";
                invalidReasonField.readOnly = true;
                invalidReasonField.style.cursor = "not-allowed";
            } else if (currentStatus === "Rejected" && !isLockedRejected) {
                // First rejection - can only change to other statuses, not back to Rejected
                const rejectedOpt = Array.from(statusSelect.options).find(opt => opt.value === "Rejected");
                if (rejectedOpt) rejectedOpt.disabled = true;
                
                const pendingOpt = Array.from(statusSelect.options).find(opt => opt.value === "Pending");
                if (pendingOpt) pendingOpt.disabled = true;
            } else if (currentStatus === "Reserved") {
                // Reserved - cannot go back to Pending or Rejected
                const rejectedOpt = Array.from(statusSelect.options).find(opt => opt.value === "Rejected");
                if (rejectedOpt) rejectedOpt.disabled = true;
                
                const pendingOpt = Array.from(statusSelect.options).find(opt => opt.value === "Pending");
                if (pendingOpt) pendingOpt.disabled = true;
            }

            document.getElementById("detailTotal").innerText = total;
            document.getElementById("detailRequests").innerText = specialRequests || "None";
            document.getElementById("detailReservationId").value = reservationId;
            document.getElementById("detailStatus").value = currentStatus;
            document.getElementById("detailRemarks").value = remarks || "";
            document.getElementById("detailInvalidReason").value = invalidReason || "";

            document.getElementById("detailsModal").style.display = "flex";
        }

        function closeDetailsModal() {
            document.getElementById("detailsModal").style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>