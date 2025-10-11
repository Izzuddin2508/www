<?php
session_start();
include 'Configuration.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Admin-login.php");
    exit();
}

// Handle user registration
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_user'])) {
    $user_id = $_POST['user_id'];
    $user_email = $_POST['user_email'];
    $user_password = $_POST['user_password'];
    $user_role = $_POST['user_role'];
    $name = $_POST['name'];
    $faculty = $_POST['faculty'];
    $program = $_POST['program'];
    $department = $_POST['department'];

    // Check if user_id or email already exists
    $check_query = "SELECT * FROM user WHERE user_id='$user_id' OR user_email='$user_email'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error_message = "User ID or Email already exists!";
    } else {
        // Insert into user table
        $user_query = "INSERT INTO user (user_id, user_email, user_password, user_role, is_logged_in) 
                       VALUES ('$user_id', '$user_email', '$user_password', '$user_role', 0)";
        
        if (mysqli_query($conn, $user_query)) {
            // Insert into role-specific table
            if ($user_role == 'student') {
                $role_query = "INSERT INTO student (user_id, student_name, student_faculty, student_program) 
                               VALUES ('$user_id', '$name', '$faculty', '$program')";
            } elseif ($user_role == 'supervisor') {
                $role_query = "INSERT INTO supervisor (user_id, supervisor_name, supervisor_faculty, supervisor_department) 
                               VALUES ('$user_id', '$name', '$faculty', '$department')";
            }
            
            if (mysqli_query($conn, $role_query)) {
                $success_message = "User registered successfully!";
            } else {
                $error_message = "Error registering user: " . mysqli_error($conn);
            }
        } else {
            $error_message = "Error creating user account: " . mysqli_error($conn);
        }
    }
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    $user_id_to_delete = $_GET['delete_user'];
    
    // Delete from role-specific table first
    $delete_student = "DELETE FROM student WHERE user_id='$user_id_to_delete'";
    $delete_supervisor = "DELETE FROM supervisor WHERE user_id='$user_id_to_delete'";
    
    mysqli_query($conn, $delete_student);
    mysqli_query($conn, $delete_supervisor);
    
    // Delete from user table
    $delete_user = "DELETE FROM user WHERE user_id='$user_id_to_delete'";
    if (mysqli_query($conn, $delete_user)) {
        $success_message = "User deleted successfully!";
    } else {
        $error_message = "Error deleting user: " . mysqli_error($conn);
    }
}

// Fetch all users with their details
$users_query = "
    SELECT u.*, 
           s.student_name, s.student_faculty, s.student_program,
           sup.supervisor_name, sup.supervisor_faculty, sup.supervisor_department
    FROM user u
    LEFT JOIN student s ON u.user_id = s.user_id
    LEFT JOIN supervisor sup ON u.user_id = sup.user_id
    ORDER BY u.user_number DESC
";
$users_result = mysqli_query($conn, $users_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - USIM eThesis</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }

        .header {
            background-color: #dc3545;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 20px;
        }

        .alert {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .btn {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background-color: #c82333;
        }

        .btn-success {
            background-color: #28a745;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-danger {
            background-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .logout-btn {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .section-title {
            color: #dc3545;
            border-bottom: 2px solid #dc3545;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🔐 Admin Dashboard - USIM eThesis</h1>
        <div class="logout-btn">
            <a href="logout.php" class="btn">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Register New User Section -->
        <div class="card">
            <h2 class="section-title">Register New User</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>User ID:</label>
                        <input type="text" name="user_id" required>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="user_email" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="password" name="user_password" required>
                    </div>
                    <div class="form-group">
                        <label>Role:</label>
                        <select name="user_role" required onchange="toggleRoleFields()">
                            <option value="">Select Role</option>
                            <option value="student">Student</option>
                            <option value="supervisor">Supervisor</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" name="name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Faculty:</label>
                        <input type="text" name="faculty" required>
                    </div>
                    <div class="form-group" id="program-field">
                        <label>Program:</label>
                        <input type="text" name="program">
                    </div>
                    <div class="form-group" id="department-field" style="display: none;">
                        <label>Department:</label>
                        <input type="text" name="department">
                    </div>
                </div>

                <button type="submit" name="register_user" class="btn btn-success">Register User</button>
            </form>
        </div>

        <!-- Users List Section -->
        <div class="card">
            <h2 class="section-title">All Users</h2>
            <table>
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Name</th>
                        <th>Faculty</th>
                        <th>Program/Department</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($user['user_email']); ?></td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; color: white; font-size: 12px; 
                                    background-color: <?php echo $user['user_role'] == 'student' ? '#28a745' : ($user['user_role'] == 'supervisor' ? '#007bff' : '#dc3545'); ?>">
                                    <?php echo ucfirst($user['user_role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                if ($user['user_role'] == 'student') {
                                    echo htmlspecialchars($user['student_name']);
                                } elseif ($user['user_role'] == 'supervisor') {
                                    echo htmlspecialchars($user['supervisor_name']);
                                } else {
                                    echo 'Admin';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($user['user_role'] == 'student') {
                                    echo htmlspecialchars($user['student_faculty']);
                                } elseif ($user['user_role'] == 'supervisor') {
                                    echo htmlspecialchars($user['supervisor_faculty']);
                                } else {
                                    echo 'System';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($user['user_role'] == 'student') {
                                    echo htmlspecialchars($user['student_program']);
                                } elseif ($user['user_role'] == 'supervisor') {
                                    echo htmlspecialchars($user['supervisor_department']);
                                } else {
                                    echo 'Administration';
                                }
                                ?>
                            </td>
                            <td>
                                <span style="color: <?php echo $user['is_logged_in'] ? 'green' : 'red'; ?>">
                                    <?php echo $user['is_logged_in'] ? 'Online' : 'Offline'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="?delete_user=<?php echo $user['user_id']; ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this user?')"
                                   style="padding: 5px 10px; font-size: 12px;">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleRoleFields() {
            const role = document.querySelector('select[name="user_role"]').value;
            const programField = document.getElementById('program-field');
            const departmentField = document.getElementById('department-field');
            
            if (role === 'student') {
                programField.style.display = 'block';
                departmentField.style.display = 'none';
                programField.querySelector('input').required = true;
                departmentField.querySelector('input').required = false;
            } else if (role === 'supervisor') {
                programField.style.display = 'none';
                departmentField.style.display = 'block';
                programField.querySelector('input').required = false;
                departmentField.querySelector('input').required = true;
            } else {
                programField.style.display = 'none';
                departmentField.style.display = 'none';
                programField.querySelector('input').required = false;
                departmentField.querySelector('input').required = false;
            }
        }
    </script>
</body>
</html>
