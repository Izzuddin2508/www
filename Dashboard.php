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
            // Get student_number for the current user
            $student_number_query = "SELECT student_number FROM student WHERE user_id = '$user_id'";
            $student_number_result = mysqli_query($conn, $student_number_query);
            $student_data = mysqli_fetch_assoc($student_number_result);
            $student_number = $student_data['student_number'];
            
            // Check if this is a resubmission
            $is_resubmission = isset($_POST['is_resubmission']) && $_POST['is_resubmission'] == '1';
            $original_thesis_id = isset($_POST['original_thesis_id']) ? $_POST['original_thesis_id'] : null;
            
            if ($is_resubmission && $original_thesis_id) {
                // For resubmissions, add version tracking information
                $version_query = "SELECT COUNT(*) as version_count FROM thesis 
                                WHERE student_number = '$student_number' 
                                AND thesis_title = '" . mysqli_real_escape_string($conn, $title) . "'";
                $version_result = mysqli_query($conn, $version_query);
                $version_data = mysqli_fetch_assoc($version_result);
                $version_number = $version_data['version_count'] + 1;
                
                // Insert new version with version tracking
                $insert_query = "INSERT INTO thesis (thesis_title, thesis_path, student_number, supervisor_number, thesis_remark) 
                               VALUES ('" . mysqli_real_escape_string($conn, $title) . " (v$version_number)', 
                                       '$file_path', '$student_number', " . 
                                       ($supervisor_number ? "'$supervisor_number'" : 'NULL') . ", 
                                       'Resubmission of thesis ID: $original_thesis_id')";
                
                $success_message = "Revised thesis submitted successfully! (Version $version_number)";
            } else {
                // Regular new submission
                $insert_query = "INSERT INTO thesis (thesis_title, thesis_path, student_number, supervisor_number, thesis_remark) 
                               VALUES ('" . mysqli_real_escape_string($conn, $title) . "', '$file_path', '$student_number', " . 
                               ($supervisor_number ? "'$supervisor_number'" : 'NULL') . ", '')";
                
                $success_message = "Thesis submitted successfully!";
            }
            
            if (mysqli_query($conn, $insert_query)) {
                $submission_message = '<div style="color: green;">' . $success_message . '</div>';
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

// Initialize review message
$review_message = '';

// Handle thesis review submission (for supervisors only)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_review']) && !$is_student) {
    $thesis_id = $_POST['thesis_id'];
    $review_status = $_POST['review_status'];
    $reviewer_remarks = trim($_POST['reviewer_remarks']);
    
    // Validate review status
    $valid_statuses = ['approved', 'failed', 'revision_required'];
    if (!in_array($review_status, $valid_statuses)) {
        $review_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Invalid review status!</div>';
    } else {
        // Update thesis with review
        $review_query = "UPDATE thesis SET 
                        review_status = '$review_status', 
                        reviewer_remarks = '$reviewer_remarks', 
                        review_date = NOW() 
                        WHERE thesis_id = '$thesis_id'";
        
        if (mysqli_query($conn, $review_query)) {
            $status_text = '';
            switch($review_status) {
                case 'approved': $status_text = 'Approved'; break;
                case 'failed': $status_text = 'Failed'; break;
                case 'revision_required': $status_text = 'Revision Required'; break;
            }
            $review_message = '<div style="color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin-bottom: 15px;">Thesis review submitted successfully! Status: ' . $status_text . '</div>';
        } else {
            $review_message = '<div style="color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin-bottom: 15px;">Error submitting review: ' . mysqli_error($conn) . '</div>';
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

        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }

        .status-revision {
            background: #d1ecf1;
            color: #0c5460;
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
                    <?php
                    // Check if student has any thesis requiring revision or failed
                    $check_latest_query = "SELECT thesis_id, thesis_title, review_status, reviewer_remarks 
                                         FROM thesis 
                                         WHERE student_number = (SELECT student_number FROM student WHERE user_id = '$user_id') 
                                         ORDER BY thesis_id DESC LIMIT 1";
                    $check_latest_result = mysqli_query($conn, $check_latest_query);
                    $latest_submission = mysqli_fetch_assoc($check_latest_result);
                    
                    $can_submit_new = true;
                    $needs_resubmission = false;
                    
                    if ($latest_submission) {
                        if (in_array($latest_submission['review_status'], ['revision_required', 'failed'])) {
                            $needs_resubmission = true;
                        } elseif ($latest_submission['review_status'] == 'pending') {
                            $can_submit_new = false; // Don't allow new submission if there's a pending one
                        }
                    }
                    ?>
                    
                    <?php if ($needs_resubmission): ?>
                    <!-- Resubmission Notice -->
                    <div class="card" style="border-left: 4px solid #17a2b8;">
                        <div class="card-header" style="background-color: #d1ecf1; color: #0c5460;">
                            <h3>📝 Resubmission Required</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Your latest thesis submission requires attention:</strong></p>
                            <p><strong>Title:</strong> <?php echo htmlspecialchars($latest_submission['thesis_title']); ?></p>
                            <p><strong>Status:</strong> 
                                <?php if($latest_submission['review_status'] == 'revision_required'): ?>
                                    <span class="status-badge status-revision">📝 Revision Required</span>
                                <?php else: ?>
                                    <span class="status-badge status-failed">❌ Failed</span>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($latest_submission['reviewer_remarks'])): ?>
                            <p><strong>Reviewer Comments:</strong></p>
                            <div style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;">
                                <?php echo nl2br(htmlspecialchars($latest_submission['reviewer_remarks'])); ?>
                            </div>
                            <?php endif; ?>
                            <p style="color: #0c5460; font-weight: 500;">Please submit a revised version of your thesis below. Your previous submission will be kept for reference.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($can_submit_new || $needs_resubmission): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3><?php echo $needs_resubmission ? '� Submit Revised Thesis' : '�📄 Thesis Submission'; ?></h3>
                        </div>
                        <div class="card-body">
                            <?php echo $submission_message; ?>
                            
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label for="thesis_title">Thesis Title:</label>
                                    <input type="text" id="thesis_title" name="thesis_title" class="form-control" 
                                           placeholder="Enter your thesis title" 
                                           value="<?php echo $needs_resubmission ? htmlspecialchars($latest_submission['thesis_title']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="thesis_file">Thesis File:</label>
                                    <input type="file" id="thesis_file" name="thesis_file" class="form-control" 
                                           accept=".pdf,.doc,.docx" required>
                                    <small style="color: #666;">Accepted formats: PDF, DOC, DOCX (Max size: 10MB)</small>
                                </div>
                                
                                <?php if ($needs_resubmission): ?>
                                <input type="hidden" name="is_resubmission" value="1">
                                <input type="hidden" name="original_thesis_id" value="<?php echo $latest_submission['thesis_id']; ?>">
                                <?php endif; ?>
                                
                                <button type="submit" name="submit_thesis" class="btn btn-primary">
                                    <?php echo $needs_resubmission ? '📝 Submit Revised Thesis' : '📤 Submit Thesis'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php elseif (!$can_submit_new): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>📄 Thesis Submission</h3>
                        </div>
                        <div class="card-body">
                            <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; text-align: center;">
                                <h4>⏳ Submission Under Review</h4>
                                <p>You have a thesis submission currently under review. Please wait for the review to complete before submitting a new thesis.</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Submission History -->
                    <?php
                    $submissions_query = "SELECT * FROM thesis WHERE student_number = (SELECT student_number FROM student WHERE user_id = '$user_id') ORDER BY thesis_id DESC";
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
                                        <th>Review Date</th>
                                        <th>Comments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($submission = mysqli_fetch_assoc($submissions_result)): ?>
                                    <tr>
                                        <td style="min-width: 200px;">
                                            <strong><?php echo htmlspecialchars($submission['thesis_title']); ?></strong>
                                            <br><small style="color: #666;">ID: <?php echo $submission['thesis_id']; ?></small>
                                        </td>
                                        <td style="min-width: 120px;">
                                            <?php echo date('M j, Y', strtotime($submission['submission_date'])); ?>
                                            <br><small style="color: #666;"><?php echo date('g:i A', strtotime($submission['submission_date'])); ?></small>
                                        </td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($submission['thesis_path']); ?>" 
                                               target="_blank" class="btn" style="padding: 4px 8px; font-size: 12px;">
                                                📄 Download
                                            </a>
                                        </td>
                                        <td>
                                            <?php
                                            switch($submission['review_status']) {
                                                case 'pending':
                                                    echo '<span class="status-badge status-pending">⏳ Pending Review</span>';
                                                    break;
                                                case 'approved':
                                                    echo '<span class="status-badge status-approved">✅ Approved</span>';
                                                    break;
                                                case 'failed':
                                                    echo '<span class="status-badge status-failed">❌ Failed</span>';
                                                    break;
                                                case 'revision_required':
                                                    echo '<span class="status-badge status-revision">📝 Revision Required</span>';
                                                    break;
                                                default:
                                                    echo '<span class="status-badge status-pending">⏳ Pending Review</span>';
                                            }
                                            ?>
                                        </td>
                                        <td style="min-width: 120px;">
                                            <?php 
                                            if ($submission['review_date']) {
                                                echo date('M j, Y', strtotime($submission['review_date']));
                                                echo '<br><small style="color: #666;">' . date('g:i A', strtotime($submission['review_date'])) . '</small>';
                                            } else {
                                                echo '<span style="color: #999;">Not reviewed</span>';
                                            }
                                            ?>
                                        </td>
                                        <td style="max-width: 300px;">
                                            <?php if (!empty($submission['reviewer_remarks'])): ?>
                                                <div style="background: #f8f9fa; padding: 8px; border-radius: 4px; font-size: 13px;">
                                                    <?php echo nl2br(htmlspecialchars($submission['reviewer_remarks'])); ?>
                                                </div>
                                            <?php elseif (!empty($submission['thesis_remark'])): ?>
                                                <small style="color: #666;"><?php echo htmlspecialchars($submission['thesis_remark']); ?></small>
                                            <?php else: ?>
                                                <span style="color: #999;">No comments yet</span>
                                            <?php endif; ?>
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
                    <?php echo $review_message; ?>
                    
                    <!-- Pending Reviews -->
                    <div class="card">
                        <div class="card-header">
                            <h3>📝 Pending Thesis Reviews</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get current supervisor's supervisor_number first
                            $supervisor_query = "SELECT supervisor_number FROM supervisor WHERE user_id = '$user_id'";
                            $supervisor_result = mysqli_query($conn, $supervisor_query);
                            
                            if (mysqli_num_rows($supervisor_result) > 0) {
                                $supervisor_data = mysqli_fetch_assoc($supervisor_result);
                                $supervisor_number = $supervisor_data['supervisor_number'];
                                
                                // Fetch pending thesis submissions for review
                                // Updated to use correct column name (student_number without space)
                                $pending_query = "SELECT t.thesis_id, t.thesis_title, t.thesis_path, 
                                                        COALESCE(t.submission_date, 'Not Available') as submission_date,
                                                        COALESCE(t.review_status, 'pending') as review_status,
                                                        s.student_name, s.student_faculty, s.student_program,
                                                        s.user_id as student_user_id, u.user_email
                                                 FROM thesis t
                                                 JOIN student s ON t.student_number = s.student_number
                                                 JOIN user u ON s.user_id = u.user_id
                                                 WHERE t.supervisor_number = '$supervisor_number'
                                                   AND (t.review_status IS NULL OR t.review_status = 'pending')
                                                 ORDER BY t.thesis_id DESC";
                                $pending_result = mysqli_query($conn, $pending_query);
                            } else {
                                $pending_result = false;
                            }
                            
                            if ($pending_result && mysqli_num_rows($pending_result) > 0): ?>
                                <?php while ($thesis = mysqli_fetch_assoc($pending_result)): ?>
                                    <div class="thesis-review-item" style="border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin-bottom: 20px; background: #f8f9fa;">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h4 style="color: #007bff; margin-bottom: 10px;">
                                                    📄 <?php echo htmlspecialchars($thesis['thesis_title']); ?>
                                                </h4>
                                                
                                                <div class="student-info" style="background: white; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                                                    <h5 style="color: #495057; margin-bottom: 10px;">👨‍🎓 Student Information</h5>
                                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($thesis['student_name']); ?></p>
                                                    <p><strong>User ID:</strong> <?php echo htmlspecialchars($thesis['student_user_id']); ?></p>
                                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($thesis['user_email']); ?></p>
                                                    <p><strong>Faculty:</strong> <?php echo htmlspecialchars($thesis['student_faculty']); ?></p>
                                                    <p><strong>Program:</strong> <?php echo htmlspecialchars($thesis['student_program']); ?></p>
                                                </div>
                                                
                                                <div class="submission-info">
                                                    <p><strong>📅 Submitted:</strong> <?php echo htmlspecialchars($thesis['submission_date']); ?></p>
                                                    <p><strong>📁 File:</strong> 
                                                        <a href="<?php echo htmlspecialchars($thesis['thesis_path']); ?>" 
                                                           target="_blank" style="color: #007bff; text-decoration: none;">
                                                            📖 View Thesis Document
                                                        </a>
                                                    </p>
                                                    <p><strong>� Status:</strong> 
                                                        <span class="badge status-pending">Pending Review</span>
                                                    </p>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="review-form" style="background: white; padding: 15px; border-radius: 5px;">
                                                    <h5 style="color: #495057; margin-bottom: 15px;">✍️ Submit Review</h5>
                                                    
                                                    <form method="POST" action="">
                                                        <input type="hidden" name="thesis_id" value="<?php echo $thesis['thesis_id']; ?>">
                                                        
                                                        <div class="form-group" style="margin-bottom: 15px;">
                                                            <label for="review_status_<?php echo $thesis['thesis_id']; ?>">Decision:</label>
                                                            <select name="review_status" id="review_status_<?php echo $thesis['thesis_id']; ?>" 
                                                                    class="form-control" required>
                                                                <option value="">-- Select Decision --</option>
                                                                <option value="approved">✅ Approved</option>
                                                                <option value="revision_required">📝 Revision Required</option>
                                                                <option value="failed">❌ Failed</option>
                                                            </select>
                                                        </div>
                                                        
                                                        <div class="form-group" style="margin-bottom: 15px;">
                                                            <label for="reviewer_remarks_<?php echo $thesis['thesis_id']; ?>">Comments & Feedback:</label>
                                                            <textarea name="reviewer_remarks" 
                                                                    id="reviewer_remarks_<?php echo $thesis['thesis_id']; ?>" 
                                                                    class="form-control" rows="4" 
                                                                    placeholder="Provide detailed feedback to the student..."
                                                                    required></textarea>
                                                        </div>
                                                        
                                                        <button type="submit" name="submit_review" class="btn btn-primary" style="width: 100%;">
                                                            📋 Submit Review
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div style="text-align: center; padding: 40px; color: #6c757d;">
                                    <h4>📭 No Pending Reviews</h4>
                                    <p>There are no thesis submissions waiting for your review at the moment.</p>
                                    <p>New submissions from your students will appear here.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Completed Reviews -->
                    <div class="card">
                        <div class="card-header">
                            <h3>✅ Completed Reviews</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            if ($supervisor_result && mysqli_num_rows($supervisor_result) > 0) {
                                // Fetch completed reviews
                                $completed_query = "SELECT t.thesis_id, t.thesis_title, t.thesis_path, 
                                                          t.submission_date, t.review_status, t.review_date, t.reviewer_remarks,
                                                          s.student_name, s.user_id as student_user_id
                                                   FROM thesis t
                                                   JOIN student s ON t.student_number = s.student_number
                                                   WHERE t.supervisor_number = '$supervisor_number'
                                                     AND t.review_status IN ('approved', 'failed', 'revision_required')
                                                   ORDER BY t.review_date DESC
                                                   LIMIT 10";
                                $completed_result = mysqli_query($conn, $completed_query);
                                
                                if ($completed_result && mysqli_num_rows($completed_result) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Thesis Title</th>
                                                    <th>Review Date</th>
                                                    <th>Decision</th>
                                                    <th>Comments</th>
                                                    <th>File</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($review = mysqli_fetch_assoc($completed_result)): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($review['student_name']); ?></strong><br>
                                                            <small><?php echo htmlspecialchars($review['student_user_id']); ?></small>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($review['thesis_title']); ?></td>
                                                        <td><?php echo htmlspecialchars($review['review_date'] ?? 'N/A'); ?></td>
                                                        <td>
                                                            <?php
                                                            $status_class = '';
                                                            $status_text = '';
                                                            switch($review['review_status']) {
                                                                case 'approved':
                                                                    $status_class = 'status-approved';
                                                                    $status_text = '✅ Approved';
                                                                    break;
                                                                case 'failed':
                                                                    $status_class = 'status-rejected';
                                                                    $status_text = '❌ Failed';
                                                                    break;
                                                                case 'revision_required':
                                                                    $status_class = 'status-pending';
                                                                    $status_text = '📝 Revision Required';
                                                                    break;
                                                            }
                                                            ?>
                                                            <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                        </td>
                                                        <td style="max-width: 200px;">
                                                            <small><?php echo htmlspecialchars(substr($review['reviewer_remarks'] ?? '', 0, 100)) . (strlen($review['reviewer_remarks'] ?? '') > 100 ? '...' : ''); ?></small>
                                                        </td>
                                                        <td>
                                                            <a href="<?php echo htmlspecialchars($review['thesis_path']); ?>" 
                                                               target="_blank" style="color: #007bff;">📄 View</a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div style="text-align: center; padding: 40px; color: #6c757d;">
                                        <h4>📝 No Completed Reviews</h4>
                                        <p>You haven't completed any thesis reviews yet.</p>
                                        <p>Completed reviews will be shown here for reference.</p>
                                    </div>
                                <?php endif;
                            } else {
                                echo '<p style="text-align: center; color: #6c757d;">Unable to load review data.</p>';
                            } ?>
                        </div>
                    </div>

                    <!-- Review Statistics -->
                    <?php if ($supervisor_result && mysqli_num_rows($supervisor_result) > 0): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>📊 Review Statistics</h3>
                        </div>
                        <div class="card-body">
                            <?php
                            // Get review statistics
                            $stats_query = "SELECT 
                                           COUNT(*) as total_submissions,
                                           SUM(CASE WHEN review_status IS NULL OR review_status = 'pending' THEN 1 ELSE 0 END) as pending_reviews,
                                           SUM(CASE WHEN review_status = 'approved' THEN 1 ELSE 0 END) as approved,
                                           SUM(CASE WHEN review_status = 'failed' THEN 1 ELSE 0 END) as failed,
                                           SUM(CASE WHEN review_status = 'revision_required' THEN 1 ELSE 0 END) as revision_required
                                           FROM thesis WHERE supervisor_number = '$supervisor_number'";
                            $stats_result = mysqli_query($conn, $stats_query);
                            $stats = mysqli_fetch_assoc($stats_result);
                            ?>
                            
                            <div class="feature-grid">
                                <div class="feature-item">
                                    <h4>Total Submissions</h4>
                                    <p style="color: #007bff; font-weight: bold; font-size: 24px;"><?php echo $stats['total_submissions']; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Pending Reviews</h4>
                                    <p style="color: #ffc107; font-weight: bold; font-size: 24px;"><?php echo $stats['pending_reviews']; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Approved</h4>
                                    <p style="color: #28a745; font-weight: bold; font-size: 24px;"><?php echo $stats['approved']; ?></p>
                                </div>
                                <div class="feature-item">
                                    <h4>Need Revision</h4>
                                    <p style="color: #17a2b8; font-weight: bold; font-size: 24px;"><?php echo $stats['revision_required']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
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
                                                $submission_count_query = "SELECT COUNT(*) as count FROM thesis WHERE student_number = '{$student['student_number']}'";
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
                                    $submission_count_query = "SELECT COUNT(*) as count FROM thesis WHERE student_number = '{$student['student_number']}'";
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
