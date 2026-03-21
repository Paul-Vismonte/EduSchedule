<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session configuration for InfinityFree
ini_set('session.save_path', '/tmp');
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);
ini_set('session.gc_maxlifetime', 1440);
session_start();

// Redirect if already logged in
if (isset($_SESSION['teacher_id'])) {
    header('Location: index.php');
    exit();
}

// Initialize variables
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/db_connect_infinityfree.php';
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        try {
            // Prepare SQL to prevent SQL injection
            $stmt = $pdo->prepare("SELECT id, first_name, last_name, password_hash, is_approved FROM teachers WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            // Verify password and check if account is approved
            if ($user && password_verify($password, $user['password_hash'])) {
                if (!$user['is_approved']) {
                    $error = '<div class="alert alert-warning">
                                <i class="fas fa-clock"></i>
                                <div>
                                    <h4>Account Pending Approval</h4>
                                    <p>Your account is currently under review by our administrators. Please wait and Thank you for your patience.</p>
                                </div>
                            </div>';
                } else {
                    // Only set session if account is approved
                    $_SESSION['teacher_id'] = $user['id'];
                    $_SESSION['teacher_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    
                    // Update last login (optional)
                    // $pdo->prepare("UPDATE teachers SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                    
                    // Redirect to dashboard
                    header('Location: index.php');
                    exit();
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again later.';
            // Log error: error_log($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - EduSchedule</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
:root {
    --primary-color: #4a6fa5;
    --primary-light: #6b8cae;
    --error-color: #dc3545;
    --text-color: #2c3e50;
    --border-color: #e1e4e8;
    --shadow: 0 10px 30px rgba(0,0,0,0.15);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: linear-gradient(135deg, #6b8cae, #4a6fa5);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

/* Glassmorphism card */
.login-container {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    padding: 2.5rem;
    border-radius: 20px;
    box-shadow: var(--shadow);
    width: 100%;
    max-width: 420px;
    animation: fadeIn 0.8s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Logo */
.login-logo {
    text-align: center;
    margin-bottom: 2rem;
    font-size: 2.2rem;
    font-weight: 600;
    color: var(--primary-color);
    position: relative;
}
.login-logo::after {
    content: "";
    display: block;
    margin: 0.6rem auto 0;
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-color), var(--primary-light));
    border-radius: 2px;
}

/* Form group */
.form-group {
    margin-bottom: 1.5rem;
    position: relative;
}
.form-group label {
    display: block;
    margin-bottom: 0.4rem;
    font-weight: 500;
    color: var(--text-color);
}
.form-group input {
    width: 100%;
    padding: 0.9rem 1rem 0.9rem 2.8rem;
    border: 1.5px solid var(--border-color);
    border-radius: 10px;
    font-size: 1rem;
    background: #f9fafc;
    transition: 0.3s;
}
.form-group input:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 8px rgba(74,111,165,0.2);
    background: #fff;
}
.input-icon {
    position: absolute;
    left: 0.9rem;
    top: 50%;
    transform: translateY(-5%);
    color: var(--primary-light);
    font-size: 1rem;
}

/* Alert messages */
.alert {
    display: flex;
    align-items: flex-start;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    animation: fadeIn 0.3s ease;
}

.alert i {
    font-size: 1.5rem;
    margin-right: 1rem;
    margin-top: 0.2rem;
}

.alert-warning {
    background-color: #fff8e6;
    border-left: 4px solid #ffc107;
    color: #856404;
}

.alert-warning i {
    color: #ffc107;
}

.alert h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1.1rem;
}

.alert p {
    margin: 0;
    font-size: 0.95rem;
    line-height: 1.5;
}

/* Error message */
.error-message {
    background: rgba(220,53,69,0.1);
    color: var(--error-color);
    padding: 0.8rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
    text-align: center;
    animation: shake 0.3s ease;
}
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    75% { transform: translateX(4px); }
}

/* Button */
.btn-login {
    width: 100%;
    padding: 1rem;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
}
.btn-login:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(74,111,165,0.35);
}
.btn-login:active {
    transform: translateY(0);
    box-shadow: none;
}

/* Links */
.login-footer {
    margin-top: 2rem;
    font-size: 0.9rem;
    text-align: center;
    color: var(--text-color);
}
.login-footer a {
    color: var(--primary-color);
    font-weight: 500;
    text-decoration: none;
}
.login-footer a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>
<div class="login-container">
    <div class="login-logo"><i class="fas fa-graduation-cap"></i> EduSchedule</div>

    <?php if ($error): ?>
        <?php if (strpos($error, '<div') === 0): ?>
            <?php echo $error; ?>
        <?php else: ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="form-group">
            <label for="email">Email Address</label>
            <i class="fas fa-envelope input-icon"></i>
            <input type="email" id="email" name="email" required placeholder="Enter your email"
                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <i class="fas fa-lock input-icon"></i>
            <input type="password" id="password" name="password" required placeholder="Enter your password">
        </div>

        <div style="text-align:right; margin:-0.5rem 0 1rem;">
            <a href="admin_login.php" style="font-size:0.85rem;">Log In Admin</a>
        </div>

        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt" style="margin-right:8px;"></i> Sign In
        </button>
    </form>

    <div class="login-footer">
        <p>Don't have an account? <a href="register.php">Create an account</a></p>
    </div>
</div>
</body>
</html>
