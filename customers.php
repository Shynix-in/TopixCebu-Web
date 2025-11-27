<?php
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Logged-in user
$user_id = $_SESSION['user_id'];
$userRes = $conn->query("SELECT * FROM users WHERE user_id = '$user_id'");
$user = $userRes->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customers - Topix</title>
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

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .top-bar input {
            padding: 0.65rem 1rem;
            border-radius: 10px;
            border: 1px solid #3a3a3a;
            background: rgba(40, 40, 40, 0.8);
            color: #f0f0f0;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.2s ease;
            min-width: 300px;
            flex: 1;
            max-width: 500px;
        }

        .top-bar input:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        .top-bar input::placeholder {
            color: #888;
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
            text-align: left;
            font-size: 0.95rem;
            vertical-align: middle;
        }
        
        td {
            padding: 1.4rem 1.4rem;
            
        }
    
        th {
            padding: 1rem 1.2rem;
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

        /* Scrollbar for main */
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
            main {
                padding: 1.5rem;
            }

            .top-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .top-bar input {
                min-width: 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main>
        <h2>Customers</h2>

        <!-- Search Bar -->
        <div class="top-bar">
            <input type="text" id="searchBox" placeholder="🔍 Search name or email...">
        </div>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody id="customersTable"></tbody>
            </table>
        </div>

        <div class="pagination" id="pagination"></div>
    </main>

    <script>
        const rowsPerPage = 10;
        const tableBody = document.getElementById("customersTable");
        const pagination = document.getElementById("pagination");
        const searchBox = document.getElementById("searchBox");

        // Function to fetch customers and setup pagination
        async function fetchCustomers() {
            const search = searchBox.value;
            const response = await fetch(`fetch_customers.php?search=${encodeURIComponent(search)}`);
            tableBody.innerHTML = await response.text();

            // Make sure rows exist before setting visible dataset
            Array.from(tableBody.rows).forEach(row => row.dataset.visible = "true");
            pagination.dataset.current = "1";
            renderPagination();
        }

        // Pagination function
        function renderPagination() {
            const visibleRows = Array.from(tableBody.rows).filter(r => r.dataset.visible === "true");
            const totalPages = Math.ceil(visibleRows.length / rowsPerPage);
            let currentPage = Math.min(parseInt(pagination.dataset.current) || 1, totalPages || 1);

            // Hide all rows
            Array.from(tableBody.rows).forEach(row => row.style.display = "none");

            // Show rows for current page
            visibleRows.forEach((row, i) => {
                if (i >= (currentPage - 1) * rowsPerPage && i < currentPage * rowsPerPage) {
                    row.style.display = "";
                }
            });

            // Build pagination buttons
            pagination.innerHTML = "";
            if (totalPages > 1) {
                // Prev button
                const prev = document.createElement("button");
                prev.textContent = "Previous";
                prev.disabled = currentPage === 1;
                prev.onclick = () => {
                    pagination.dataset.current = currentPage - 1;
                    renderPagination();
                };
                pagination.appendChild(prev);

                // Sliding window of 5 pages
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

                // Next button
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

        // Search event
        searchBox.addEventListener("input", fetchCustomers);

        // Initialize
        window.addEventListener("DOMContentLoaded", fetchCustomers);
    </script>
</body>
</html>