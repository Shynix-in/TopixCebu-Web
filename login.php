<?php
session_start();
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email' LIMIT 1");

    if ($query && mysqli_num_rows($query) > 0) {
        $user = mysqli_fetch_assoc($query);

        if (password_verify($password, $user['password'])) {
            
            if ($user['status'] === 'disabled') {
                $error = 'Your account has been disabled. Please contact the administrator.';
            } else {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];

                session_regenerate_id(true);

                if (password_verify("TempPass123!", $user['password'])) {
                    header("Location: change-password.php");
                    exit;
                }

                header("Location: dashboard.php");
                exit;
            }

        } else {
            $error = 'Invalid email or password!';
        }
    } else {
        $error = 'Invalid email or password!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In - TopixCebu</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            height: 100vh;
            display: flex;
            background: linear-gradient(135deg, #0a0a0a 0%, #1a1a1a 100%);
            color: #f5f5f5;
            overflow: hidden;
            position: relative;
        }

        .login-container {
            flex: 0 0 550px;
            background: rgba(20, 20, 20, 0.95);
            backdrop-filter: blur(20px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 50px;
            box-shadow: 4px 0 40px rgba(0, 0, 0, 0.5);
            position: relative;
            z-index: 1;
            border-right: 1px solid rgba(128, 0, 0, 0.2);
        }

        .login-box {
            width: 100%;
            max-width: 420px;
        }

        .brand-section {
            margin-bottom: 3rem;
        }

        .brand-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #800000, #a00000);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 20px rgba(128, 0, 0, 0.3);
        }

        .login-box h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #fff;
            letter-spacing: -0.5px;
        }

        .login-box p {
            font-size: 1rem;
            color: #999;
            font-weight: 400;
            line-height: 1.5;
        }

        .input-group {
            margin-bottom: 24px;
            position: relative;
        }

        .input-field-container {
            position: relative;
        }

        .input-field {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #2a2a2a;
            border-radius: 12px;
            background: rgba(30, 30, 30, 0.8);
            color: #f5f5f5;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
        }

        .input-field::placeholder {
            color: transparent;
        }

        .input-field:focus {
            border-color: #a00000;
            background: rgba(30, 30, 30, 0.95);
            box-shadow: 0 0 0 4px rgba(160, 0, 0, 0.1);
            outline: none;
            transform: translateY(-1px);
        }

        .input-group label {
            position: absolute;
            top: 15px;
            left: 18px;
            color: #777;
            font-size: 1rem;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .input-field:focus + label,
        .input-field:not(:placeholder-shown) + label {
            top: -10px;
            left: 14px;
            font-size: 0.8rem;
            color: #a00000;
            background: #1a1a1a;
            padding: 0 6px;
            font-weight: 600;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            padding: 5px;
            border-radius: 6px;
        }

        .toggle-password:hover {
            color: #a00000;
            background: rgba(160, 0, 0, 0.1);
        }

        .login-button {
            width: 100%;
            padding: 16px;
            margin-top: 32px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            color: #fff;
            background: linear-gradient(135deg, #800000 0%, #a00000 100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 8px 24px rgba(128, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
        }

        .login-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .login-button:hover::before {
            left: 100%;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(128, 0, 0, 0.5);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .image-logo-side {
            flex: 1;
            background: url("uploads/login photo3.jpeg") center center / cover no-repeat;
            position: relative;
            overflow: hidden;
        }

        .image-logo-side::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.6) 0%, rgba(40, 40, 40, 0.5) 100%);
            backdrop-filter: blur(2px);
        }

        /* Animated gradient overlay */
        .image-logo-side::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(45deg, 
                transparent 30%, 
                rgba(128, 0, 0, 0.1) 50%, 
                transparent 70%);
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { transform: translateX(-100%) translateY(-100%); }
            50% { transform: translateX(100%) translateY(100%); }
        }

        .logo-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 10;
            text-align: center;
            animation: fadeInScale 0.8s ease-out;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }

        .logo-overlay img {
            max-width: 350px;
            height: auto;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.6));
        }

        .error-message {
            background: rgba(160, 0, 0, 0.15);
            border: 1px solid rgba(160, 0, 0, 0.5);
            border-left: 4px solid #a00000;
            color: #ffcccc;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 0.95rem;
            animation: slideIn 0.4s ease-out;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .error-message::before {
            content: '⚠';
            font-size: 1.2rem;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Input focus glow effect */
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 5px rgba(160, 0, 0, 0.3); }
            50% { box-shadow: 0 0 20px rgba(160, 0, 0, 0.5); }
        }

        .input-field:focus {
            animation: glow 2s ease-in-out infinite;
        }

        @media (max-width: 1000px) {
            .login-container {
                flex: 1;
                padding: 40px 30px;
                background: rgba(20, 20, 20, 0.98);
            }
            .image-logo-side {
                display: none;
            }
            .login-box h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }
            .login-box h1 {
                font-size: 1.8rem;
            }
            .brand-icon {
                width: 45px;
                height: 45px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="brand-section">
                <!-- <div class="brand-icon">🍽️</div> -->
                <h1>Welcome Back</h1>
                <p>Sign in to continue to TopixCebu</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form action="" method="POST">
                <div class="input-group">
                    <div class="input-field-container">
                        <input type="text" id="username" name="email" class="input-field" required placeholder=" " value="">
                        <label for="username">Email Address</label>
                    </div>
                </div>

                <div class="input-group">
                    <div class="input-field-container">
                        <input type="password" id="password" name="password" class="input-field" required placeholder=" ">
                        <label for="password">Password</label>
                        <span class="toggle-password" id="togglePassword" title="Show password">👁️</span>
                    </div>
                </div>

                <button type="submit" name="login" class="login-button">Sign In</button>
            </form>
        </div>
    </div>

    <div class="image-logo-side">
        <div class="logo-overlay">
            <img src="uploads/login logo.png" alt="TopixCebu Logo">
        </div>
    </div>
    
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput  = document.querySelector('#password');
        
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.textContent = type === 'text' ? '🙈' : '👁️';
            this.style.color = (type === 'text') ? '#a00000' : '#666';
        });

        // Add smooth focus transitions
        const inputs = document.querySelectorAll('.input-field');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>