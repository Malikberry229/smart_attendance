<?php 
include 'db.php'; 

$msg = "";
$msg_type = "";

if (isset($_POST['register'])) {
    $name = trim($_POST['fullname']);
    $matric = trim($_POST['matric']);
    $dept = $_POST['department']; // NEW: Get Department
    $level = $_POST['level'];
    
    // Get Base64 Image Data
    $img1 = $_POST['photo1_data'];
    $img2 = $_POST['photo2_data'];

    if (empty($name) || empty($matric) || empty($dept) || empty($level)) {
        $msg = "All fields are required!";
        $msg_type = "error";
    } elseif (empty($img1) || empty($img2)) {
        $msg = "Please capture BOTH photos!";
        $msg_type = "error";
    } else {
        $check = $conn->query("SELECT * FROM students WHERE matric_number='$matric'");
        if ($check->num_rows > 0) {
            $msg = "Error: Matric Number '$matric' exists!";
            $msg_type = "error";
        } else {
            // INSERT with Department
            $sql = "INSERT INTO students (fullname, matric_number, department, level) VALUES ('$name', '$matric', '$dept', '$level')";
            
            if ($conn->query($sql) === TRUE) {
                // Folder Name: Name__Matric
                $safe_name = str_replace(' ', '', $name); 
                $safe_matric = str_replace('/', '', $matric);
                $folder_name = $safe_name . "__" . $safe_matric;
                
                $path = "labeled_images/" . $folder_name;
                if (!file_exists($path)) { mkdir($path, 0777, true); }

                function saveImage($base64, $file) {
                    $data = explode(',', $base64);
                    file_put_contents($file, base64_decode($data[1]));
                }

                saveImage($img1, $path . "/1.jpg");
                saveImage($img2, $path . "/2.jpg");

                $msg = "✅ Student Registered in <b>$dept</b> Successfully!";
                $msg_type = "success";
            } else {
                $msg = "Database Error: " . $conn->error;
                $msg_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Student</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; display: flex; }
        .sidebar { width: 250px; background: #343a40; height: 100vh; color: white; padding-top: 20px; position: fixed; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; }
        .sidebar a { display: block; padding: 15px 20px; color: #c2c7d0; text-decoration: none; border-bottom: 1px solid #4b545c; }
        .sidebar a:hover { background: #007bff; color: white; }
        .sidebar i { margin-right: 10px; width: 20px; text-align: center; }

        .main { margin-left: 250px; padding: 30px; width: 100%; display: flex; justify-content: center; }
        .container { display: flex; gap: 30px; width: 100%; max-width: 1100px; }
        
        .card { flex: 1; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        
        .btn-submit { width: 100%; padding: 15px; background: #28a745; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .btn-capture { width: 100%; padding: 8px; margin-top: 5px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }

        .msg-box { padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        
        video { width: 100%; border-radius: 5px; background: #000; }
        .snapshot-box img { width: 100%; height: 100px; object-fit: cover; border: 1px dashed #ccc; margin-bottom: 5px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>📷 Smart Attend</h2>
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="scan.php"><i class="fas fa-camera"></i> Start Attendance</a>
        <a href="manage_attendance.php"><i class="fas fa-list-alt"></i> Attendance Logs</a>
        <a href="manage_students.php"><i class="fas fa-user-graduate"></i> Manage Students</a>
        <a href="register_student.php" style="background:#007bff; color:white;"><i class="fas fa-user-plus"></i> Register Student</a>
    </div>

    <div class="main">
        <div class="container">
            
            <div class="card">
                <h2>📝 Student Info</h2>
                <?php if($msg != "") echo "<div class='msg-box $msg_type'>$msg</div>"; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" required>
                    </div>
                    <div class="form-group">
                        <label>Matric Number</label>
                        <input type="text" name="matric" required>
                    </div>

                    <div class="form-group">
                        <label>Department</label>
                       <select name="department" required>
    <option value="">-- Select Department --</option>
    <?php
    $dept_query = $conn->query("SELECT * FROM departments ORDER BY dept_name");
    while($dept = $dept_query->fetch_assoc()) {
        echo "<option value='{$dept['dept_name']}'>{$dept['dept_name']}</option>";
    }
    ?>
</select>
                    </div>

                    <div class="form-group">
                        <label>Level</label>
                        <select name="level" required>
                            <option value="ND 1">ND 1</option>
                            <option value="ND 2">ND 2</option>
                            <option value="HND 1">HND 1</option>
                            <option value="HND 2">HND 2</option>
                        </select>
                    </div>

                    <input type="hidden" name="photo1_data" id="photo1_data" required>
                    <input type="hidden" name="photo2_data" id="photo2_data" required>

                    <button type="submit" name="register" class="btn-submit">💾 Register Student</button>
                </form>
            </div>

            <div class="card" style="text-align:center;">
                <h2>📸 Camera</h2>
                <video id="video" autoplay muted></video>
                <canvas id="canvas" style="display:none;"></canvas>

                <div style="display:flex; gap:10px; margin-top:20px;">
                    <div style="flex:1;">
                        <img id="img_preview1" src="">
                        <button type="button" class="btn-capture" onclick="capture(1)">Snap Photo 1</button>
                    </div>
                    <div style="flex:1;">
                        <img id="img_preview2" src="">
                        <button type="button" class="btn-capture" onclick="capture(2)">Snap Photo 2</button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        navigator.mediaDevices.getUserMedia({ video: true }).then(s => video.srcObject = s);

        function capture(n) {
            canvas.width = video.videoWidth; canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const d = canvas.toDataURL('image/jpeg');
            document.getElementById('img_preview'+n).src = d;
            document.getElementById('photo'+n+'_data').value = d;
        }
    </script>
</body>
</html>