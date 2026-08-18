<?php
session_start();
include 'db.php'; 

$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['name'])) {
    $name = $conn->real_escape_string($data['name']);
    $matric = $conn->real_escape_string($data['matric']);
    $course_code = $conn->real_escape_string($data['course_code']);
    $course_title = $conn->real_escape_string($data['course_title']);
    $department = $conn->real_escape_string($data['department']); // NEW

    // Check for Duplicates (Same matric, same course, same day)
    $check_sql = "SELECT * FROM attendance 
                  WHERE matric_number='$matric' 
                  AND course_code='$course_code' 
                  AND DATE(date_time) = CURDATE()";
    $check = $conn->query($check_sql);
    
    if ($check->num_rows == 0) {
        // Insert with Department
        $sql = "INSERT INTO attendance (name, matric_number, course_code, course_title, department) 
                VALUES ('$name', '$matric', '$course_code', '$course_title', '$department')";
        
        if ($conn->query($sql) === TRUE) {
            
            // LOG ACTIVITY
            $active_user = isset($_SESSION['username']) ? $_SESSION['username'] : 'System Auto';
            $log_action = "Attendance Marked";
            $log_details = "$active_user marked $name present in $course_code ($department)";
            
            $conn->query("INSERT INTO activity_logs (username, action, details) VALUES ('$active_user', '$log_action', '$log_details')");

            echo "Success";
        } else {
            echo "Database Error: " . $conn->error;
        }
    } else {
        echo "Already Marked";
    }
}
$conn->close();
?>