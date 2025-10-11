<?php
session_start();
include("Configuration.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] == 'register') {
        // Registration process
        $user_id = $_POST['user_id']; // Changed from user_number to user_id
        $user_email = $_POST['user_email'];
        $user_password = $_POST['user_password'];
        $confirm_password = $_POST['confirm_password'];
        $full_name = $_POST['full_name'];
        $faculty = $_POST['faculty'];
        $program_or_department = $_POST['program_or_department'];

        // Validate passwords match
        if ($user_password !== $confirm_password) {
            echo "<script>alert('❌ Passwords do not match.');</script>";
        } else {
            // Check if user_id exists and is not already registered
            $check_query = "SELECT * FROM user WHERE user_id='$user_id'";
            $check_result = mysqli_query($conn, $check_query);

            if (mysqli_num_rows($check_result) == 1) {
                $user_data = mysqli_fetch_assoc($check_result);
                
                // Check if user already has email and password (already registered)
                if (!empty($user_data['user_email']) && !empty($user_data['user_password'])) {
                    echo "<script>alert('❌ This user ID is already registered.');</script>";
                } else {
                    // Check if email is already used by another user
                    $email_check = "SELECT * FROM user WHERE user_email='$user_email' AND user_id != '$user_id'";
                    $email_result = mysqli_query($conn, $email_check);
                    
                    if (mysqli_num_rows($email_result) > 0) {
                        echo "<script>alert('❌ This email is already registered.');</script>";
                    } else {
                        // Update user with email and password
                        $update_query = "UPDATE user SET user_email='$user_email', user_password='$user_password' WHERE user_id='$user_id'";
                        
                        if (mysqli_query($conn, $update_query)) {
                            // Create role-specific record
                            $user_role = $user_data['user_role'];
                            
                            if ($user_role == 'student') {
                                $role_query = "INSERT INTO student (user_id, student_name, student_faculty, student_program) 
                                               VALUES ('$user_id', '$full_name', '$faculty', '$program_or_department')";
                            } elseif ($user_role == 'supervisor') {
                                $role_query = "INSERT INTO supervisor (user_id, supervisor_name, supervisor_faculty, supervisor_department) 
                                               VALUES ('$user_id', '$full_name', '$faculty', '$program_or_department')";
                            }
                            
                            if (mysqli_query($conn, $role_query)) {
                                echo "<script>alert('✅ Registration successful! You can now login.'); window.location.href='Login-page.php';</script>";
                            } else {
                                echo "<script>alert('❌ Registration failed. Please try again.');</script>";
                            }
                        } else {
                            echo "<script>alert('❌ Registration failed. Please try again.');</script>";
                        }
                    }
                }
            } else {
                echo "<script>alert('❌ Invalid user ID. Please contact admin.');</script>";
            }
        }
    } else {
        // Login process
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

                // Redirect to unified dashboard
                header("Location: Dashboard.php");
                exit();
            }
        } else {
            echo "<script>alert('❌ Invalid ID/Email or Password.');</script>";
        }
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

        .toggle-container {
            margin-bottom: 20px;
        }

        .toggle-btn {
            background-color: #f0f0f0;
            border: 1px solid #001f3f;
            color: #001f3f;
            padding: 8px 20px;
            margin: 0 5px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .toggle-btn.active {
            background-color: #001f3f;
            color: white;
        }

        .toggle-btn:hover {
            background-color: #003366;
            color: white;
        }

        .form-container {
            margin-top: 20px;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"] {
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

        .admin-link {
            margin-top: 20px;
            text-align: center;
        }

        footer {
            margin-top: 40px;
            color: #666;
            font-size: 14px;
        }

        .info-text {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
            font-style: italic;
        }
    </style>
    <script>
        // Prevent form resubmission and keep URL hashed
        if (!window.location.hash) {
            window.location = window.location + '#';
            window.location.reload();
        }

        // Toggle between login and register forms
        function showLogin() {
            document.getElementById('loginForm').classList.add('active');
            document.getElementById('registerForm').classList.remove('active');
            document.getElementById('loginBtn').classList.add('active');
            document.getElementById('registerBtn').classList.remove('active');
        }

        function showRegister() {
            document.getElementById('loginForm').classList.remove('active');
            document.getElementById('registerForm').classList.add('active');
            document.getElementById('loginBtn').classList.remove('active');
            document.getElementById('registerBtn').classList.add('active');
        }

        // Initialize login form as default
        window.onload = function() {
            showLogin();
        }
    </script>
</head>
<body>
    <div class="login-container">
        <img src="img/Logo-usim.png" alt="USIM Logo" class="logo">
        <h2>USIM eThesis System</h2>

        <!-- Toggle Buttons -->
        <div class="toggle-container">
            <button type="button" class="toggle-btn" id="loginBtn" onclick="showLogin()">Login</button>
            <button type="button" class="toggle-btn" id="registerBtn" onclick="showRegister()">Register</button>
        </div>

        <!-- Login Form -->
        <div class="form-container">
            <div id="loginForm" class="form-section">
                <h3>Login to Your Account</h3>
                <form method="POST" action="">
                    <label>Email or ID:</label><br>
                    <input type="text" name="login_input" required><br>

                    <label>Password:</label><br>
                    <input type="password" name="password" required><br><br>

                    <input type="submit" value="Login">
                </form>
            </div>

            <!-- Register Form -->
            <div id="registerForm" class="form-section">
                <h3>Register Your Account</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="register">
                    
                    <label>User ID:</label><br>
                    <input type="text" name="user_id" required placeholder="Enter your assigned user ID (e.g., S2024001)"><br>
                    <div class="info-text">* User ID must be provided by admin</div>

                    <label>Full Name:</label><br>
                    <input type="text" name="full_name" required placeholder="Enter your full name"><br>

                    <label>Email:</label><br>
                    <input type="email" name="user_email" required placeholder="Enter your email address"><br>

                    <label>Faculty:</label><br>
                    <input type="text" name="faculty" required placeholder="Enter your faculty"><br>

                    <label>Program/Department:</label><br>
                    <input type="text" name="program_or_department" required placeholder="Program (for students) or Department (for supervisors)"><br>

                    <label>Password:</label><br>
                    <input type="password" name="user_password" required placeholder="Create a password"><br>

                    <label>Confirm Password:</label><br>
                    <input type="password" name="confirm_password" required placeholder="Confirm your password"><br><br>

                    <input type="submit" value="Register">
                </form>
                <div class="info-text">
                    * You must have a valid user ID assigned by admin to register<br>
                    * Contact admin if you don't have a user ID
                </div>
            </div>
        </div>

        <div class="admin-link">
            <a href="Admin-login.php" style="color: #001f3f; text-decoration: none; font-size: 14px;">
                🔐 Admin Login
            </a>
        </div>
    </div>

    <footer>
        <p>© 2025 Universiti Sains Islam Malaysia - eThesis System</p>
    </footer>
</body>
</html>
