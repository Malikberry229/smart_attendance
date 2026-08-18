<?php
include 'db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$matric = $data['matric'];

// Simple check: Is there a session file?
if (!file_exists("current_session.txt")) {
    echo json_encode(["status" => "error", "msg" => "No Session Active"]);
    exit;
}

$session_id = file_get_contents("current_session.txt");

// Check Duplicate
$check = $conn->query("SELECT * FROM attendance_log WHERE matric_number='$matric' AND session_id='$session_id'");

if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO attendance_log (session_id, matric_number, timestamp, method) VALUES (?, ?, NOW(), 'FACE')");
    $stmt->bind_param("ss", $session_id, $matric);
    $stmt->execute();
    echo json_encode(["status" => "success", "matric" => $matric]);
} else {
    echo json_encode(["status" => "duplicate"]);
}
?>