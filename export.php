<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'lecturer') {
    die("Access Denied.");
}

if (isset($_POST['export_course'])) {
    $course = $conn->real_escape_string($_POST['export_course']);
    
    // Set headers to force download as CSV
    header('Content-Type: text/csv; charset=utf-8');
    
    if ($course == 'ALL') {
        header('Content-Disposition: attachment; filename="All_Attendance_Records.csv"');
        $sql = "SELECT name, matric_number, department, course_code, date_time FROM attendance ORDER BY date_time DESC";
    } else {
        header('Content-Disposition: attachment; filename="'.$course.'_Attendance.csv"');
        $sql = "SELECT name, matric_number, department, course_code, date_time FROM attendance WHERE course_code='$course' ORDER BY date_time DESC";
    }

    // Open file pointer connected to output stream
    $output = fopen('php://output', 'w');
    
    // Output the column headings
    fputcsv($output, array('Full Name', 'Matric Number', 'Department', 'Course Code', 'Date & Time'));
    
    // Fetch data and output directly
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
    exit();
}
?>