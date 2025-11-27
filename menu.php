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

// Fetch categories & statuses for filters
$categoriesRes = $conn->query("SELECT category_id, category_name FROM menu_category ORDER BY category_id ASC");
$statusesRes = $conn->query("SELECT status_id, status_name FROM menu_status ORDER BY status_id ASC");

// Re-fetch for Modals
$categoriesRes2 = $conn->query("SELECT category_id, category_name FROM menu_category ORDER BY category_id ASC");
$statusesRes2 = $conn->query("SELECT status_id, status_name FROM menu_status ORDER BY status_id ASC");
$categoriesRes3 = $conn->query("SELECT category_id, category_name FROM menu_category ORDER BY category_id ASC");
$statusesRes3 = $conn->query("SELECT status_id, status_name FROM menu_status ORDER BY status_id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Menu Management - Topix</title>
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

        .top-bar > div {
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
            min-width: 180px;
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

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            padding-bottom: 2rem;
        }

        .menu-card {
            background: rgba(30, 30, 30, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            border: 1px solid #333;
            transition: all 0.2s ease;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.5);
        }

        .menu-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 1px solid #333;
        }

        .menu-card .content {
            padding: 1.25rem;
        }

        .menu-card h4 {
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
            color: #fff;
            font-weight: 600;
        }

        .menu-card p {
            font-size: 0.9rem;
            margin-bottom: 1rem;
            color: #999;
            height: 40px;
            overflow: hidden;
            line-height: 1.4;
        }

        .menu-card .price {
            font-weight: 700;
            font-size: 1.3rem;
            color: #f5c518;
            margin-bottom: 0.75rem;
            letter-spacing: -0.5px;
        }

        .menu-card .status {
            font-size: 0.85rem;
            margin-bottom: 1rem;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            display: inline-block;
            background: rgba(60, 60, 60, 0.6);
            color: #ddd;
            font-weight: 500;
        }

        .menu-card .actions {
            display: flex;
            gap: 0.5rem;
            padding-top: 0.75rem;
            border-top: 1px solid #333;
        }

        .edit-btn,
        .delete-btn {
            flex: 1;
            padding: 0.6rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }

        .edit-btn {
            background: #0066cc;
            color: #fff;
        }

        .edit-btn:hover {
            background: #0052a3;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 102, 204, 0.4);
        }

        .delete-btn {
            background: #800000;
            color: #fff;
        }

        .delete-btn:hover {
            background: #a00000;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(128, 0, 0, 0.4);
        }

        /* Unavailable styling */
        .menu-card.unavailable {
            position: relative;
        }

        .menu-card.unavailable img,
        .menu-card.unavailable .content > *:not(.actions) {
            filter: grayscale(100%) brightness(0.6);
        }

        .menu-card.unavailable .actions {
            filter: none;
            opacity: 1;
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
            width: 480px;
            max-width: 90%;
            max-height: 85vh;
            overflow-y: auto;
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
            resize: vertical;
        }

        .modal-content input:focus,
        .modal-content select:focus,
        .modal-content textarea:focus {
            border-color: #a00000;
            background: rgba(40, 40, 40, 0.95);
            box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
        }

        /* Custom file input */
        .custom-file-input {
            cursor: pointer;
        }

        .custom-file-input::-webkit-file-upload-button {
            padding: 0.6rem 1rem;
            background: linear-gradient(135deg, #800000, #a00000);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-right: 1rem;
        }

        .custom-file-input::-webkit-file-upload-button:hover {
            background: linear-gradient(135deg, #a00000, #c00000);
            transform: translateY(-1px);
        }

        .button-row {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .button-row button {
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

        .delete-btn {
            background: linear-gradient(135deg, #800000, #a00000);
            color: #fff;
        }

        .delete-btn:hover {
            background: linear-gradient(135deg, #a00000, #c00000);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
        }

        /* Delete confirmation modal */
        #deleteConfirmModal .modal-content {
            max-width: 420px;
            text-align: center;
        }

        #deleteConfirmModal h3 {
            color: #ff6b6b;
            margin-bottom: 1rem;
        }

        #deleteConfirmModal p {
            margin-bottom: 1.5rem;
            color: #ddd;
            line-height: 1.5;
        }

        /* Scrollbar */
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

        .modal-content::-webkit-scrollbar {
            width: 6px;
        }

        .modal-content::-webkit-scrollbar-track {
            background: rgba(30, 30, 30, 0.5);
        }

        .modal-content::-webkit-scrollbar-thumb {
            background: #555;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            main {
                padding: 1.5rem;
            }

            .top-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .top-bar > div {
                flex-direction: column;
            }

            .top-bar input,
            .top-bar select {
                min-width: 100%;
            }

            .menu-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main>
        <h2>Menu Management</h2>
        <div class="top-bar">
            <div>
                <input type="text" id="searchBox" placeholder="🔍 Search menu item...">
                <select id="categoryFilter">
                    <option value="0">All Categories</option>
                    <?php while ($cat = $categoriesRes->fetch_assoc()) : ?>
                        <option value="<?= $cat['category_id']; ?>"><?= htmlspecialchars($cat['category_name']); ?></option>
                    <?php endwhile; ?>
                </select>
                <select id="statusFilter">
                    <option value="0">All Status</option>
                    <?php while ($stat = $statusesRes->fetch_assoc()) : ?>
                        <option value="<?= $stat['status_id']; ?>"><?= htmlspecialchars($stat['status_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button class="add-btn" onclick="openAddModal()">+ Add Menu</button>
        </div>

        <div class="menu-grid" id="menuGrid"></div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>Add Menu Item</h3>
            <form id="addMenuForm">
                <label>Image File (Optional)</label>
                <input type="file" name="menu_pic" accept="image/*" class="custom-file-input">

                <label>Menu Name <span class="required">*</span></label>
                <input type="text" name="menu_item" placeholder="Enter menu name" required>

                <label>Description</label>
                <textarea name="description" rows="3" placeholder="Enter description"></textarea>

                <label>Price <span class="required">*</span></label>
                <input type="number" step="0.01" name="price" placeholder="0.00" required>

                <label>Category <span class="required">*</span></label>
                <select name="category_id" required>
                    <option value="">Select Category</option>
                    <?php while ($c = $categoriesRes2->fetch_assoc()) : ?>
                        <option value="<?= $c['category_id']; ?>"><?= htmlspecialchars($c['category_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Status</label>
                <select name="status_id">
                    <?php while ($s = $statusesRes2->fetch_assoc()) : ?>
                        <option value="<?= $s['status_id']; ?>"><?= htmlspecialchars($s['status_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <div class="button-row">
                    <button type="button" class="close-btn" onclick="closeAddModal()">Cancel</button>
                    <button type="submit" class="save-btn">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3>Edit Menu Item</h3>
            <form id="editMenuForm">
                <input type="hidden" name="menu_id" id="edit_menu_id">

                <label>Image URL</label>
                <input type="text" name="menu_pic" id="edit_menu_pic" placeholder="e.g. burger.jpg">

                <label>Menu Name <span class="required">*</span></label>
                <input type="text" name="menu_item" id="edit_menu_item" placeholder="Enter menu name" required>

                <label>Description</label>
                <textarea name="description" id="edit_description" rows="3" placeholder="Enter description"></textarea>

                <label>Price <span class="required">*</span></label>
                <input type="number" step="0.01" name="price" id="edit_price" placeholder="0.00" required>

                <label>Category <span class="required">*</span></label>
                <select name="category_id" id="edit_category_id">
                    <option value="">Select Category</option>
                    <?php while ($c = $categoriesRes3->fetch_assoc()) : ?>
                        <option value="<?= $c['category_id']; ?>"><?= htmlspecialchars($c['category_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Status</label>
                <select name="status_id" id="edit_status_id">
                    <?php while ($s = $statusesRes3->fetch_assoc()) : ?>
                        <option value="<?= $s['status_id']; ?>"><?= htmlspecialchars($s['status_name']); ?></option>
                    <?php endwhile; ?>
                </select>

                <div class="button-row">
                    <button type="button" class="close-btn" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="save-btn">Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="modal">
        <div class="modal-content">
            <h3>Delete Menu Item</h3>
            <p>Are you sure you want to delete this menu item? This action cannot be undone.</p>
            <div class="button-row">
                <button onclick="closeDeleteModal()" class="close-btn">Cancel</button>
                <button id="confirmDeleteBtn" class="delete-btn">Delete</button>
            </div>
        </div>
    </div>

    <script>
        async function fetchMenu() {
            const search = document.getElementById("searchBox").value;
            const category = document.getElementById("categoryFilter").value;
            const status = document.getElementById("statusFilter").value;

            const response = await fetch(`fetch_menu.php?search=${encodeURIComponent(search)}&category=${category}&status=${status}`);
            const data = await response.json();

            const grid = document.getElementById("menuGrid");
            grid.innerHTML = "";

            data.forEach(menu => {
                const card = document.createElement("div");
                card.className = "menu-card";

                if (menu.status_name.toLowerCase() === "unavailable") {
                    card.classList.add("unavailable");
                }

                card.innerHTML = `
                    <img src="${menu.menu_pic ? 'uploads/' + menu.menu_pic : 'uploads/no-image.png'}" alt="${menu.menu_item}">
                    <div class="content">
                        <h4>${menu.menu_item}</h4>
                        <p>${menu.description || 'No description'}</p>
                        <div class="price">₱${parseFloat(menu.price).toFixed(2)}</div>
                        <div class="status">Status: ${menu.status_name}</div>
                        <div class="actions">
                            <button class="edit-btn" onclick='openEditModal(${JSON.stringify(menu)})'>Edit</button>
                            <button class="delete-btn" onclick='prepareDelete(${menu.menu_id})'>Delete</button>
                        </div>
                    </div>
                `;

                grid.appendChild(card);
            });
        }

        function openAddModal() {
            document.getElementById("addModal").style.display = "flex";
        }

        function closeAddModal() {
            document.getElementById("addModal").style.display = "none";
            document.getElementById("addMenuForm").reset();
        }

        function openEditModal(menu) {
            document.getElementById("edit_menu_id").value = menu.menu_id;
            document.getElementById("edit_menu_pic").value = menu.menu_pic;
            document.getElementById("edit_menu_item").value = menu.menu_item;
            document.getElementById("edit_description").value = menu.description;
            document.getElementById("edit_price").value = menu.price;
            document.getElementById("edit_category_id").value = menu.category_id;
            document.getElementById("edit_status_id").value = menu.status_id;
            
            document.getElementById("editModal").style.display = "flex";
        }

        function closeEditModal() {
            document.getElementById("editModal").style.display = "none";
            document.getElementById("editMenuForm").reset();
        }

        window.onload = fetchMenu;
        document.getElementById("searchBox").addEventListener("keyup", fetchMenu);
        document.getElementById("categoryFilter").addEventListener("change", fetchMenu);
        document.getElementById("statusFilter").addEventListener("change", fetchMenu);

        document.getElementById("addMenuForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            const response = await fetch("add_menu.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();
            if (result.success) {
                closeAddModal();
                fetchMenu();
            } else {
                alert("Failed to add menu: " + (result.error || "Unknown error"));
            }
        });

        document.getElementById("editMenuForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            const response = await fetch("edit_menu.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();
            if (result.success) {
                closeEditModal();
                fetchMenu();
            } else {
                alert("Failed to update menu: " + (result.error || "Unknown error"));
            }
        });

        let menuToDelete = null;

        function prepareDelete(menuId) {
            menuToDelete = menuId;
            document.getElementById("deleteConfirmModal").style.display = "flex";
        }

        function closeDeleteModal() {
            menuToDelete = null;
            document.getElementById("deleteConfirmModal").style.display = "none";
        }

        document.getElementById("confirmDeleteBtn").addEventListener("click", async () => {
            if (!menuToDelete) return;

            const response = await fetch("delete_menu.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ menu_id: menuToDelete })
            });

            const result = await response.json();
            if (result.success) {
                closeDeleteModal();
                fetchMenu();
            } else {
                alert("Failed to delete menu item: " + (result.error || "Unknown error"));
            }
        });

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>