<?php
session_start();
include 'db.php';

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { header("Location: login.php"); exit(); }

$msg = ""; $msg_color = ""; $msg_bg = "";

// 1. ADD LECTURER
if (isset($_POST['add_lecturer'])) {
    $name = $conn->real_escape_string($_POST['fullname']);
    $user = $conn->real_escape_string($_POST['username']);
    $pass = $_POST['password'];

    $check = $conn->query("SELECT id FROM users WHERE username = '$user'");
    if ($check->num_rows > 0) {
        $msg = "❌ Error: Username '$user' is taken."; $msg_color = "#721c24"; $msg_bg = "#f8d7da";
    } else {
        $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
        if ($conn->query("INSERT INTO users (fullname, username, password, role) VALUES ('$name', '$user', '$hashed_pass', 'lecturer')")) { 
            $msg = "✅ Lecturer Added!"; $msg_color = "#155724"; $msg_bg = "#d4edda";
        }
    }
}

// 2. DELETE LECTURER
if (isset($_GET['del_lec'])) {
    $id = intval($_GET['del_lec']);
    if($id != $_SESSION['user_id']){
        $conn->query("DELETE FROM users WHERE id=$id");
        header("Location: admin_dashboard.php"); exit();
    }
}

// 3. ADD DEPARTMENT
if (isset($_POST['add_dept'])) {
    $dept = $conn->real_escape_string($_POST['dept_name']);
    if ($conn->query("INSERT IGNORE INTO departments (dept_name) VALUES ('$dept')")) {
        $msg = "✅ Department Added!"; $msg_color = "#155724"; $msg_bg = "#d4edda";
    }
}

// 4. DELETE DEPARTMENT
if (isset($_GET['del_dept'])) {
    $id = intval($_GET['del_dept']);
    $conn->query("DELETE FROM departments WHERE id=$id");
    header("Location: admin_dashboard.php"); exit();
}

// --- FETCH ANALYTICS DATA ---

// Total Lecturers
$lec_query = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='lecturer'");
$total_lecturers = $lec_query->fetch_assoc()['total'];

// Total Students
$stu_query = $conn->query("SELECT COUNT(*) as total FROM students");
$total_students = $stu_query ? $stu_query->fetch_assoc()['total'] : 0;

// Total Departments
$dept_count_query = $conn->query("SELECT COUNT(*) as total FROM departments");
$total_departments = $dept_count_query ? $dept_count_query->fetch_assoc()['total'] : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Admin Portal - Analytics</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size:14px; }
        th { background: #006b3f; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        /* ANALYTICS CARDS CSS */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-align: center; border-bottom: 4px solid #fdb913; position: relative; overflow: hidden; }
        .stat-card i { font-size: 40px; color: #006b3f; opacity: 0.2; position: absolute; right: 20px; top: 30px; }
        .stat-card h2 { margin: 0; font-size: 36px; color: #006b3f; }
        .stat-card p { margin: 5px 0 0 0; font-weight: bold; color: #555; text-transform: uppercase; font-size: 13px; }

        /* DEPARTMENT BREAKDOWN CSS */
        .dept-breakdown-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 15px; }
        .dept-box { background: #f4f6f9; border: 1px solid #ddd; padding: 15px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-left: 4px solid #006b3f; }
        .dept-box .count { background: #006b3f; color: white; padding: 5px 12px; border-radius: 15px; font-weight: bold; font-size: 14px; }
    </style>
</head>
<body>
    <!-- HEADER -->
    <div class="kp-header">
        <div class="kp-logo-area">
            <div style="background:white; color:#006b3f; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; border: 2px solid #fdb913;">KP</div>
            <div class="kp-title">
                <h1>Admin Portal</h1><small>Welcome, <?php echo $_SESSION['fullname']; ?></small>
            </div>
        </div>
        <a href="logout.php" class="btn-gold" style="padding:8px 15px; border-radius:4px; font-weight:bold; text-decoration:none;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content" style="margin-left:0; max-width:1100px; margin: 40px auto; padding: 0 20px;">
        
        <?php if($msg != ""): ?>
            <div style="color:<?=$msg_color?>; background:<?=$msg_bg?>; padding:15px; border-radius:5px; margin-bottom:20px; border:1px solid <?=$msg_color?>;">
                <?=$msg?>
            </div>
        <?php endif; ?>

        <!-- 1. TOP ANALYTICS STATS -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h2><?php echo $total_students; ?></h2>
                <p>Total Registered Students</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-chalkboard-teacher"></i>
                <h2><?php echo $total_lecturers; ?></h2>
                <p>Registered Lecturers</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-building"></i>
                <h2><?php echo $total_departments; ?></h2>
                <p>Active Departments</p>
            </div>
        </div>

        <!-- 2. STUDENTS PER DEPARTMENT BREAKDOWN -->
        <div class="card" style="margin-bottom: 30px;">
            <h3 style="color:#006b3f; border-bottom:2px solid #fdb913; padding-bottom:10px; margin-top:0;">
                <i class="fas fa-chart-pie"></i> Student Population by Department
            </h3>
            
            <div class="dept-breakdown-grid">
                <?php
                // LEFT JOIN ensures we show the department even if it has 0 students
                $dept_stats_sql = "
                    SELECT d.dept_name, COUNT(s.id) as total_students 
                    FROM departments d 
                    LEFT JOIN students s ON d.dept_name = s.department 
                    GROUP BY d.dept_name 
                    ORDER BY total_students DESC, d.dept_name ASC
                ";
                $dept_stats_res = $conn->query($dept_stats_sql);
                
                if($dept_stats_res && $dept_stats_res->num_rows > 0) {
                    while($row = $dept_stats_res->fetch_assoc()) {
                        echo "<div class='dept-box'>
                                <span style='font-weight:600; color:#333; font-size:14px;'>" . $row['dept_name'] . "</span>
                                <span class='count'>" . $row['total_students'] . "</span>
                              </div>";
                    }
                } else {
                    echo "<p style='color:#777;'>No departments found. Please add a department below.</p>";
                }
                ?>
            </div>
        </div>

        <!-- 3. MANAGEMENT GRID -->
        <div class="grid-2">
            <!-- MANAGE LECTURERS -->
            <div class="card">
                <h3 style="color:#006b3f; border-bottom:2px solid #fdb913; padding-bottom:10px; margin-top:0;">👨‍🏫 Manage Lecturers</h3>
                <form method="POST" style="display:flex; gap:10px; margin-bottom:15px;">
                    <input type="text" name="fullname" placeholder="Name" required style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    <input type="text" name="username" placeholder="User" required style="width:80px; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    <input type="password" name="password" placeholder="Pass" required style="width:80px; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    <button type="submit" name="add_lecturer" class="btn-kp">Add</button>
                </form>
                <table>
                    <tr><th>Name</th><th>Username</th><th>Action</th></tr>
                    <?php
                    $res = $conn->query("SELECT * FROM users WHERE role='lecturer'");
                    while($row = $res->fetch_assoc()) {
                        echo "<tr>
                                <td><strong>{$row['fullname']}</strong></td>
                                <td>{$row['username']}</td>
                                <td><a href='?del_lec={$row['id']}' style='color:#dc3545;' onclick='return confirm(\"Delete Lecturer?\")'><i class='fas fa-trash'></i> Remove</a></td>
                              </tr>";
                    }
                    ?>
                </table>
            </div>

            <!-- MANAGE DEPARTMENTS -->
            <div class="card">
                <h3 style="color:#006b3f; border-bottom:2px solid #fdb913; padding-bottom:10px; margin-top:0;">🏫 Manage Departments</h3>
                <form method="POST" style="display:flex; gap:10px; margin-bottom:15px;">
                    <input type="text" name="dept_name" placeholder="New Department Name" required style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    <button type="submit" name="add_dept" class="btn-kp">Add Dept</button>
                </form>
                <table>
                    <tr><th>Department Name</th><th>Action</th></tr>
                    <?php
                    $res = $conn->query("SELECT * FROM departments ORDER BY dept_name");
                    while($row = $res->fetch_assoc()) {
                        echo "<tr>
                                <td><strong>{$row['dept_name']}</strong></td>
                                <td><a href='?del_dept={$row['id']}' style='color:#dc3545;' onclick='return confirm(\"Delete Department?\")'><i class='fas fa-trash'></i> Remove</a></td>
                              </tr>";
                    }
                    ?>
                </table>
            </div>
        </div>

        <br>

        <!-- 4. SYSTEM ACTIVITY LOGS -->
        <div class="card" style="border-top: 3px solid #fdb913;">
            <h2 style="color:#006b3f; border-bottom:2px solid #ddd; padding-bottom:10px; margin-top:0;">
                <i class="fas fa-history"></i> System Activity Monitor
            </h2>
            
            <table style="font-size:13px;">
                <tr style="background:#f4f6f9; color:#333;">
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
                
                <?php
                $tableCheck = $conn->query("SHOW TABLES LIKE 'activity_logs'");
                if($tableCheck->num_rows > 0) {
                    $log_res = $conn->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");
                    if ($log_res->num_rows > 0) {
                        while($log = $log_res->fetch_assoc()) {
                            $color = ($log['action'] == 'Login') ? "green" : (($log['action'] == 'Attendance Marked') ? "#007bff" : "#333");
                            $formatted_date = date('M d, h:i A', strtotime($log['created_at']));

                            echo "<tr>
                                <td style='color:#666;'>$formatted_date</td>
                                <td><strong>{$log['username']}</strong></td>
                                <td style='color:$color; font-weight:bold;'>{$log['action']}</td>
                                <td>{$log['details']}</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center;'>No activity yet.</td></tr>";
                    }
                }
                ?>
            </table>
        </div>

    </div>
</body>
</html>