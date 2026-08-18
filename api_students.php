<?php
header('Content-Type: application/json');
include 'db.php';

$result = $conn->query("SELECT matric_number, face_encoding FROM students");
$students = [];

while($row = $result->fetch_assoc()) {
    // We check if file actually exists to prevent crashing
    if(file_exists($row['face_encoding'])) {
        $students[] = [
            'matric' => $row['matric_number'],
            'image' => $row['face_encoding']
        ];
    }
}

echo json_encode($students);
?>