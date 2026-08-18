<?php
session_start();
include 'db.php';

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'lecturer') { 
    header("Location: login.php"); 
    exit(); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Face Scanner - Kwara Poly</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .scanner-container { display: flex; gap: 20px; margin-top: 20px; flex-wrap: wrap; }
        .controls { flex: 1; min-width: 300px; background: white; padding: 25px; border-radius: 8px; border-top: 3px solid #006b3f; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .camera-box { flex: 2; min-width: 400px; background: black; border-radius: 8px; position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; min-height: 450px; border: 4px solid #333; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        
        .btn-start { width: 100%; padding: 15px; background: #006b3f; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-start:hover { background: #004d2c; }
        .btn-start:disabled { background: #28a745; cursor: not-allowed; }
        
        video { width: 100%; height: 100%; object-fit: cover; opacity: 0.3; transition: opacity 0.5s; }
        canvas { position: absolute; top: 0; left: 0; }
        .camera-msg { position: absolute; color: white; z-index: 10; font-size: 18px; text-align: center; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div style="text-align:center; padding-bottom:20px;">
            <div style="width:60px; height:60px; background:white; color:#006b3f; border-radius:50%; margin:0 auto; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold;">KP</div>
            <h3 style="margin:10px 0 0; color:#fdb913;">LECTURER</h3>
        </div>
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="scan.php" class="active"><i class="fas fa-camera"></i> Start Attendance</a>
        <a href="manage_attendance.php"><i class="fas fa-list-alt"></i> Attendance Logs</a>
        <a href="manage_students.php"><i class="fas fa-user-graduate"></i> Manage Students</a>
        <a href="register_student.php"><i class="fas fa-user-plus"></i> Register Student</a>
        <a href="logout.php" style="color:#ff6b6b;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="kp-header" style="margin: -30px -30px 20px -30px; padding-left: 280px;">
            <div class="kp-title">
                <h1>AI Attendance Scanner</h1>
                <small>Session active for: <?php echo $_SESSION['fullname']; ?></small>
            </div>
        </div>

        <div class="scanner-container">
            
            <!-- CONTROLS SECTION -->
            <div class="controls">
                <h3 style="color:#006b3f; margin-top:0;"><i class="fas fa-edit"></i> Class Details</h3>
                <p style="font-size:13px; color:#666;">Set course & department before starting the AI.</p>
                
                <?php
                // Fetch GET variables from Quick Start buttons (Dashboard)
                $get_dept = isset($_GET['dept']) ? htmlspecialchars($_GET['dept']) : '';
                $get_code = isset($_GET['code']) ? htmlspecialchars($_GET['code']) : '';
                $get_title = isset($_GET['title']) ? htmlspecialchars($_GET['title']) : '';
                ?>

                <div class="form-group">
                    <label>Department Taught</label>
                    <select id="courseDept" required>
                        <option value="">-- Select Department --</option>
                        <?php
                        $dept_res = $conn->query("SELECT * FROM departments ORDER BY dept_name");
                        while($d = $dept_res->fetch_assoc()) {
                            $selected = ($get_dept == $d['dept_name']) ? 'selected' : '';
                            echo "<option value='{$d['dept_name']}' $selected>{$d['dept_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Course Code</label>
                    <input type="text" id="courseCode" value="<?php echo $get_code; ?>" placeholder="e.g. COM 112" required>
                </div>
                <div class="form-group">
                    <label>Course Title</label>
                    <input type="text" id="courseTitle" value="<?php echo $get_title; ?>" placeholder="e.g. Java Programming" required>
                </div>

                <button id="lockBtn" class="btn-start" onclick="lockCourse()">
                    <i class="fas fa-lock"></i> Lock Details & Start Camera
                </button>
                
                <div style="margin-top:20px; padding:12px; background:#e2e6ea; border-radius:5px; text-align:center; font-weight:bold; color:#555;" id="statusMsg">
                    Status: ⏳ Waiting for input...
                </div>
            </div>

            <!-- CAMERA SECTION -->
            <div class="camera-box">
                <div class="camera-msg" id="cameraText">
                    <i class="fas fa-video-slash" style="font-size:40px; margin-bottom:10px;"></i><br>
                    Camera is OFF.<br>
                    <small style="font-size:14px; opacity:0.8;">Fill the class details and click 'Lock Details' to begin.</small>
                </div>
                <video id="video" autoplay muted playsinline></video>
            </div>
            
        </div>
    </div>

    <!-- AI LIBRARIES & LOGIC -->
    <!-- Make sure face-api.min.js and script.js exist in your 'js' folder -->
    <script defer src="js/face-api.min.js"></script>
    <script defer src="js/script.js"></script>
    
    <script>
        // Global variable used by script.js to know when it's allowed to save attendance
        let courseLocked = false; 

        function lockCourse() {
            const dept = document.getElementById('courseDept').value;
            const code = document.getElementById('courseCode').value;
            const title = document.getElementById('courseTitle').value;
            
            if(dept !== "" && code.trim() !== "" && title.trim() !== "") {
                // Lock the inputs
                courseLocked = true;
                document.getElementById('courseDept').disabled = true;
                document.getElementById('courseCode').disabled = true;
                document.getElementById('courseTitle').disabled = true;
                
                // Update Button
                const btn = document.getElementById('lockBtn');
                btn.innerHTML = "<i class='fas fa-check-circle'></i> Scanning Active";
                btn.disabled = true;
                
                // Update UI for Camera Box
                document.getElementById('video').style.opacity = "1";
                document.getElementById('cameraText').style.display = "none";
                
                // Update Status Message
                const statusBox = document.getElementById('statusMsg');
                statusBox.innerHTML = "Status: 🟢 AI is Scanning...<br><small>Ready for students to face the camera.</small>";
                statusBox.style.background = "#d4edda";
                statusBox.style.color = "#155724";
                statusBox.style.border = "1px solid #c3e6cb";
            } else {
                alert("Please select a Department and enter the Course Code and Title.");
            }
        }
    </script>
</body>
</html>