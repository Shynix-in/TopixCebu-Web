<?php
session_start();
require 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get logged-in user
$user_id = $_SESSION['user_id'];
$userRes = $conn->query("SELECT * FROM users WHERE user_id = '$user_id'");
$user = $userRes->fetch_assoc();

// Fetch roles for filters & dropdowns
$rolesRes = $conn->query("SELECT role_id, role_name FROM roles WHERE role_id IN (1,2,3) ORDER BY role_id ASC");
$roles = $conn->query("SELECT role_id, role_name FROM roles WHERE role_id IN (2,3)");
$roles2 = $conn->query("SELECT role_id, role_name FROM roles WHERE role_id IN (1,2,3)");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Accounts - Topix</title>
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
            justify-content: space-between;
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

        .filters {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .top-bar input,
        .top-bar select {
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

        .top-bar input:focus,
        .top-bar select:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        .top-bar input::placeholder {
            color: #888;
        }

        .top-bar button.add-btn {
            background: linear-gradient(135deg, #a00000, #800000);
            color: #fff;
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(160, 0, 0, 0.3);
        }

        .top-bar button.add-btn:hover {
            background: linear-gradient(135deg, #c00000, #a00000);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        .top-bar button.add-btn:active {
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

        th,
        td {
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

        td.actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .edit-btn,
        .disable-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #fff;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }

        .edit-btn {
            background: #0066cc;
        }

        .edit-btn:hover {
            background: #0052a3;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 102, 204, 0.4);
        }

        .disable-btn {
            background: #800000;
        }

        .disable-btn:hover {
            background: #a00000;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(128, 0, 0, 0.4);
        }

        .disabled-row {
            opacity: 0.5;
            background: rgba(20, 20, 20, 0.5) !important;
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

        /* Modals */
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
            width: 450px;
            max-width: 90%;
            color: #fff;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
            border: 1px solid #333;
            animation: modalFadeIn 0.2s ease;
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

        .modal-content label {
            display: block;
            margin-top: 1rem;
            margin-bottom: 0.4rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #ddd;
        }

        .required {
            color: #ff6b6b;
            font-weight: 600;
        }

        .modal-content input,
        .modal-content select {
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

        .modal-content input:focus,
        .modal-content select:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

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
            font-weight: 600;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .save-btn {
            background: linear-gradient(135deg, #0066cc, #0052a3);
            color: #fff;
        }

        .save-btn:hover {
            background: linear-gradient(135deg, #0052a3, #004080);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 102, 204, 0.4);
        }

        .close-btn {
            background: rgba(60, 60, 60, 0.8);
            color: #fff;
        }

        .close-btn:hover {
            background: rgba(80, 80, 80, 0.9);
            transform: translateY(-1px);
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
            .top-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .filters {
                flex-direction: column;
            }

            .top-bar input,
            .top-bar select {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main>
        <h2>User Accounts</h2>

        <div class="top-bar">
            <div class="filters">
                <input type="text" id="searchBox" placeholder="🔍 Search name or email...">
                <select id="roleFilter">
                    <option value="0">All Roles</option>
                    <?php while ($role = $rolesRes->fetch_assoc()) : ?>
                        <option value="<?= $role['role_id']; ?>"><?= htmlspecialchars($role['role_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button class="add-btn" onclick="openAddModal()">+ Add Account</button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="accountsTable"></tbody>
            </table>
        </div>
        <div class="pagination" id="accountsPagination"></div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>Add Account</h3>
            <form id="addAccountForm">
                <label>First Name <span class="required">*</span></label>
                <input type="text" name="first_name" placeholder="Enter first name" required>

                <label>Last Name <span class="required">*</span></label>
                <input type="text" name="last_name" placeholder="Enter last name" required>

                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" placeholder="Enter email" required>

                <label>Phone</label>
                <input type="text" name="phone" placeholder="Enter phone">

                <label>Role <span class="required">*</span></label>
                <select name="role_id" required>
                    <option value="">Select Role</option>
                    <?php while ($r = $roles->fetch_assoc()) : ?>
                        <option value="<?= $r['role_id']; ?>"><?= htmlspecialchars($r['role_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <div class="modal-buttons">
                    <button type="button" class="close-btn" onclick="closeAddModal()">Cancel</button>
                    <button type="submit" class="save-btn">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3>Edit Account</h3>
            <form id="editAccountForm">
                <input type="hidden" name="user_id" id="edit_user_id">

                <label>First Name <span class="required">*</span></label>
                <input type="text" name="first_name" id="edit_first_name" required>

                <label>Last Name <span class="required">*</span></label>
                <input type="text" name="last_name" id="edit_last_name" required>

                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" id="edit_email" required>

                <label>Phone</label>
                <input type="text" name="phone" id="edit_phone">

                <div class="modal-buttons">
                    <button type="button" class="close-btn" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="save-btn">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal Functions
        function openAddModal() {
            document.getElementById("addModal").style.display = "flex";
        }

        function closeAddModal() {
            document.getElementById("addModal").style.display = "none";
        }

        function openEditModal(user) {
            document.getElementById("edit_user_id").value = user.user_id;
            document.getElementById("edit_first_name").value = user.first_name;
            document.getElementById("edit_last_name").value = user.last_name;
            document.getElementById("edit_email").value = user.email;
            document.getElementById("edit_phone").value = user.phone;
            document.getElementById("editModal").style.display = "flex";
        }

        function closeEditModal() {
            document.getElementById("editModal").style.display = "none";
        }

        // Form Handling
        document.getElementById("addAccountForm").addEventListener("submit", async e => {
            e.preventDefault();
            await fetch("create_account.php", {
                method: "POST",
                body: new FormData(e.target)
            });
            closeAddModal();
            e.target.reset();
            fetchAccounts();
        });

        document.getElementById("editAccountForm").addEventListener("submit", async e => {
            e.preventDefault();
            const res = await fetch("edit_account.php", {
                method: "POST",
                body: new FormData(e.target)
            });
            const result = await res.json();
            if (result.success) {
                closeEditModal();
                fetchAccounts();
            } else {
                alert(result.message);
            }
        });

        // Pagination
        const rowsPerPage = 10;
        let currentPage = 1;

        async function fetchAccounts() {
            const search = document.getElementById("searchBox").value;
            const role = document.getElementById("roleFilter").value;
            const res = await fetch(`fetch_accounts.php?search=${encodeURIComponent(search)}&role=${role}`);
            const data = await res.json();

            // Sort alphabetically by first_name
            data.sort((a, b) => a.first_name.localeCompare(b.first_name, undefined, { sensitivity: 'base' }));

            const tbody = document.getElementById("accountsTable");
            tbody.innerHTML = "";

            data.forEach(user => {
                const tr = document.createElement("tr");
                if(user.status === 'disabled') tr.classList.add('disabled-row');

                tr.innerHTML = `
                    <td>${user.first_name}</td>
                    <td>${user.last_name}</td>
                    <td>${user.email}</td>
                    <td>${user.phone || '-'}</td>
                    <td>${user.role_name}</td>
                    <td class="actions">
                        <button class='edit-btn' data-user='${JSON.stringify(user)}'>Edit</button>
                        <button class='disable-btn' onclick='toggleStatus(${user.user_id})'>
                            ${user.status === 'disabled' ? 'Enable' : 'Disable'}
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            setupPagination();
            attachEditButtons();
        }

        function attachEditButtons() {
            document.querySelectorAll(".edit-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    const user = JSON.parse(btn.dataset.user);
                    openEditModal(user);
                });
            });
        }

        function setupPagination() {
            const tbody = document.getElementById("accountsTable");
            const rows = Array.from(tbody.querySelectorAll("tr"));
            const pagination = document.getElementById("accountsPagination");
            pagination.innerHTML = "";

            const totalPages = Math.ceil(rows.length / rowsPerPage) || 1;
            if(currentPage > totalPages) currentPage = totalPages;

            rows.forEach((row, index) => {
                row.style.display = (index >= (currentPage-1)*rowsPerPage && index < currentPage*rowsPerPage) ? "" : "none";
            });

            const prev = document.createElement("button");
            prev.textContent = "Previous";
            prev.disabled = currentPage === 1;
            prev.onclick = () => { currentPage--; setupPagination(); };
            pagination.appendChild(prev);

            let start = Math.max(1, currentPage - 2);
            let end = Math.min(totalPages, start + 4);
            if (end - start < 4) start = Math.max(1, end - 4);

            for(let i=start; i<=end; i++) {
                const btn = document.createElement("button");
                btn.textContent = i;
                if(i === currentPage) btn.classList.add("active");
                btn.onclick = () => { currentPage = i; setupPagination(); };
                pagination.appendChild(btn);
            }

            const next = document.createElement("button");
            next.textContent = "Next";
            next.disabled = currentPage === totalPages;
            next.onclick = () => { currentPage++; setupPagination(); };
            pagination.appendChild(next);
        }

        async function toggleStatus(user_id) {
            if (!confirm("Are you sure you want to change this user's status?")) return;

            try {
                const res = await fetch("toggle_status.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "user_id=" + encodeURIComponent(user_id)
                });

                const result = await res.json();

                if (result.success) {
                    alert(result.message);
                    fetchAccounts();
                } else {
                    alert(result.message || "Failed to update status.");
                }
            } catch (err) {
                console.error(err);
                alert("An error occurred while updating the status.");
            }
        }

        // Event listeners
        document.getElementById("searchBox").addEventListener("keyup", () => { currentPage = 1; fetchAccounts(); });
        document.getElementById("roleFilter").addEventListener("change", () => { currentPage = 1; fetchAccounts(); });
        window.onload = fetchAccounts;

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>