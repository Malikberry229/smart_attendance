<?php
require('fpdf.php');
include 'db.php';

// Get Filters
$level_filter = isset($_GET['level']) ? $_GET['level'] : '';
$session_filter = isset($_GET['session']) ? $_GET['session'] : '';

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'Kwara State Polytechnic', 0, 1, 'C');
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 10, 'Official Attendance Report', 0, 1, 'C');
        $this->Line(10, 30, 200, 30);
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

// Report Title Details
$info = "Report Generated: " . date('Y-m-d H:i');
if ($level_filter) $info .= " | Level: $level_filter";
if ($session_filter) $info .= " | Session: $session_filter";

$pdf->Cell(0, 10, $info, 0, 1, 'L');
$pdf->Ln(5);

// Table Header
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(0, 107, 63); // Kwara Green
$pdf->SetTextColor(255);
$pdf->Cell(40, 10, 'Date/Time', 1, 0, 'C', true);
$pdf->Cell(50, 10, 'Full Name', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Matric No', 1, 0, 'C', true);
$pdf->Cell(20, 10, 'Level', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Session', 1, 1, 'C', true);

// Table Body
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0);

// Build Query matches the filter
$sql = "SELECT a.timestamp, s.fullname, a.matric_number, s.level, a.session_id 
        FROM attendance_log a 
        JOIN students s ON a.matric_number = s.matric_number 
        WHERE 1=1";

if ($level_filter) $sql .= " AND s.level = '$level_filter'";
if ($session_filter) $sql .= " AND a.session_id = '$session_filter'";
$sql .= " ORDER BY a.timestamp DESC";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $date = date('d-m H:i', strtotime($row['timestamp']));
        
        $pdf->Cell(40, 10, $date, 1);
        $pdf->Cell(50, 10, substr($row['fullname'], 0, 25), 1); // Limit name length
        $pdf->Cell(40, 10, $row['matric_number'], 1);
        $pdf->Cell(20, 10, $row['level'], 1);
        $pdf->Cell(40, 10, $row['session_id'], 1);
        $pdf->Ln();
    }
} else {
    $pdf->Cell(190, 10, 'No records found for this selection.', 1, 1, 'C');
}

$pdf->Output();
?>