<?php 
session_start();
include 'db.php'; 

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'lecturer') {
    header("Location: login.php"); exit();
}

$msg = ""; $msg_type = "";

// --- FEATURE 6: MANUAL OVERRIDE ENTRY ---
if (isset($_POST['manual_entry'])) {
    $matric = $conn->real_escape_string($_POST['manual_matric']);
    $dept = $conn->real_escape_string($_POST['manual_dept']);
    $code = $conn->real_escape_string($_POST['manual_code']);
    $title = $conn->real_escape_string($_POST['manual_title']);

    // Find student name from students table
    $stu_query = $conn->query("SELECT fullname FROM students WHERE matric_number='$matric'");
    if ($stu_query->num_rows > 0) {
        $name = $stu_query->fetch_assoc()['fullname'];

        // Check if already marked today
        $check = $conn->query("SELECT * FROM attendance WHERE matric_number='$matric' AND course_code='$code' AND DATE(date_time) = CURDATE()");
        if ($check->num_rows == 0) {
            $conn->query("INSERT INTO attendance (name, matric_number, course_code, course_title, department) VALUES ('$name', '$matric', '$code', '$title', '$dept')");
            
            // Log it
            $active_user = $_SESSION['username'];
            $conn->query("INSERT INTO activity_logs (username, action, details) VALUES ('$active_user', 'Manual Entry', 'Manually marked $name present for $code')");
            
            $msg = "✅ Manual entry successful for $name!"; $msg_type = "success";
        } else {
            $msg = "⚠️ Student is already marked present for this course today."; $msg_type = "error";
        }
    } else {
        $msg = "❌ Student not found in database. Please register them first."; $msg_type = "error";
    }
}

// --- PREPARE DATA FOR CHART.JS (Last 7 Days) ---
$chart_dates = [];
$chart_counts = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $res = $conn->query("SELECT COUNT(*) as cnt FROM attendance WHERE DATE(date_time) = '$date'");
    $chart_dates[] = date('M d', strtotime($date));
    $chart_counts[] = $res->fetch_assoc()['cnt'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lecturer Dashboard</title>
    <link rel="stylesheet" href="css/style.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        
        .card-header { color: #006b3f; border-bottom: 2px solid #fdb913; padding-bottom: 10px; margin-top: 0; margin-bottom: 15px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f4f6f9; color: #333; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        
        /* Red Zone Styles */
        .danger-row { background-color: #fff5f5; border-left: 4px solid #dc3545; }
        .badge-danger { background: #dc3545; color: white; padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        
        /* Quick Start Buttons */
        .btn-quick { display: block; width: 100%; text-align: left; background: #f8f9fa; border: 1px solid #ddd; padding: 12px; border-radius: 5px; margin-bottom: 10px; color: #333; text-decoration: none; transition: 0.2s; border-left: 4px solid #006b3f; }
        .btn-quick:hover { background: #e9ecef; transform: translateX(5px); }
        
        .form-input { width: 100%; padding: 8px; margin-bottom: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div style="text-align:center; padding-bottom:20px;">
            <div style="width:60px; height:60px; background:white; color:#006b3f; border-radius:50%; margin:0 auto; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold;">KP</div>
            <h3 style="margin:10px 0 0; color:#fdb913;">LECTURER</h3>
        </div>
        <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="scan.php"><i class="fas fa-camera"></i> Start Attendance</a>
        <a href="manage_attendance.php"><i class="fas fa-list-alt"></i> Attendance Logs</a>
        <a href="manage_students.php"><i class="fas fa-user-graduate"></i> Manage Students</a>
        <a href="register_student.php"><i class="fas fa-user-plus"></i> Register Student</a>
        <a href="logout.php" style="color:#ff6b6b;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content">
        <div class="kp-header" style="margin: -30px -30px 20px -30px; padding-left: 280px;">
            <div class="kp-title">
                <h1>Lecturer Dashboard</h1>
                <small>Logged in as: <?php echo $_SESSION['fullname']; ?></small>
            </div>
        </div>

        <?php if($msg != ""): ?>
            <div style="padding:15px; border-radius:5px; margin-bottom:20px; font-weight:bold; 
                background: <?= ($msg_type=='success')?'#d4edda':'#f8d7da' ?>; 
                color: <?= ($msg_type=='success')?'#155724':'#721c24' ?>;">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <!-- ROW 1: Chart & Quick Start -->
        <div class="grid-2">
            
            <!-- FEATURE 2: ATTENDANCE TREND CHART -->
            <div class="card">
                <h3 class="card-header"><i class="fas fa-chart-line"></i> 7-Day Attendance Trend</h3>
                <canvas id="attendanceChart" height="100"></canvas>
            </div>

            <div style="display:flex; flex-direction:column; gap:20px;">
                <!-- FEATURE 3: QUICK START RECENT COURSES -->
                <div class="card" style="flex:1;">
                    <h3 class="card-header"><i class="fas fa-bolt"></i> Quick Start Scanner</h3>
                    <p style="font-size:12px; color:#777; margin-top:-5px;">Recently taught courses:</p>
                    
                    <?php
                    $recent = $conn->query("SELECT department, course_code, course_title FROM attendance GROUP BY department, course_code, course_title ORDER BY MAX(date_time) DESC LIMIT 3");
                    if ($recent->num_rows > 0) {
                        while($r = $recent->fetch_assoc()) {
                            // Build URL parameters to pre-fill the scanner
                            $url = "scan.php?dept=".urlencode($r['department'])."&code=".urlencode($r['course_code'])."&title=".urlencode($r['course_title']);
                            echo "<a href='$url' class='btn-quick'>
                                    <strong>{$r['course_code']}</strong> - {$r['department']}
                                  </a>";
                        }
                    } else {
                        echo "<p>No recent courses found.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- ROW 2: Red Zone, Manual Entry, Export -->
        <div class="grid-3">
            
            <!-- FEATURE 1: THE RED ZONE (Students < 75%) -->
            <div class="card" style="grid-column: span 2;">
                <h3 class="card-header" style="color:#dc3545; border-bottom-color:#dc3545;">
                    <i class="fas fa-exclamation-triangle"></i> Red Zone (Attendance < 75%)
                </h3>
                <p style="font-size:12px; color:#777;">Students at risk of being disqualified from exams.</p>
                <table>
                    <tr><th>Matric No</th><th>Name</th><th>Course</th><th>Attendance</th></tr>
                    <?php
                    // Calculate percentages. Only flags courses that have held more than 2 sessions.
                    // UPDATED: Now strictly enforces < 75%
                    $red_sql = "
                        SELECT a.name, a.matric_number, a.course_code, 
                               COUNT(a.id) as student_attended, t.total_sessions,
                               ROUND((COUNT(a.id) / t.total_sessions) * 100) as perc
                        FROM attendance a
                        JOIN (SELECT course_code, COUNT(DISTINCT DATE(date_time)) as total_sessions FROM attendance GROUP BY course_code) t 
                        ON a.course_code = t.course_code
                        GROUP BY a.matric_number, a.course_code
                        HAVING perc < 75 AND t.total_sessions > 2
                        ORDER BY perc ASC LIMIT 5
                    ";
                    $red_res = $conn->query($red_sql);
                    if ($red_res && $red_res->num_rows > 0) {
                        while($red = $red_res->fetch_assoc()) {
                            echo "<tr class='danger-row'>
                                    <td><strong>{$red['matric_number']}</strong></td>
                                    <td>{$red['name']}</td>
                                    <td>{$red['course_code']}</td>
                                    <td><span class='badge-danger'>{$red['perc']}%</span> ({$red['student_attended']}/{$red['total_sessions']})</td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center;'>No students currently in the Red Zone! 🎉</td></tr>";
                    }
                    ?>
                </table>
            </div>

            <!-- FEATURE 5 & 6: MANUAL ENTRY & EXPORT -->
            <div style="display:flex; flex-direction:column; gap:20px;">
                
                <!-- EXPORT TO EXCEL -->
                <div class="card" style="border-top: 3px solid #fdb913;">
                    <h3 class="card-header"><i class="fas fa-download"></i> Export Roster</h3>
                    <form action="export.php" method="POST">
                        <select name="export_course" class="form-input" required>
                            <option value="">-- Select Course --</option>
                            <option value="ALL">Export ALL Courses</option>
                            <?php
                            $crs_res = $conn->query("SELECT DISTINCT course_code FROM attendance");
                            while($c = $crs_res->fetch_assoc()) echo "<option value='{$c['course_code']}'>{$c['course_code']}</option>";
                            ?>
                        </select>
                        <button type="submit" class="btn-kp" style="width:100%;"><i class="fas fa-file-excel"></i> Download CSV</button>
                    </form>
                </div>

                <!-- MANUAL ENTRY -->
                <div class="card" style="border-top: 3px solid #006b3f;">
                    <h3 class="card-header"><i class="fas fa-keyboard"></i> Manual Override</h3>
                    <form method="POST">
                        <input type="text" name="manual_matric" placeholder="Matric No (e.g. ND/123)" class="form-input" required>
                        <input type="text" name="manual_code" placeholder="Course Code" class="form-input" required>
                        <input type="text" name="manual_title" placeholder="Course Title" class="form-input" required>
                        <select name="manual_dept" class="form-input" required>
                            <option value="">-- Department --</option>
                            <?php
                            $d_res = $conn->query("SELECT * FROM departments");
                            while($d = $d_res->fetch_assoc()) echo "<option value='{$d['dept_name']}'>{$d['dept_name']}</option>";
                            ?>
                        </select>
                        <button type="submit" name="manual_entry" class="btn-kp" style="width:100%; background:#007bff;">Mark Present</button>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <!-- SCRIPT TO RENDER THE CHART -->
    <script>
        const ctx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_dates); ?>,
                datasets: [{
                    label: 'Total Students Present',
                    data: <?php echo json_encode($chart_counts); ?>,
                    backgroundColor: 'rgba(0, 107, 63, 0.2)', // Kwara Green transparent
                    borderColor: 'rgba(0, 107, 63, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: '#fdb913', // Kwara Gold
                    pointRadius: 5,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 5 } }
                }
            }
        });
    </script>
</body>
</html>