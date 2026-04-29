<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';
$error = '';
$success = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Account created. Please login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT id, username, password FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "User not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Gadget Genie</title>
    <link rel="stylesheet" href="theme.css?v=<?php echo time(); ?>">
    <script>
        function toggleThemeCheckbox() {
            const isChecked = document.getElementById("theme-toggle-check").checked;
            const newTheme = isChecked ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            document.getElementById("toggleText").textContent = isChecked ? 'Light' : 'Dark';
        }
    </script>
</head>
<body>
    <div class="nav-bar">
        <div class="nav-left">
            <label class="theme-switch-wrapper">
                <input type="checkbox" id="theme-toggle-check" onchange="toggleThemeCheckbox()">
                <div class="theme-switch">
                    <div class="glass-ring"></div>
                    <div class="slider-text" id="toggleText">Dark</div>
                    <div class="slider-thumb">
                        <svg class="icon-moon" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 9 9c0-.46-.04-.92-.1-1.36a5.389 5.389 0 0 1-4.4 2.26 5.403 5.403 0 0 1-3.14-9.8c-.44-.06-.9-.1-1.36-.1z"/></svg>
                        <svg class="icon-sun" viewBox="0 0 24 24"><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/></svg>
                    </div>
                </div>
            </label>
        </div>
        <div class="nav-right">
            <a href="register.php" class="nav-pill" style="border-color:var(--accent-color); color:var(--accent-color);">Sign Up</a>
        </div>
    </div>

    <!-- Massive Background Typography -->
    <div class="hero-wrapper" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 100%; height: 400px; z-index: 0; pointer-events: none; margin: 0;">
        <div class="hero-title title-top" style="font-size: 8rem; top: 40px; left: 5%;">GADGET</div>
        <div class="hero-title title-bottom" style="font-size: 8rem; right: 5%; bottom: 40px; opacity: 0.1; position: absolute; z-index: 0;">GENIE</div>
    </div>

    <div style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 100px); position: relative; z-index: 10;">
        <div class="auth-container" style="margin: 0; width: 100%; max-width: 400px;">
        <h1 class="auth-title">Welcome Back</h1>
        
        <?php if ($error): ?>
            <div class="msg error-msg"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="msg success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="login.php">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn-accent" style="margin-top: 20px;">Secure Login</button>
        </form>
        
        <a href="register.php" class="link-text">Don't have an account? Sign up</a>
        </div>
    </div>

<script>
// Initialize Theme on load
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    const checkBox = document.getElementById("theme-toggle-check");
    if (savedTheme === 'light') {
        checkBox.checked = true;
        document.getElementById("toggleText").textContent = 'Light';
    } else {
        checkBox.checked = false;
        document.getElementById("toggleText").textContent = 'Dark';
    }
});
</script>
</body>
</html>
