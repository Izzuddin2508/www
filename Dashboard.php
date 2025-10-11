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
                    <div class="card">
                        <div class="card-header">
                            <h3>👤 Edit Profile</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Profile Management</h3>
                                <p>Update your personal information and account settings.</p>
                                
                                <div class="coming-soon">
                                    <h4>⚙️ Profile Settings</h4>
                                    <p>Update your contact information, change password, and manage notification preferences.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Personal Info</h4>
                                        <p>Update contact details</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Security</h4>
                                        <p>Change password & security</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Preferences</h4>
                                        <p>Notification settings</p>
                                    </div>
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
                    <div class="card">
                        <div class="card-header">
                            <h3>👥 My Students</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Student Management</h3>
                                <p>Manage your assigned students and their progress.</p>
                                
                                <div class="coming-soon">
                                    <h4>👨‍🎓 Student Portal</h4>
                                    <p>View assigned students, track their progress, and communicate effectively.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Student List</h4>
                                        <p>Your assigned students</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Progress Tracking</h4>
                                        <p>Monitor student progress</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Communication</h4>
                                        <p>Message and guidance tools</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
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
                    <div class="card">
                        <div class="card-header">
                            <h3>👤 Edit Profile</h3>
                        </div>
                        <div class="card-body">
                            <div class="dummy-content">
                                <h3>Profile Management</h3>
                                <p>Update your professional information and account settings.</p>
                                
                                <div class="coming-soon">
                                    <h4>⚙️ Supervisor Settings</h4>
                                    <p>Update your professional details, research interests, and contact information.</p>
                                </div>

                                <div class="feature-grid">
                                    <div class="feature-item">
                                        <h4>Professional Info</h4>
                                        <p>Update academic details</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Research Interests</h4>
                                        <p>Manage research areas</p>
                                    </div>
                                    <div class="feature-item">
                                        <h4>Security</h4>
                                        <p>Change password & settings</p>
                                    </div>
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
