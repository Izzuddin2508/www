<?php
session_start();

// Hardcoded admin credentials
$admin_username = "admin";
$admin_password = "admin123";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($username === $admin_username && $password === $admin_password) {
        // Set admin session
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        
        // Redirect to admin dashboard
        header("Location: Admin-dashboard.php");
        exit();
    } else {
        $error_message = "Invalid admin credentials!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - USIM eThesis</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: white;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        .login-container {
            width: 400px;
            margin: 80px auto;
            padding: 30px;
            border: 3px solid #dc3545; /* Red border for admin */
            border-radius: 10px;
            background-color: #f9f9f9;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1);
        }

        img.logo {
            width: 100px;
            height: auto;
            margin-bottom: 15px;
        }

        h2 {
            color: #dc3545;
            margin-bottom: 30px;
        }

        .error {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        input[type="text"],
        input[type="password"] {
            width: 90%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        input[type="submit"] {
            background-color: #dc3545;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 95%;
        }

        input[type="submit"]:hover {
            background-color: #c82333;
        }

        .back-link {
            margin-top: 20px;
        }

        .back-link a {
            color: #001f3f;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        footer {
            margin-top: 40px;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="img/Logo-usim.png" alt="USIM Logo" class="logo">
        <h2>🔐 Admin Login</h2>

        <?php if (isset($error_message)): ?>
            <div class="error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Admin Username:</label><br>
            <input type="text" name="username" required><br>

            <label>Admin Password:</label><br>
            <input type="password" name="password" required><br><br>

            <input type="submit" value="Login as Admin">
        </form>

        <div class="back-link">
            <a href="Login-page.php">← Back to User Login</a>
        </div>
    </div>

    <footer>
        <p>© 2025 Universiti Sains Islam Malaysia - eThesis System</p>
    </footer>
</body>
</html>
