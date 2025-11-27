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

// Fetch all tables with manual status handling (no time-based interval)
$sql = "
    SELECT 
        t.table_id,
        t.table_number,
        t.capacity,
        t.price,
        CASE
            -- OCCUPIED: reservation/walkin today whose time has arrived and not completed
            WHEN EXISTS (
                SELECT 1
                FROM reservation_tables rt
                JOIN reservations r ON rt.reservation_id = r.reservation_id
                WHERE rt.table_id = t.table_id
                  AND r.status_id IN (2) -- reserved but not completed
                  AND DATE(r.reservation_datetime) = CURDATE()
                  AND TIME(r.reservation_datetime) <= TIME(NOW())
            )
            OR EXISTS (
                SELECT 1
                FROM walk_in_tables wt
                JOIN walk_ins w ON wt.walk_in_id = w.walk_in_id
                WHERE wt.table_id = t.table_id
                  AND w.status_id IN (2) -- reserved but not completed
                  AND DATE(w.walk_in_datetime) = CURDATE()
                  AND TIME(w.walk_in_datetime) <= TIME(NOW())
            )
            THEN 'Occupied'

            -- RESERVED: reservation/walkin today but scheduled later
            WHEN EXISTS (
                SELECT 1
                FROM reservation_tables rt
                JOIN reservations r ON rt.reservation_id = r.reservation_id
                WHERE rt.table_id = t.table_id
                  AND r.status_id IN (2)
                  AND DATE(r.reservation_datetime) = CURDATE()
                  AND TIME(r.reservation_datetime) > TIME(NOW())
            )
            OR EXISTS (
                SELECT 1
                FROM walk_in_tables wt
                JOIN walk_ins w ON wt.walk_in_id = w.walk_in_id
                WHERE wt.table_id = t.table_id
                  AND w.status_id IN (2)
                  AND DATE(w.walk_in_datetime) = CURDATE()
                  AND TIME(w.walk_in_datetime) > TIME(NOW())
            )
            THEN 'Reserved'

            -- AVAILABLE: no current or upcoming reservation/walkin
            ELSE 'Available'
        END AS availability
    FROM tables t
    ORDER BY CAST(t.table_number AS UNSIGNED)
";


$result = $conn->query($sql);
$tables = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Tables - Topix</title>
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
        justify-content: flex-end;
        margin-bottom: 1.5rem;
    }

    .top-bar button {
        background: linear-gradient(135deg, #a00000, #800000);
        color: #fff;
        border: none;
        padding: 0.7rem 1.5rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(160, 0, 0, 0.3);
    }

    .top-bar button:hover {
        background: linear-gradient(135deg, #c00000, #a00000);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
    }

    .top-bar button:active {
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
        vertical-align: middle;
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

    /* Status badges */
    .status-available {
        background: #16a34a;
        color: #fff;
        padding: 0.45rem 0.9rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
    }

    .status-reserved {
        background: #a00000;
        color: #fff;
        padding: 0.45rem 0.9rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
    }

    .status-occupied {
        background: #eecd56;
        color: #333;
        padding: 0.45rem 0.9rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
    }

    /* Actions column */
    td:last-child {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        padding: 1rem;
    }

    .action-edit,
    .action-delete {
        padding: 0.5rem 1rem;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.2s ease;
    }

    .action-edit {
        background: #0066cc;
        color: #fff;
    }

    .action-edit:hover {
        background: #0052a3;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 102, 204, 0.4);
    }

    .action-delete {
        background: #800000;
        color: #fff;
    }

    .action-delete:hover {
        background: #a00000;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(128, 0, 0, 0.4);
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

    .modal.show {
        display: flex;
    }

    .modal-content {
        background: rgba(30, 30, 30, 0.98);
        backdrop-filter: blur(20px);
        padding: 2rem;
        border-radius: 16px;
        width: 450px;
        max-width: 90%;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
        border: 1px solid #333;
        position: relative;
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
        color: #fff;
        font-size: 1.5rem;
        font-weight: 600;
    }

    #deleteTableModal .modal-content h3 {
        text-align: center;
    }

    .modal-content p {
        margin-bottom: 1.5rem;
        text-align: center;
        color: #ddd;
        line-height: 1.5;
    }

    .modal-content label {
        display: block;
        margin-bottom: 0.4rem;
        color: #ddd;
        font-weight: 500;
        font-size: 0.9rem;
    }

    .required::after {
        content: ' *';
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
        margin-bottom: 1rem;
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

    .modal-footer {
        display: flex;
        gap: 0.75rem;
        margin-top: 1.5rem;
    }

    .modal-footer button {
        flex: 1;
        padding: 0.75rem;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.95rem;
        transition: all 0.2s ease;
    }

    .modal-footer button[type="button"] {
        background: rgba(60, 60, 60, 0.8);
        color: #fff;
    }

    .modal-footer button[type="button"]:hover {
        background: rgba(80, 80, 80, 0.9);
        transform: translateY(-1px);
    }

    .modal-footer button[type="submit"] {
        background: linear-gradient(135deg, #a00000, #800000);
        color: #fff;
    }

    .modal-footer button[type="submit"]:hover {
        background: linear-gradient(135deg, #c00000, #a00000);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
    }

    @media (max-width: 768px) {
        main {
            padding: 1.5rem;
        }

        .modal-content {
            width: 95%;
        }
    }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<main>
    <h2>Tables</h2>
    <div class="top-bar">
        <button onclick="showModal('addTableModal')">+ Add Table</button>
    </div>

    <div class="table-container">
        <table id="tablesTable">
            <thead>
                <tr>
                    <th>Table Number</th>
                    <th>Capacity</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="tablesBody">
                <?php if(count($tables) > 0): ?>
                    <?php foreach($tables as $row): ?>
                        <tr id="table-row-<?= $row['table_id'] ?>">
                            <td><?= htmlspecialchars($row['table_number']) ?></td>
                            <td><?= htmlspecialchars($row['capacity']) ?></td>
                            <td>₱<?= number_format($row['price'],2) ?></td>
                            <td><span class="<?= strtolower($row['availability']) == 'available' ? 'status-available' : (strtolower($row['availability']) == 'reserved' ? 'status-reserved' : 'status-occupied') ?>"><?= $row['availability'] ?></span></td>
                            <td>
                                <button class="action-edit" onclick="openEditModal(<?= $row['table_id'] ?>, <?= $row['table_number'] ?>, <?= $row['capacity'] ?>, <?= $row['price'] ?>)">Edit</button>
                                <button class="action-delete" onclick="openDeleteModal(<?= $row['table_id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">No tables found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination" id="pagination"></div>
</main>

<!-- Add Table Modal -->
<div id="addTableModal" class="modal">
    <div class="modal-content">
        <h3>Add Table</h3>
        <form id="addTableForm">
            <label class="required">Table Number</label>
            <input type="number" name="table_number" placeholder="Enter table number" required>

            <label class="required">Capacity</label>
            <input type="number" name="capacity" placeholder="Enter capacity" required>

            <label class="required">Price</label>
            <input type="number" name="price" step="0.01" placeholder="Enter price" required>

            <div class="modal-footer">
                <button type="button" onclick="hideModal('addTableModal')">Cancel</button>
                <button type="submit">Add Table</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Table Modal -->
<div id="editTableModal" class="modal">
    <div class="modal-content">
        <h3>Edit Table <span id="edit_table_display_number"></span></h3>
        <form id="editTableForm">
            <input type="hidden" name="table_id" id="edit_table_id">
            <input type="hidden" name="table_number" id="edit_table_number_hidden">

            <label class="required">Capacity</label>
            <input type="number" name="capacity" id="edit_capacity" placeholder="Enter capacity" required>

            <label class="required">Price</label>
            <input type="number" name="price" id="edit_price" step="0.01" placeholder="Enter price" required>

            <div class="modal-footer">
                <button type="button" onclick="hideModal('editTableModal')">Cancel</button>
                <button type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Table Modal -->
<div id="deleteTableModal" class="modal">
    <div class="modal-content">
        <h3>Delete Table</h3>
        <p>Are you sure you want to delete this table? This action cannot be undone.</p>
        <form id="deleteTableForm">
            <input type="hidden" name="table_id" id="delete_table_id">
            <div class="modal-footer">
                <button type="button" onclick="hideModal('deleteTableModal')">Cancel</button>
                <button type="submit">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
/* Modal Functions */
function showModal(id){ document.getElementById(id).classList.add('show'); }
function hideModal(id){ document.getElementById(id).classList.remove('show'); }

/* Pagination */
let currentPage = 1;
const rowsPerPage = 10;
const tableBody = document.getElementById("tablesBody");
const pagination = document.getElementById("pagination");

function renderPagination() {
    const rows = Array.from(tableBody.rows);
    const totalPages = Math.ceil(rows.length / rowsPerPage);
    if(currentPage > totalPages) currentPage = totalPages || 1;

    rows.forEach((row, i) => {
        row.style.display = (i >= (currentPage-1)*rowsPerPage && i < currentPage*rowsPerPage) ? "" : "none";
    });

    pagination.innerHTML = "";
    if(totalPages <= 1) return;

    const prev = document.createElement("button");
    prev.textContent="Previous";
    prev.disabled=currentPage===1;
    prev.onclick=()=>{currentPage--; renderPagination();};
    pagination.appendChild(prev);

    let start = Math.max(1, currentPage - 2);
    let end = Math.min(totalPages, start + 4);
    if (end - start < 4) start = Math.max(1, end - 4);

    for(let i=start;i<=end;i++){
        const btn=document.createElement("button");
        btn.textContent=i;
        if(i===currentPage) btn.classList.add("active");
        btn.onclick=()=>{ currentPage=i; renderPagination();};
        pagination.appendChild(btn);
    }

    const next = document.createElement("button");
    next.textContent="Next";
    next.disabled=currentPage===totalPages;
    next.onclick=()=>{ currentPage++; renderPagination();};
    pagination.appendChild(next);
}

/* Add Table */
document.getElementById("addTableForm").addEventListener("submit", function(e){
    e.preventDefault();
    const formData = new FormData(this);
    fetch("add_table.php",{method:"POST", body:formData})
    .then(res=>res.json())
    .then(data=>{
        if(data.success){
            const tbody = tableBody;
            const row = document.createElement("tr");
            row.id = "table-row-" + data.table_id;
            row.innerHTML = `
                <td>${data.table_number}</td>
                <td>${data.capacity}</td>
                <td>₱${parseFloat(data.price).toFixed(2)}</td>
                <td><span class="${data.availability.toLowerCase()==='available'?'status-available':'status-reserved'}">${data.availability}</span></td>
                <td>
                    <button class="action-edit" onclick="openEditModal(${data.table_id},${data.table_number},${data.capacity},${data.price})">Edit</button>
                    <button class="action-delete" onclick="openDeleteModal(${data.table_id})">Delete</button>
                </td>
            `;
            tbody.appendChild(row);
            hideModal('addTableModal');
            this.reset();
            renderPagination();
        } else alert(data.message);
    }).catch(err=>{ console.error(err); alert("Error adding table."); });
});

/* Edit Table */
function openEditModal(id, number, capacity, price){
    document.getElementById('edit_table_id').value=id;
    document.getElementById('edit_table_number_hidden').value=number;
    document.getElementById('edit_table_display_number').textContent=" #" + number;
    document.getElementById('edit_capacity').value=capacity;
    document.getElementById('edit_price').value=price;
    showModal('editTableModal');
}

document.getElementById("editTableForm").addEventListener("submit", function(e){
    e.preventDefault();
    const formData = new FormData(this);
    fetch("edit_table.php",{method:"POST", body:formData})
    .then(res=>res.json())
    .then(data=>{
        if(data.success){
            const row = document.getElementById("table-row-"+data.table_id);
            if(row){
                row.innerHTML = `
                    <td>${data.table_number}</td>
                    <td>${data.capacity}</td>
                    <td>₱${parseFloat(data.price).toFixed(2)}</td>
                    <td><span class="${data.availability.toLowerCase()==='available'?'status-available':'status-reserved'}">${data.availability}</span></td>
                    <td>
                        <button class="action-edit" onclick="openEditModal(${data.table_id},${data.table_number},${data.capacity},${data.price})">Edit</button>
                        <button class="action-delete" onclick="openDeleteModal(${data.table_id})">Delete</button>
                    </td>
                `;
            }
            hideModal('editTableModal');
            renderPagination();
        } else alert(data.message);
    }).catch(err=>{ console.error(err); alert("Error updating table."); });
});

/* Delete Table */
function openDeleteModal(id){
    document.getElementById('delete_table_id').value=id;
    showModal('deleteTableModal');
}

document.getElementById("deleteTableForm").addEventListener("submit", function(e){
    e.preventDefault();
    const formData = new FormData(this);
    fetch("delete_table.php",{method:"POST", body:formData})
    .then(res=>res.json())
    .then(data=>{
        if(data.success){
            const row = document.getElementById("table-row-"+data.table_id);
            if(row) row.remove();
            hideModal('deleteTableModal');
            renderPagination();
        } else alert(data.message);
    }).catch(err=>{ console.error(err); alert("Error deleting table."); });
});

/* Close modals when clicking outside */
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
}

/* Initialize */
renderPagination();
</script>
</body>
</html>