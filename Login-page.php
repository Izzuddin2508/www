<?php
session_start();
include("Configuration.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login_input = $_POST['login_input']; // can be ID or Email
    $password = $_POST['password'];

    // Query: allow login by user_id or user_email
    $query = "SELECT * FROM user 
              WHERE (user_id='$login_input' OR user_email='$login_input') 
              AND user_password='$password'";

    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);

        // Check if user already logged in
        if ($row['is_logged_in'] == 1) {
            echo "<script>alert('⚠️ This account is already logged in elsewhere.');</script>";
        } else {
            // Mark as logged in
            mysqli_query($conn, "UPDATE user SET is_logged_in=1 WHERE user_id='{$row['user_id']}'");

            // Store session data
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['user_role'] = $row['user_role'];

            // Redirect based on user role
            if ($row['user_role'] == 'supervisor') {
                header("Location: Supervisor-dashboard.php");
                exit();
            } elseif ($row['user_role'] == 'student') {
                header("Location: Student-dashboard.php");
                exit();
            } elseif ($row['user_role'] == 'admin') {
                header("Location: Admin-dashboard.php");
                exit();
            } else {
                echo "<script>alert('❌ Invalid role.');</script>";
            }
        }
    } else {
        echo "<script>alert('❌ Invalid ID/Email or Password.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>USIM eThesis Login</title>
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
            border: 3px solid #001f3f; /* Navy blue border */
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
            color: #001f3f;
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
            background-color: #001f3f;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 95%;
        }

        input[type="submit"]:hover {
            background-color: #003366;
        }

        footer {
            margin-top: 40px;
            color: #666;
            font-size: 14px;
        }
    </style>
    <script>
        // Prevent form resubmission and keep URL hashed
        if (!window.location.hash) {
            window.location = window.location + '#';
            window.location.reload();
        }
    </script>
</head>
<body>
    <div class="login-container">
        <img src="img/Logo-usim.png" alt="USIM Logo" class="logo">
        <h2>USIM eThesis Login</h2>

        <form method="POST" action="">
            <label>Email or ID:</label><br>
            <input type="text" name="login_input" required><br>

            <label>Password:</label><br>
            <input type="password" name="password" required><br><br>

            <input type="submit" value="Login">
        </form>
    </div>

    <footer>
        <p>© 2025 Universiti Sains Islam Malaysia - eThesis System</p>
    </footer>
</body>
</html>
