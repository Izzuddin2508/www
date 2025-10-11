<?php
session_start();
include 'Configuration.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: Login-page.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Initialize variables
$user_data = array();
$is_student = false;
$is_supervisor = false;
$submission_message = '';

// Handle thesis submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_thesis'])) {
    $title = $_POST['thesis_title'];
    $file = $_FILES['thesis_file'];
    
    // Validate file
    $allowed_types = ['pdf', 'doc', 'docx'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        $submission_message = '<div style="color: red;">Only PDF, DOC, and DOCX files are allowed!</div>';
    } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
        $submission_message = '<div style="color: red;">File size must be less than 10MB!</div>';
    } else {
        // Create uploads directory if it doesn't exist
        $upload_dir = 'uploads/thesis/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $filename = $user_id . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            // Get supervisor number for this student
            $supervisor_query = "SELECT supervisor_number FROM student WHERE user_id = '$user_id'";
            $supervisor_result = mysqli_query($conn, $supervisor_query);
            $supervisor_data = mysqli_fetch_assoc($supervisor_result);
            $supervisor_number = $supervisor_data['supervisor_number'] ?? null;
            
            // Insert submission record into thesis table
            $insert_query = "INSERT INTO thesis (thesis_title, thesis_path, `student _number`, supervisor_number, thesis_remark) 
                           VALUES ('$title', '$file_path', '$user_id', " . ($supervisor_number ? "'$supervisor_number'" : 'NULL') . ", '')";
            
            if (mysqli_query($conn, $insert_query)) {
                $submission_message = '<div style="color: green;">Thesis submitted successfully!</div>';
            } else {
                $submission_message = '<div style="color: red;">Error submitting thesis: ' . mysqli_error($conn) . '</div>';
            }
        } else {
            $submission_message = '<div style="color: red;">Error uploading file!</div>';
        }
    }
}

// Handle profile update
$profile_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    if ($user_role == 'student') {
        $student_name = mysqli_real_escape_string($conn, $_POST['student_name']);
        $student_faculty = mysqli_real_escape_string($conn, $_POST['student_faculty']);
        $student_program = mysqli_real_escape_string($conn, $_POST['student_program']);
        $user_email = mysqli_real_escape_string($conn, $_POST['user_email']);
        
        // Update user table
        $update_user = "UPDATE user SET user_email='$user_email' WHERE user_id='$user_id'";
        $user_result = mysqli_query($conn, $update_user);
        
        // Update student table
        $update_student = "UPDATE student SET 
                          student_name='$student_name', 
                          student_faculty='$student_faculty', 
                          student_program='$student_program' 
                          WHERE user_id='$user_id'";
        $student_result = mysqli_query($conn, $update_student);
        
        if ($user_result && $student_result) {
            $profile_message = '<div style="color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">Profile updated successfully!</div>';
        } else {
            $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Error updating profile: ' . mysqli_error($conn) . '</div>';
        }
        
    } elseif ($user_role == 'supervisor') {
        $supervisor_name = mysqli_real_escape_string($conn, $_POST['supervisor_name']);
        $supervisor_faculty = mysqli_real_escape_string($conn, $_POST['supervisor_faculty']);
        $supervisor_department = mysqli_real_escape_string($conn, $_POST['supervisor_department']);
        $user_email = mysqli_real_escape_string($conn, $_POST['user_email']);
        
        // Update user table
        $update_user = "UPDATE user SET user_email='$user_email' WHERE user_id='$user_id'";
        $user_result = mysqli_query($conn, $update_user);
        
        // Update supervisor table
        $update_supervisor = "UPDATE supervisor SET 
                             supervisor_name='$supervisor_name', 
                             supervisor_faculty='$supervisor_faculty', 
                             supervisor_department='$supervisor_department' 
                             WHERE user_id='$user_id'";
        $supervisor_result = mysqli_query($conn, $update_supervisor);
        
        if ($user_result && $supervisor_result) {
            $profile_message = '<div style="color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">Profile updated successfully!</div>';
        } else {
            $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Error updating profile: ' . mysqli_error($conn) . '</div>';
        }
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    $verify_query = "SELECT user_password FROM user WHERE user_id='$user_id'";
    $verify_result = mysqli_query($conn, $verify_query);
    $password_data = mysqli_fetch_assoc($verify_result);
    
    if ($password_data['user_password'] !== $current_password) {
        $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Current password is incorrect!</div>';
    } elseif ($new_password !== $confirm_password) {
        $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">New passwords do not match!</div>';
    } elseif (strlen($new_password) < 6) {
        $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Password must be at least 6 characters long!</div>';
    } else {
        $update_password = "UPDATE user SET user_password='$new_password' WHERE user_id='$user_id'";
        if (mysqli_query($conn, $update_password)) {
            $profile_message = '<div style="color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">Password changed successfully!</div>';
        } else {
            $profile_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Error changing password: ' . mysqli_error($conn) . '</div>';
        }
    }
}

// Initialize student management message
$student_message = '';

// Handle adding student under supervision (for supervisors only)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_student']) && !$is_student) {
    $student_user_id = trim($_POST['student_user_id']);
    
    // First, check if the student_user_id exists in the user table and is a student
    $check_student_query = "SELECT u.user_id, u.user_role, s.student_name, s.student_faculty, s.student_program, s.student_number
                           FROM user u 
                           LEFT JOIN student s ON u.user_id = s.user_id 
                           WHERE u.user_id = '$student_user_id' AND u.user_role = 'student'";
    $check_result = mysqli_query($conn, $check_student_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        $student_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Student with ID "' . htmlspecialchars($student_user_id) . '" not found or is not a student!</div>';
    } else {
        $student_data = mysqli_fetch_assoc($check_result);
        
        // Get current supervisor's supervisor_number
        $supervisor_query = "SELECT supervisor_number FROM supervisor WHERE user_id = '$user_id'";
        $supervisor_result = mysqli_query($conn, $supervisor_query);
        $supervisor_data = mysqli_fetch_assoc($supervisor_result);
        $supervisor_number = $supervisor_data['supervisor_number'];
        
        // Check if student is already assigned to this supervisor
        $check_assignment_query = "SELECT * FROM student WHERE user_id = '$student_user_id' AND supervisor_number = '$supervisor_number'";
        $assignment_result = mysqli_query($conn, $check_assignment_query);
        
        if (mysqli_num_rows($assignment_result) > 0) {
            $student_message = '<div style="color: orange; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; margin-bottom: 15px;">Student "' . htmlspecialchars($student_data['student_name']) . '" is already under your supervision!</div>';
        } else {
            // Update the student record to assign this supervisor
            $assign_query = "UPDATE student SET supervisor_number = '$supervisor_number' WHERE user_id = '$student_user_id'";
            
            if (mysqli_query($conn, $assign_query)) {
                $student_message = '<div style="color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">Student "' . htmlspecialchars($student_data['student_name']) . '" has been successfully assigned under your supervision!</div>';
            } else {
                $student_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Error assigning student: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

// Fetch user data based on role
if ($user_role == 'student') {
    $is_student = true;
    $query = "
        SELECT 
            s.student_name, 
            s.student_faculty, 
            s.student_program, 
            u.user_email,
            sup.supervisor_name
        FROM student s
        INNER JOIN user u ON s.user_id = u.user_id
        LEFT JOIN supervisor sup ON s.supervisor_number = sup.supervisor_number
        WHERE s.user_id = '$user_id'
    ";
} elseif ($user_role == 'supervisor') {
    $is_supervisor = true;
    $query = "
        SELECT 
            s.supervisor_name, 
            s.supervisor_faculty, 
            s.supervisor_department, 
            u.user_email
        FROM supervisor s
        INNER JOIN user u ON s.user_id = u.user_id
        WHERE s.user_id = '$user_id'
    ";
} else {
    echo "<h3>Invalid user role: $user_role</h3>";
    exit();
}

$result = mysqli_query($conn, $query);
if (mysqli_num_rows($result) > 0) {
    $user_data = mysqli_fetch_assoc($result);
} else {
    echo "<h3>No data found for user ID: $user_id</h3>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo ucfirst($user_role); ?> Dashboard - USIM eThesis</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            height: 100vh;
            overflow: hidden;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            height: 100vh;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .logo-section {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo-section img {
            width: 80px;
            height: auto;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .logo-section h3 {
            font-size: 16px;
            font-weight: 300;
            opacity: 0.9;
        }

        .user-info {
            padding: 20px;
            background: rgba(255,255,255,0.1);
            margin: 0 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .user-info p {
            margin-bottom: 8px;
            font-size: 13px;
            opacity: 0.9;
        }

        .user-info strong {
            color: #fff;
        }

        /* Navigation Tabs */
        .nav-tabs {
            flex: 1;
            padding: 0 15px;
        }

        .nav-tab {
            display: block;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 15px 20px;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-size: 14px;
        }

        .nav-tab:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .nav-tab.active {
            background: rgba(255,255,255,0.2);
            color: white;
            font-weight: 500;
        }

        .nav-tab i {
            margin-right: 10px;
            width: 16px;
        }

        .logout-section {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .logout-btn:hover {
            background: #c82333;
        }

        /* Main Content */
        .main-content {
            margin-left: 250px;
            height: 100vh;
            overflow-y: auto;
            background: white;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: #2a5298;
            font-size: 24px;
            font-weight: 300;
        }

        .header p {
            color: #6c757d;
            margin-top: 5px;
        }

        .content-area {
            padding: 30px;
        }

        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .card-header {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .card-header h3 {
            color: #2a5298;
            font-size: 18px;
            font-weight: 500;
            margin: 0;
        }

        .card-body {
            padding: 20px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #2a5298;
            box-shadow: 0 0 0 2px rgba(42, 82, 152, 0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #2a5298;
            color: white;
        }

        .btn-primary:hover {
            background: #1e3c72;
        }

        /* Dummy Content Styles */
        .dummy-content {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .dummy-content h3 {
            margin-bottom: 15px;
            color: #495057;
        }

        .dummy-content p {
            margin-bottom: 20px;
        }

        .coming-soon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .feature-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e9ecef;
        }

        .feature-item h4 {
            color: #2a5298;
            margin-bottom: 10px;
        }

        /* Table Styles */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 500;
            color: #495057;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
    </style>

    <script>
        // Force URL hash for reload safety
        if (!window.location.hash) {
            window.location = window.location + '#';
            window.location.reload();
        }

        // Tab functionality
        function showTab(tabName) {
            // Hide all content sections
            const sections = document.querySelectorAll('.content-section');
            sections.forEach(section => section.classList.remove('active'));
            
            // Remove active class from all tabs
            const tabs = document.querySelectorAll('.nav-tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Show selected content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }

        // Greeting message
        window.onload = function() {
            const hours = new Date().getHours();
            let greeting = "";

            if (hours < 12) greeting = "Good Morning";
            else if (hours < 18) greeting = "Good Afternoon";
            else greeting = "Good Evening";

            const userName = "<?php echo $is_student ? addslashes($user_data['student_name']) : addslashes($user_data['supervisor_name']); ?>";
            document.getElementById("greeting").innerText = greeting + ", " + userName + "!";
            
            // Show first tab by default
            <?php if ($is_student): ?>
            showTab('submit-section');
            document.querySelector('[onclick*="submit-section"]').classList.add('active');
            <?php else: ?>
            showTab('review-section');
            document.querySelector('[onclick*="review-section"]').classList.add('active');
            <?php endif; ?>
        };
    </script>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo-section">
            <img src="img/Logo-usim.png" alt="USIM Logo">
            <h3>eThesis System</h3>
        </div>

        <div class="user-info">
            <p><strong>ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
            <p><strong>Name:</strong> 
                <?php 
                if ($is_student) {
                    echo htmlspecialchars($user_data['student_name']);
                } else {
                    echo htmlspecialchars($user_data['supervisor_name']);
                }
                ?>
            </p>
            
            <?php if ($is_student): ?>
                <p><strong>Program:</strong> <?php echo htmlspecialchars($user_data['student_program']); ?></p>
                <p><strong>Faculty:</strong> <?php echo htmlspecialchars($user_data['student_faculty']); ?></p>
                <p><strong>Supervisor:</strong> 
                    <?php echo !empty($user_data['supervisor_name']) ? htmlspecialchars($user_data['supervisor_name']) : 'Not Assigned'; ?>
                </p>
            <?php else: ?>
                <p><strong>Faculty:</strong> <?php echo htmlspecialchars($user_data['supervisor_faculty']); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($user_data['supervisor_department']); ?></p>
            <?php endif; ?>
        </div>

        <div class="nav-tabs">
            <?php if ($is_student): ?>
                <!-- Student Navigation -->
                <button class="nav-tab" onclick="showTab('submit-section')">
                    <i>📄</i> Submit
                </button>
                <button class="nav-tab" onclick="showTab('track-section')">
                    <i>📊</i> Track
                </button>
                <button class="nav-tab" onclick="showTab('database-section')">
                    <i>📚</i> Database
                </button>
                <button class="nav-tab" onclick="showTab('profile-section')">
                    <i>👤</i> Edit Profile
                </button>
            <?php else: ?>
                <!-- Supervisor Navigation -->
                <button class="nav-tab" onclick="showTab('review-section')">
                    <i>📝</i> Review
                </button>
                <button class="nav-tab" onclick="showTab('students-section')">
                    <i>👥</i> Students
                </button>
                <button class="nav-tab" onclick="showTab('reports-section')">
                    <i>📈</i> Reports
                </button>
                <button class="nav-tab" onclick="showTab('profile-section')">
                    <i>👤</i> Edit Profile
                </button>
            <?php endif; ?>
        </div>

        <div class="logout-section">
            <form method="POST" action="logout.php">
                <button type="submit" name="logout" class="logout-btn">
                    🚪 Logout
                </button>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 id="greeting"></h1>
            <p>Welcome to your USIM eThesis <?php echo ucfirst($user_role); ?> Dashboard.</p>
        </div>

        <div class="content-area">
            <?php if ($is_student): ?>
                
                <!-- Submit Section -->
                <div id="submit-section" class="content-section">
                    <div class="card">
                        <div class="card-header">
                            <h3>📄 Thesis Submission</h3>
                        </div>
                        <div class="card-body">
                            <?php echo $submission_message; ?>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label for="thesis_title">Thesis Title:</label>
                                    <input type="text" id="thesis_title" name="thesis_title" class="form-control" 
                                           placeholder="Enter your thesis title" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="thesis_file">Thesis File:</label>
                                    <input type="file" id="thesis_file" name="thesis_file" class="form-control" 
                                           accept=".pdf,.doc,.docx" required>
                                    <small style="color: #666;">Accepted formats: PDF, DOC, DOCX (Max size: 10MB)</small>
                                </div>
                                
                                <button type="submit" name="submit_thesis" class="btn btn-primary">
                                    📤 Submit Thesis
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Submission History -->
                    <?php
                    $submissions_query = "SELECT * FROM thesis WHERE `student _number` = '$user_id' ORDER BY thesis_id DESC";
                    $submissions_result = mysqli_query($conn, $submissions_query);
                    if (mysqli_num_rows($submissions_result) > 0):
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>📋 Submission History</h3>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Submitted</th>
                                        <th>File</th>
                                        <th>Status</th>
                                        <th>Remark</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($submission = mysqli_fetch_assoc($submissions_result)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($submission['thesis_title']); ?></td>
                                        <td>ID: <?php echo $submission['thesis_id']; ?></td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($submission['thesis_path']); ?>" 
                                               target="_blank" class="btn" style="padding: 4px 8px; font-size: 12px;">
                                                📄 Download
                                            </a>
                                        </td>
                                        <td>
                                            <span class="status-badge status-pending">Pending Review</span>
                                        </td>
                                        <td>
                                            <?php echo !empty($submission['thesis_remark']) ? htmlspecialchars($submission['thesis_remark']) : 'No remarks yet'; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Track Section -->
                <div id="track-section" class="content-section">
                    <div class="card">
                        <div class="card-header">
                            <h3>📊 Track Progress</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Progress Tracking</h3>
                                <p>Monitor your thesis submission progress and feedback.</p>
                                
                                <div class="coming-soon">
                                    <h4>🚧 Coming Soon</h4>
                                    <p>This feature is under development. You'll be able to track your submission status, view feedback, and monitor progress milestones.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Submission Status</h4>
                                        <p>Real-time status updates</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Progress Timeline</h4>
                                        <p>Visual progress tracking</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Feedback History</h4>
                                        <p>Complete feedback records</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Database Section -->
                <div id="database-section" class="content-section">
                    <div class="card">
                        <div class="card-header">
                            <h3>📚 Thesis Database</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Thesis Repository</h3>
                                <p>Browse and search through the university's thesis database.</p>
                                
                                <div class="coming-soon">
                                    <h4>🔍 Database Access</h4>
                                    <p>Search and browse approved theses from other students. Filter by faculty, program, year, and keywords.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Search Function</h4>
                                        <p>Advanced search capabilities</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Filter Options</h4>
                                        <p>Filter by various criteria</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Download Access</h4>
                                        <p>Download approved theses</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Section -->
                <div id="profile-section" class="content-section">
                    <?php echo $profile_message; ?>
                    
                    <!-- Profile Information Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>👤 Personal Information</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="student_name">Full Name:</label>
                                    <input type="text" id="student_name" name="student_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['student_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="user_email">Email Address:</label>
                                    <input type="email" id="user_email" name="user_email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['user_email'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="student_faculty">Faculty:</label>
                                    <input type="text" id="student_faculty" name="student_faculty" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['student_faculty'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="student_program">Program:</label>
                                    <input type="text" id="student_program" name="student_program" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['student_program'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>User ID:</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_id); ?>" readonly style="background-color: #f8f9fa;">
                                    <small style="color: #666;">User ID cannot be changed</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Supervisor:</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo !empty($user_data['supervisor_name']) ? htmlspecialchars($user_data['supervisor_name']) : 'Not Assigned'; ?>" 
                                           readonly style="background-color: #f8f9fa;">
                                    <small style="color: #666;">Supervisor assignment is managed by admin</small>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    💾 Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Security Settings Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>🔒 Security Settings</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="current_password">Current Password:</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password:</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" 
                                           minlength="6" required>
                                    <small style="color: #666;">Password must be at least 6 characters long</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password:</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           minlength="6" required>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    🔑 Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>📋 Account Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="feature-grid">
                                <div class="feature-item">
                                    <h4>Account Status</h4>
                                    <p style="color: #28a745; font-weight: bold;">✅ Active</p>
                                </div>
                                <div class="feature-item">
                                    <h4>User Role</h4>
                                    <p style="color: #007bff; font-weight: bold;">👨‍🎓 Student</p>
                                </div>
                                <div class="feature-item">
                                    <h4>Registration Date</h4>
                                    <p>Account created by admin</p>
                                </div>
                                <div class="feature-item">
                                    <h4>Profile Completion</h4>
                                    <p style="color: #28a745; font-weight: bold;">100% Complete</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                
                <!-- Supervisor Sections -->
                <!-- Review Section -->
                <div id="review-section" class="content-section">
                    <div class="card">
                        <div class="card-header">
                            <h3>📝 Review Submissions</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Thesis Review</h3>
                                <p>Review and provide feedback on student thesis submissions.</p>
                                
                                <div class="coming-soon">
                                    <h4>📋 Review Dashboard</h4>
                                    <p>Review pending submissions, provide feedback, and approve or request revisions.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Pending Reviews</h4>
                                        <p>Submissions awaiting review</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Feedback System</h4>
                                        <p>Structured feedback forms</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Approval Process</h4>
                                        <p>Approve or request changes</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Section -->
                <div id="students-section" class="content-section">
                    <?php echo $student_message; ?>
                    
                    <!-- Add Student Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3>➕ Add Student Under Supervision</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="student_user_id">Student User ID:</label>
                                    <input type="text" id="student_user_id" name="student_user_id" class="form-control" 
                                           placeholder="Enter student's User ID (e.g., STU001)" required>
                                    <small style="color: #666;">Enter the User ID of the student you want to supervise</small>
                                </div>
                                
                                <button type="submit" name="add_student" class="btn btn-primary">
                                    👨‍🎓 Add Student
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Current Students List -->
                    <div class="card">
                        <div class="card-header">
                            <h3>👥 Students Under My Supervision</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get current supervisor's supervisor_number first
                            $supervisor_query = "SELECT supervisor_number FROM supervisor WHERE user_id = '$user_id'";
                            $supervisor_result = mysqli_query($conn, $supervisor_query);
                            
                            if (mysqli_num_rows($supervisor_result) > 0) {
                                $supervisor_data = mysqli_fetch_assoc($supervisor_result);
                                $supervisor_number = $supervisor_data['supervisor_number'];
                                
                                // Fetch students under this supervisor's supervision
                                $students_query = "SELECT s.user_id, s.student_name, s.student_faculty, s.student_program, 
                                                         u.user_email, s.student_number
                                                  FROM student s 
                                                  JOIN user u ON s.user_id = u.user_id 
                                                  WHERE s.supervisor_number = '$supervisor_number' 
                                                  ORDER BY s.student_name";
                                $students_result = mysqli_query($conn, $students_query);
                            } else {
                                $students_result = false;
                            }
                            
                            if ($students_result && mysqli_num_rows($students_result) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>User ID</th>
                                                <th>Student Name</th>
                                                <th>Faculty</th>
                                                <th>Program</th>
                                                <th>Email</th>
                                                <th>Submissions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($student = mysqli_fetch_assoc($students_result)): 
                                                // Count thesis submissions for this student
                                                $submission_count_query = "SELECT COUNT(*) as count FROM thesis WHERE `student _number` = '{$student['user_id']}'";
                                                $submission_count_result = mysqli_query($conn, $submission_count_query);
                                                $submission_count = mysqli_fetch_assoc($submission_count_result)['count'];
                                            ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($student['user_id']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['student_faculty']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['student_program']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['user_email']); ?></td>
                                                    <td>
                                                        <span class="badge" style="background: <?php echo $submission_count > 0 ? '#28a745' : '#6c757d'; ?>; color: white; padding: 4px 8px; border-radius: 12px; font-size: 12px;">
                                                            <?php echo $submission_count; ?> submission<?php echo $submission_count != 1 ? 's' : ''; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                                    <p style="margin: 0; color: #6c757d;">
                                        📊 <strong>Summary:</strong> You are currently supervising <?php echo mysqli_num_rows($students_result); ?> student<?php echo mysqli_num_rows($students_result) != 1 ? 's' : ''; ?>.
                                    </p>
                                </div>
                            <?php else: ?>
                                <div style="text-align: center; padding: 40px; color: #6c757d;">
                                    <h4>📝 No Students Assigned</h4>
                                    <p>You don't have any students under your supervision yet.</p>
                                    <p>Use the form above to add students by entering their User ID.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Student Progress Overview -->
                    <?php if ($students_result && mysqli_num_rows($students_result) > 0): 
                        // Reset the result pointer to reuse the data
                        mysqli_data_seek($students_result, 0);
                    ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>📈 Student Progress Overview</h3>
                        </div>
                        <div class="card-body">
                            <div class="feature-grid">
                                <?php 
                                $total_students = 0;
                                $students_with_submissions = 0;
                                $total_submissions = 0;
                                
                                while ($student = mysqli_fetch_assoc($students_result)): 
                                    $total_students++;
                                    $submission_count_query = "SELECT COUNT(*) as count FROM thesis WHERE `student _number` = '{$student['user_id']}'";
                                    $submission_count_result = mysqli_query($conn, $submission_count_query);
                                    $submission_count = mysqli_fetch_assoc($submission_count_result)['count'];
                                    $total_submissions += $submission_count;
                                    if ($submission_count > 0) $students_with_submissions++;
                                endwhile; 
                                ?>
                                
                                <div class="feature-item">
                                    <h4>Total Students</h4>
                                    <p style="color: #007bff; font-weight: bold; font-size: 24px;"><?php echo $total_students; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Active Students</h4>
                                    <p style="color: #28a745; font-weight: bold; font-size: 24px;"><?php echo $students_with_submissions; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Total Submissions</h4>
                                    <p style="color: #ffc107; font-weight: bold; font-size: 24px;"><?php echo $total_submissions; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Progress Rate</h4>
                                    <p style="color: #17a2b8; font-weight: bold; font-size: 24px;">
                                        <?php echo $total_students > 0 ? round(($students_with_submissions / $total_students) * 100) : 0; ?>%
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Reports Section -->
                <div id="reports-section" class="content-section">
                    <div class="card">
                        <div class="card-header">
                            <h3>📈 Reports</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Generate Reports</h3>
                                <p>Create and download various reports about student progress.</p>
                                
                                <div class="coming-soon">
                                    <h4>📊 Reporting System</h4>
                                    <p>Generate comprehensive reports on student submissions, progress, and statistics.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Progress Reports</h4>
                                        <p>Student progress analytics</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Statistics</h4>
                                        <p>Submission statistics</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Export Options</h4>
                                        <p>PDF and Excel exports</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Section (Supervisor) -->
                <div id="profile-section" class="content-section">
                    <?php echo $profile_message; ?>
                    
                    <!-- Profile Information Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>👤 Professional Information</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="supervisor_name">Full Name:</label>
                                    <input type="text" id="supervisor_name" name="supervisor_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['supervisor_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="user_email">Email Address:</label>
                                    <input type="email" id="user_email" name="user_email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['user_email'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="supervisor_faculty">Faculty:</label>
                                    <input type="text" id="supervisor_faculty" name="supervisor_faculty" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['supervisor_faculty'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="supervisor_department">Department:</label>
                                    <input type="text" id="supervisor_department" name="supervisor_department" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_data['supervisor_department'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>User ID:</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_id); ?>" readonly style="background-color: #f8f9fa;">
                                    <small style="color: #666;">User ID cannot be changed</small>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    💾 Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Security Settings Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>🔒 Security Settings</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="current_password">Current Password:</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">New Password:</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" 
                                           minlength="6" required>
                                    <small style="color: #666;">Password must be at least 6 characters long</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password:</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           minlength="6" required>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    🔑 Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information Card -->
                    <div class="card">
                        <div class="card-header">
                            <h3>📋 Account Information</h3>
                        </div>
                        <div class="card-body">
                            <div class="feature-grid">
                                <div class="feature-item">
                                    <h4>Account Status</h4>
                                    <p style="color: #28a745; font-weight: bold;">✅ Active</p>
                                </div>
                                <div class="feature-item">
                                    <h4>User Role</h4>
                                    <p style="color: #007bff; font-weight: bold;">👨‍🏫 Supervisor</p>
                                </div>
                                <div class="feature-item">
                                    <h4>Registration Date</h4>
                                    <p>Account created by admin</p>
                                </div>
                                <div class="feature-item">
                                    <h4>Profile Completion</h4>
                                    <p style="color: #28a745; font-weight: bold;">100% Complete</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>

        <footer style="text-align: center; padding: 20px; color: #6c757d; border-top: 1px solid #e9ecef; margin-top: 40px;">
            <p>© 2025 Universiti Sains Islam Malaysia - eThesis System</p>
        </footer>
    </div>

</body>
</html>
