<?php
session_start();
include 'config.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $newPassword     = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);
    $user_id         = $_SESSION['user_id'];

    // Validation checks
    if ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match!";
    } elseif (strlen($newPassword) < 8) {
        $error = "Password must be at least 8 characters long!";
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $error = "Password must contain at least one uppercase letter!";
    } elseif (!preg_match('/[a-z]/', $newPassword)) {
        $error = "Password must contain at least one lowercase letter!";
    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $error = "Password must contain at least one number!";
    } elseif (!preg_match('/[\W_]/', $newPassword)) {
        $error = "Password must contain at least one special character!";
    } else {
        // Hash new password securely
        $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $stmt->bind_param("si", $hashedNewPassword, $user_id);

        if ($stmt->execute()) {
            session_regenerate_id(true);
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Change Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
      background: linear-gradient(135deg, #0f0f0f 0%, #1e1e1e 100%);
      color: #f0f0f0;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 1rem;
    }

    .card {
      background: rgba(30, 30, 30, 0.98);
      backdrop-filter: blur(20px);
      padding: 3rem 2.5rem;
      border-radius: 20px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.6);
      border: 1px solid #333;
      width: 100%;
      max-width: 460px;
      text-align: center;
      animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .card h2 {
      font-size: 2rem;
      color: #fff;
      margin-bottom: 0.5rem;
      font-weight: 700;
      letter-spacing: -0.5px;
    }

    .card .subtitle {
      color: #999;
      font-size: 0.95rem;
      margin-bottom: 2rem;
      font-weight: 400;
    }

    .error {
      color: #ffcccc;
      background: rgba(160, 0, 0, 0.15);
      border: 1px solid rgba(160, 0, 0, 0.5);
      border-left: 4px solid #a00000;
      padding: 0.9rem 1.1rem;
      border-radius: 10px;
      margin-bottom: 1.5rem;
      font-size: 0.9rem;
      text-align: left;
      animation: slideIn 0.3s ease;
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .error::before {
      content: '⚠';
      font-size: 1.2rem;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateX(-10px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .input-group {
      position: relative;
      margin: 1.5rem 0;
      text-align: left;
    }

    .input-group input {
      width: 100%;
      padding: 0.85rem 1rem;
      border: 1px solid #3a3a3a;
      border-radius: 10px;
      background: rgba(40, 40, 40, 0.8);
      color: #f0f0f0;
      font-size: 0.95rem;
      outline: none;
      transition: all 0.2s ease;
    }

    .input-group input::placeholder {
      color: transparent;
    }

    .input-group input:focus {
      border-color: #a00000;
      background: rgba(40, 40, 40, 0.95);
      box-shadow: 0 0 0 3px rgba(160, 0, 0, 0.1);
    }

    .input-group label {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #888;
      font-size: 0.95rem;
      pointer-events: none;
      transition: all 0.2s ease;
      background: transparent;
      padding: 0 0.3rem;
    }

    .input-group input:focus + label,
    .input-group input:not(:placeholder-shown) + label {
      top: -10px;
      left: 0.8rem;
      font-size: 0.8rem;
      color: #a00000;
      background: rgba(30, 30, 30, 0.98);
      font-weight: 600;
    }

    .requirements {
      text-align: left;
      margin: 1.5rem 0;
      padding: 1rem;
      background: rgba(40, 40, 40, 0.5);
      border-radius: 10px;
      border: 1px solid #333;
    }

    .requirements p {
      font-size: 0.85rem;
      color: #ddd;
      margin-bottom: 0.5rem;
      font-weight: 500;
    }

    .requirements ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .requirements li {
      font-size: 0.85rem;
      color: #999;
      padding: 0.3rem 0;
      padding-left: 1.5rem;
      position: relative;
    }

    .requirements li::before {
      content: '○';
      position: absolute;
      left: 0.3rem;
      color: #666;
    }

    button[type="submit"] {
      width: 100%;
      background: linear-gradient(135deg, #a00000, #800000);
      color: #fff;
      border: none;
      padding: 0.85rem 1.5rem;
      border-radius: 10px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      margin-top: 1.5rem;
      box-shadow: 0 2px 8px rgba(160, 0, 0, 0.3);
    }

    button[type="submit"]:hover {
      background: linear-gradient(135deg, #c00000, #a00000);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(160, 0, 0, 0.4);
    }

    button[type="submit"]:active {
      transform: translateY(0);
    }

    @media (max-width: 480px) {
      .card {
        padding: 2rem 1.5rem;
      }

      .card h2 {
        font-size: 1.75rem;
      }
    }
  </style>
</head>
<body>
  <div class="card">
    <h2>Change Password</h2>
    <p class="subtitle">Please create a strong, secure password</p>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <div class="input-group">
        <input type="password" name="new_password" id="new_password" placeholder=" " required>
        <label for="new_password">New Password</label>
      </div>

      <div class="input-group">
        <input type="password" name="confirm_password" id="confirm_password" placeholder=" " required>
        <label for="confirm_password">Confirm Password</label>
      </div>

      <div class="requirements">
        <p>Password Requirements:</p>
        <ul>
          <li>At least 8 characters long</li>
          <li>One uppercase letter (A-Z)</li>
          <li>One lowercase letter (a-z)</li>
          <li>One number (0-9)</li>
          <li>One special character (!@#$%)</li>
        </ul>
      </div>

      <button type="submit">Update Password</button>
    </form>
  </div>
</body>
</html>
