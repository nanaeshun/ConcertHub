<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $referred_by = !empty($_POST['referred_by']) ? trim($_POST['referred_by']) : null;
    
    $errors = [];
    
    if (empty($fullname)) {
        $errors[] = 'Full name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered. Please login.';
        } else {
            // Find referrer ID if referral code provided
            $referrer_id = null;
            if ($referred_by) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
                $stmt->execute([$referred_by]);
                $referrer = $stmt->fetch();
                if ($referrer) {
                    $referrer_id = $referrer['id'];
                }
            }
            
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
            
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, referral_code, referred_by, is_verified) VALUES (?, ?, ?, ?, ?, 0)");
            if ($stmt->execute([$fullname, $email, $hashedPassword, $referral_code, $referrer_id])) {
                // Auto-login after registration (optional)
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $fullname;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user';
                
                // You can send a verification email here (optional)
                header('Location: index.php');
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
        }
        .requirement-list {
            list-style: none;
            padding-left: 0;
            font-size: 12px;
            margin-top: 5px;
        }
        .requirement-list li {
            margin-bottom: 3px;
            color: #e74c3c;
        }
        .requirement-list li.valid {
            color: #2ecc71;
            text-decoration: line-through;
        }
    </style>
    <script>
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const reqs = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[^A-Za-z0-9]/.test(password)
            };
            
            document.getElementById('req-length').className = reqs.length ? 'valid' : '';
            document.getElementById('req-uppercase').className = reqs.uppercase ? 'valid' : '';
            document.getElementById('req-lowercase').className = reqs.lowercase ? 'valid' : '';
            document.getElementById('req-number').className = reqs.number ? 'valid' : '';
            document.getElementById('req-special').className = reqs.special ? 'valid' : '';
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            if (passwordInput) {
                passwordInput.addEventListener('input', checkPasswordStrength);
            }
        });
    </script>
</head>
<body class="auth-page">
    <div class="auth-container glass-card">
        <div class="auth-header">
            <i class="fas fa-user-plus"></i>
            <h2>Create Account</h2>
            <p>Join the concert community</p>
        </div>
        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Full Name</label>
                <input type="text" name="fullname" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <input type="password" name="password" id="password" required>
                <div class="password-strength">
                    <ul class="requirement-list">
                        <li id="req-length">✓ At least 8 characters</li>
                        <li id="req-uppercase">✓ At least one uppercase letter (A-Z)</li>
                        <li id="req-lowercase">✓ At least one lowercase letter (a-z)</li>
                        <li id="req-number">✓ At least one number (0-9)</li>
                        <li id="req-special">✓ At least one special character (!@#$%^&*)</li>
                    </ul>
                </div>
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <label><i class="fas fa-gift"></i> Referral Code (Optional)</label>
                <input type="text" name="referred_by" placeholder="Enter code if you have one">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>
        <p class="auth-footer">Already have an account? <a href="login.php">Login</a></p>
    </div>
</body>
</html>