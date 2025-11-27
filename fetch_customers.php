<?php
require 'config.php';

$search = $_GET['search'] ?? '';
$search = "%$search%";

// Query customers (users with role_id = 4)
$sql = "SELECT user_id, first_name, last_name, email, phone, created_at
        FROM users
        WHERE role_id = 4
          AND (first_name LIKE ? 
           OR last_name LIKE ? 
           OR email LIKE ?)
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $search, $search, $search);
$stmt->execute();
$result = $stmt->get_result();

// Build table rows
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>" . htmlspecialchars($row['first_name']) . "</td>
                <td>" . htmlspecialchars($row['last_name']) . "</td>
                <td>" . htmlspecialchars($row['email']) . "</td>
                <td>" . htmlspecialchars($row['phone']) . "</td>
                <td>" . date('d F Y', strtotime($row['created_at'])) . "</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='5' style='text-align:center; padding:1rem;'>No customers found</td></tr>";
}

$stmt->close();
$conn->close();
