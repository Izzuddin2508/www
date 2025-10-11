<?php
session_start();
include 'Configuration.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Admin-login.php");
    exit();
}

// Handle PDF download for unregistered users
if (isset($_GET['download_unregistered_pdf'])) {
    // Get unregistered users
    $unregistered_query = "SELECT user_id, ic_number, user_role FROM user WHERE user_email IS NULL OR user_password IS NULL OR user_email = '' OR user_password = '' ORDER BY user_role, user_id";
    $unregistered_result = mysqli_query($conn, $unregistered_query);
    
    // Create formatted content
    $content = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Unregistered Users Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #001f3f; margin: 0; }
        .header p { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #001f3f; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .summary { margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; }
        .role-student { color: #28a745; font-weight: bold; }
        .role-supervisor { color: #007bff; font-weight: bold; }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class='header'>
        <h1>USIM eThesis System</h1>
        <h2>Unregistered Users Report</h2>
        <p>Generated on: " . date('d/m/Y H:i:s') . "</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>User ID</th>
                <th>IC Number</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>";
    
    $count = 1;
    $student_count = 0;
    $supervisor_count = 0;
    
    while ($user = mysqli_fetch_assoc($unregistered_result)) {
        $role_class = $user['user_role'] == 'student' ? 'role-student' : 'role-supervisor';
        $ic_display = $user['ic_number'] ? $user['ic_number'] : 'Not Set';
        $content .= "<tr>
            <td>{$count}</td>
            <td>{$user['user_id']}</td>
            <td>{$ic_display}</td>
            <td class='{$role_class}'>" . ucfirst($user['user_role']) . "</td>
        </tr>";
        
        if ($user['user_role'] == 'student') {
            $student_count++;
        } elseif ($user['user_role'] == 'supervisor') {
            $supervisor_count++;
        }
        $count++;
    }
    
    $total = $student_count + $supervisor_count;
    
    $content .= "</tbody>
    </table>
    
    <div class='summary'>
        <h3>Summary</h3>
        <p><strong>Students:</strong> {$student_count}</p>
        <p><strong>Supervisors:</strong> {$supervisor_count}</p>
        <p><strong>Total Unregistered Users:</strong> {$total}</p>
    </div>
    
    <div class='no-print' style='margin-top: 30px; text-align: center;'>
        <button onclick='window.print()' style='padding: 10px 20px; background-color: #001f3f; color: white; border: none; border-radius: 5px; cursor: pointer;'>Print Report</button>
    </div>
</body>
</html>";
    
    // Set headers for download
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="unregistered_users_report_' . date('Y-m-d') . '.html"');
    
    echo $content;
    exit();
}

// Handle user registration
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_user'])) {
    $user_id = $_POST['user_id'];
    $ic_number = $_POST['ic_number'];
    $user_role = $_POST['user_role'];

    // Validate IC number format (should be 12 digits)
    if (!preg_match('/^\d{12}$/', $ic_number)) {
        $error_message = "IC Number must be exactly 12 digits!";
    } else {
        // Check if user_id already exists
        $check_user_id = "SELECT * FROM user WHERE user_id='$user_id'";
        $result_user_id = mysqli_query($conn, $check_user_id);
        
        // Check if ic_number already exists (exclude NULL values)
        $check_ic = "SELECT * FROM user WHERE ic_number='$ic_number' AND ic_number IS NOT NULL";
        $result_ic = mysqli_query($conn, $check_ic);
        
        if (mysqli_num_rows($result_user_id) > 0) {
            $error_message = "User ID already exists!";
        } elseif (mysqli_num_rows($result_ic) > 0) {
            $error_message = "IC Number already exists!";
        } else {
            // Insert into user table with NULL email and password (to be filled during registration)
            $user_query = "INSERT INTO user (user_id, ic_number, user_email, user_password, user_role, is_logged_in) 
                           VALUES ('$user_id', '$ic_number', NULL, NULL, '$user_role', 0)";
            
            if (mysqli_query($conn, $user_query)) {
                $success_message = "User created successfully! User can now register using User ID: $user_id";
            } else {
                $error_message = "Error creating user account: " . mysqli_error($conn);
            }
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

// Fetch all users
$users_query = "SELECT * FROM user ORDER BY user_number DESC";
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
            right: 180px;
        }

        .download-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #28a745;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }

        .download-btn:hover {
            background-color: #218838;
            color: white;
            text-decoration: none;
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
        <div class="download-btn">
            <a href="?download_unregistered_pdf=1" class="download-btn">📄 Download Report</a>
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
            <h2 class="section-title">Create New User</h2>
            <p style="color: #666; margin-bottom: 20px;">
                Create a new user account. The user will complete their registration (email, password, and personal details) using the login page.
            </p>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>User ID:</label>
                        <input type="text" name="user_id" required placeholder="e.g., S2024001, SUP001">
                        <small style="color: #666; font-size: 12px;">Unique identifier for the user</small>
                    </div>
                    <div class="form-group">
                        <label>IC Number:</label>
                        <input type="text" name="ic_number" required placeholder="e.g., 950123145678" pattern="\d{12}" maxlength="12" minlength="12">
                        <small style="color: #666; font-size: 12px;">National identification number (exactly 12 digits)</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Role:</label>
                        <select name="user_role" required>
                            <option value="">Select Role</option>
                            <option value="student">Student</option>
                            <option value="supervisor">Supervisor</option>
                        </select>
                        <small style="color: #666; font-size: 12px;">User's role in the system</small>
                    </div>
                </div>

                <div style="background-color: #e8f4f8; padding: 15px; border-radius: 5px; margin: 15px 0;">
                    <h4 style="margin: 0 0 10px 0; color: #0066cc;">📋 What happens next:</h4>
                    <ul style="margin: 0; padding-left: 20px; color: #666;">
                        <li>User will receive their User ID: <strong>[Generated ID]</strong></li>
                        <li>User can register on the login page using this User ID</li>
                        <li>User will set their email, password, and complete their profile</li>
                        <li>User can then login normally to access their dashboard</li>
                    </ul>
                </div>

                <button type="submit" name="register_user" class="btn btn-success">Create User Account</button>
            </form>
        </div>

        <!-- Users List Section -->
        <div class="card">
            <h2 class="section-title">All Users</h2>
            <table>
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>IC Number</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registration Status</th>
                        <th>Login Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                            <td><?php echo htmlspecialchars($user['ic_number'] ?? 'N/A'); ?></td>
                            <td>
                                <?php 
                                if (empty($user['user_email'])) {
                                    echo '<span style="color: #999; font-style: italic;">Not registered</span>';
                                } else {
                                    echo htmlspecialchars($user['user_email']);
                                }
                                ?>
                            </td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; color: white; font-size: 12px; 
                                    background-color: <?php echo $user['user_role'] == 'student' ? '#28a745' : ($user['user_role'] == 'supervisor' ? '#007bff' : '#dc3545'); ?>">
                                    <?php echo ucfirst($user['user_role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (empty($user['user_email']) || empty($user['user_password'])): ?>
                                    <span style="color: #dc3545; font-weight: bold;">⏳ Pending Registration</span>
                                <?php else: ?>
                                    <span style="color: #28a745; font-weight: bold;">✅ Completed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_logged_in'] == 1): ?>
                                    <span style="color: #28a745;">🟢 Online</span>
                                <?php else: ?>
                                    <span style="color: #6c757d;">⚫ Offline</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?delete_user=<?php echo $user['user_id']; ?>" 
                                   onclick="return confirm('Are you sure you want to delete this user?')" 
                                   style="color: #dc3545; text-decoration: none;">
                                    🗑️ Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
