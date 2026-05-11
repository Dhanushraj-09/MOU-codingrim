<?php
// auth/login.php
session_start();
require_once '../config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['college_id'] = $user['college_id'];
            
            // Track last login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../college/dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Login - MOU of codingrim</title>
    <link rel="stylesheet" href="../assets/css/theme.css?v=2.2">
    <style>
        :root { color-scheme: light !important; }
        html, body { background-color: #f9fafb !important; margin: 0; padding: 0; height: 100%; }
        .auth-container { display: flex; height: 100vh; width: 100%; overflow: hidden; }
        .auth-hero { 
            flex: 1; 
            background: #f1f5f9; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            padding: 80px;
            position: relative;
        }
        .hero-graphics {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 40%;
            background: linear-gradient(0deg, rgba(37, 99, 235, 0.05) 0%, transparent 100%);
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="auth-container">
        <div class="auth-hero">
            <div class="hero-content" style="position: relative; z-index: 10;">
                <div style="margin-bottom: 48px;">
                    <img src="../assets/images/logo.png" alt="Coding Rim Logo" style="max-width: 200px; height: auto;">
                </div>
                <h1>Streamlining <span>Institutional</span> Partnership.</h1>
                <p style="font-size: 1.1rem; color: #64748b; margin-top: 24px; max-width: 480px; line-height: 1.6;">A unified platform for MOU tracking, event coordination, and administrative compliance for modern educational hubs.</p>
            </div>
            <div class="hero-graphics"></div>
        </div>

        <div class="auth-form-section">
            <div class="auth-card" style="width: 100%; max-width: 320px; align-self: center;">
                <h2>Welcome Back</h2>
                <p>Enter your credentials to access your dashboard.</p>
                
                <?php if ($error): ?>
                    <div style="background: #fef2f2; border: 1px solid #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="alert-circle" style="width: 16px;"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="form-group">
                        <label>Institutional Email</label>
                        <div class="input-wrapper">
                            <input type="email" name="email" placeholder="e.g. admin@college.edu" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <label style="margin-bottom: 0;">Password</label>
                            <a href="#" style="font-size: 0.75rem; color: #2563eb; font-weight: 700; text-decoration: none;">Forgot?</a>
                        </div>
                        <div class="input-wrapper">
                            <input type="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary" style="padding: 14px; font-size: 1rem; display: flex; align-items: center; justify-content: center; gap: 10px;">
                        Sign In <i data-lucide="arrow-right" style="width: 18px;"></i>
                    </button>
                </form>

                <div style="margin-top: 40px; text-align: center; border-top: 1px solid #f1f5f9; padding-top: 24px;">
                    <p style="font-size: 0.85rem; color: #94a3b8;">Difficulties logging in? <br> <a href="#" style="color: #2563eb; font-weight: 700; text-decoration: none;">Contact System Support</a></p>
                </div>
            </div>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
