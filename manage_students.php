<?php 
session_start();
include 'db.php'; 

// SECURITY CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'lecturer') { header("Location: login.php"); exit(); }

$msg = ""; $msg_color = ""; $msg_bg = "";

// 1. HANDLE DELETE STUDENT
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    
    // Optional: You could also add code here to delete their folder from 'labeled_images'
    $conn->query("DELETE FROM students WHERE id = $id");
    header("Location: manage_students.php"); exit();
}

// 2. HANDLE EDIT STUDENT
if (isset($_POST['edit_student'])) {
    $id = intval($_POST['student_id']);
    $new_name = $conn->real_escape_string($_POST['fullname']);
    $new_matric = $conn->real_escape_string($_POST['matric']);
    $new_dept = $conn->real_escape_string($_POST['department']);
    $new_level = $conn->real_escape_string($_POST['level']);

    // Get the OLD details first to find their image folder
    $old_sql = $conn->query("SELECT fullname, matric_number FROM students WHERE id=$id");
    if($old_sql->num_rows > 0) {
        $old_data = $old_sql->fetch_assoc();
        
        $old_folder = str_replace(' ', '', $old_data['fullname']) . "__" . str_replace('/', '', $old_data['matric_number']);
        $new_folder = str_replace(' ', '', $new_name) . "__" . str_replace('/', '', $new_matric);

        // Update Database
        $update_sql = "UPDATE students SET fullname='$new_name', matric_number='$new_matric', department='$new_dept', level='$new_level' WHERE id=$id";
        
        if ($conn->query($update_sql)) {
            // RENAME THE IMAGE FOLDER so the AI doesn't break
            if ($old_folder !== $new_folder) {
                if (file_exists("labeled_images/" . $old_folder)) {
                    rename("labeled_images/" . $old_folder, "labeled_images/" . $new_folder);
                }
            }
            $msg = "✅ Student Details Updated Successfully!";
            $msg_color = "#155724"; $msg_bg = "#d4edda";
        } else {
            $msg = "❌ Database Error: " . $conn->error;
            $msg_color = "#721c24"; $msg_bg = "#f8d7da";
        }
    }
}

// 3. FILTERING LOGIC
$filter_dept = isset($_GET['dept']) ? $_GET['dept'] : '';
$sql = "SELECT * FROM students";
if ($filter_dept != '') {
    $sql .= " WHERE department = '" . $conn->real_escape_string($filter_dept) . "'";
}
$sql .= " ORDER BY department, level, fullname ASC";
$result = $conn->query($sql);

// 4. ANALYTICS
$total_classes_query = $conn->query("SELECT COUNT(DISTINCT DATE(date_time), course_code) as total_sessions FROM attendance");
$total_sessions = $total_classes_query->fetch_assoc()['total_sessions'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Manage Students</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stats-box { background: #006b3f; color: white; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; border-bottom: 4px solid #fdb913; }
        .stats-box h2 { margin: 0; font-size: 32px; }
        .stats-box p { margin: 5px 0 0 0; font-size: 14px; opacity: 0.9; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; }
        th { background: #343a40; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        .badge { background: #e2e6ea; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-green { background: #d4edda; color: #155724; }
        
        /* Action Buttons */
        .btn-action { padding: 6px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; text-decoration: none; border: none; display: inline-block; margin-right: 5px;}
        .btn-edit { background: #007bff; color: white; }
        .btn-del { background: #dc3545; color: white; }

        /* Modal Styles */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; }
        .modal-box { background: white; padding: 30px; border-radius: 8px; width: 100%; max-width: 450px; border-top: 5px solid #006b3f; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .modal-box h3 { margin-top: 0; color: #006b3f; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div style="text-align:center; padding-bottom:20px;">
            <div style="width:60px; height:60px; background:white; color:#006b3f; border-radius:50%; margin:0 auto; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold;">KP</div>
            <h3 style="margin:10px 0 0; color:#fdb913;">LECTURER</h3>
        </div>
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="scan.php"><i class="fas fa-camera"></i> Start Attendance</a>
        <a href="manage_attendance.php"><i class="fas fa-list-alt"></i> Attendance Logs</a>
        <a href="manage_students.php" class="active"><i class="fas fa-user-graduate"></i> Manage Students</a>
        <a href="register_student.php"><i class="fas fa-user-plus"></i> Register Student</a>
    </div>

    <div class="main-content">
        
        <?php if($msg != ""): ?>
            <div style="color:<?=$msg_color?>; background:<?=$msg_bg?>; padding:15px; border-radius:5px; margin-bottom:20px; border:1px solid <?=$msg_color?>;">
                <?=$msg?>
            </div>
        <?php endif; ?>

        <!-- STATS CARD -->
        <div class="stats-box">
            <h2><?php echo $total_sessions; ?></h2>
            <p>Total Class Sessions Recorded (Across all courses)</p>
        </div>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h2 style="margin:0; color:#006b3f;">🎓 Student Records</h2>
                
                <!-- FILTER FORM -->
                <form method="GET" style="display:flex; gap:10px;">
                    <select name="dept" onchange="this.form.submit()" style="padding:8px; border-radius:5px; border:1px solid #ccc;">
                        <option value="">-- All Departments --</option>
                        <?php
                        $d_res = $conn->query("SELECT * FROM departments ORDER BY dept_name");
                        while($d = $d_res->fetch_assoc()) {
                            $selected = ($filter_dept == $d['dept_name']) ? 'selected' : '';
                            echo "<option value='{$d['dept_name']}' $selected>{$d['dept_name']}</option>";
                        }
                        ?>
                    </select>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Matric No</th>
                        <th>Department</th>
                        <th>Level</th>
                        <th style="text-align:center;">Times Present</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $matric = $row['matric_number'];
                            $count_query = $conn->query("SELECT COUNT(*) as times_present FROM attendance WHERE matric_number='$matric'");
                            $present_count = $count_query->fetch_assoc()['times_present'];

                            // Escape characters for JavaScript variables
                            $js_id = $row['id'];
                            $js_name = htmlspecialchars($row['fullname'], ENT_QUOTES);
                            $js_matric = htmlspecialchars($row['matric_number'], ENT_QUOTES);
                            $js_dept = htmlspecialchars($row['department'], ENT_QUOTES);
                            $js_level = htmlspecialchars($row['level'], ENT_QUOTES);

                            echo "<tr>
                                <td><strong>{$row['fullname']}</strong></td>
                                <td>" . strtoupper($row['matric_number']) . "</td>
                                <td><span class='badge'>{$row['department']}</span></td>
                                <td>{$row['level']}</td>
                                <td style='text-align:center;'><span class='badge badge-green'>$present_count</span></td>
                                <td>
                                    <button class='btn-action btn-edit' onclick='openEditModal($js_id, \"$js_name\", \"$js_matric\", \"$js_dept\", \"$js_level\")'>
                                        <i class='fas fa-edit'></i> Edit
                                    </button>
                                    <a href='?delete_id={$row['id']}' class='btn-action btn-del' onclick='return confirm(\"Are you sure you want to delete this student?\")'>
                                        <i class='fas fa-trash'></i> Delete
                                    </a>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align:center; padding:20px;'>No students found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- EDIT STUDENT MODAL -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-box">
            <h3><i class="fas fa-user-edit"></i> Edit Student Details</h3>
            <form method="POST">
                <input type="hidden" name="student_id" id="edit_id">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" id="edit_name" required>
                </div>
                
                <div class="form-group">
                    <label>Matric Number</label>
                    <input type="text" name="matric" id="edit_matric" required>
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <select name="department" id="edit_dept" required>
                        <?php
                        $d_res2 = $conn->query("SELECT * FROM departments ORDER BY dept_name");
                        while($d2 = $d_res2->fetch_assoc()) {
                            echo "<option value='{$d2['dept_name']}'>{$d2['dept_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Level</label>
                    <select name="level" id="edit_level" required>
                        <option value="ND 1">ND 1</option>
                        <option value="ND 2">ND 2</option>
                        <option value="HND 1">HND 1</option>
                        <option value="HND 2">HND 2</option>
                    </select>
                </div>

                <div style="display:flex; justify-content:space-between; margin-top:20px;">
                    <button type="button" onclick="closeModal()" style="padding:10px 15px; background:#6c757d; color:white; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">Cancel</button>
                    <button type="submit" name="edit_student" class="btn-kp" style="border-radius:4px;"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JAVASCRIPT FOR MODAL -->
    <script>
        function openEditModal(id, name, matric, dept, level) {
            // Populate the form fields
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_matric').value = matric;
            document.getElementById('edit_dept').value = dept;
            document.getElementById('edit_level').value = level;
            
            // Show the modal
            document.getElementById('editModal').style.display = 'flex';
        }

        function closeModal() {
            // Hide the modal
            document.getElementById('editModal').style.display = 'none';
        }
    </script>
</body>
</html>