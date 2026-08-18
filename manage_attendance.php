<?php 
include 'db.php'; 

// Delete logic
if (isset($_GET['delete_id'])) {
    $conn->query("DELETE FROM attendance WHERE id = " . intval($_GET['delete_id']));
    header("Location: manage_attendance.php"); exit();
}
// Clear all logic
if (isset($_POST['clear_all'])) { 
    $conn->query("TRUNCATE TABLE attendance"); 
    header("Location: manage_attendance.php"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; display: flex; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: #343a40; height: 100vh; color: white; padding-top: 20px; position: fixed; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; }
        .sidebar a { display: block; padding: 15px 20px; color: #c2c7d0; text-decoration: none; border-bottom: 1px solid #4b545c; }
        .sidebar a:hover { background: #007bff; color: white; }
        .sidebar i { margin-right: 10px; width: 20px; text-align: center; }

        /* Main */
        .main { margin-left: 250px; padding: 30px; width: 100%; }
        
        .container { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        tr:hover { background: #f1f1f1; }

        .btn { padding: 10px 15px; border: none; border-radius: 5px; color: white; cursor: pointer; font-weight: bold; }
        .btn-print { background: #17a2b8; }
        .btn-del { background: #dc3545; }

        /* Print Mode */
        @media print {
            .sidebar, .btn, .no-print { display: none; }
            .main { margin: 0; padding: 0; }
            .container { box-shadow: none; }
            th { color: black; background: #eee; }
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>📷 Smart Attend</h2>
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="scan.php"><i class="fas fa-camera"></i> Start Attendance</a>
        <a href="manage_attendance.php" style="background:#007bff; color:white;"><i class="fas fa-list-alt"></i> Attendance Logs</a>
        <a href="manage_students.php"><i class="fas fa-user-graduate"></i> Manage Students</a>
    </div>

    <div class="main">
        <div class="container">
            <div class="header">
                <h2>📊 Attendance Logs</h2>
                <div class="no-print">
                    <button class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Clear ALL history?');">
                        <button type="submit" name="clear_all" class="btn btn-del"><i class="fas fa-trash"></i> Clear All</button>
                    </form>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Name</th>
                        <th>Matric No</th>
                        <th>Course</th>
                        <th>Time</th>
                        <th>Date</th>
                        <th class="no-print">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM attendance ORDER BY date_time DESC";
                    $res = $conn->query($sql);
                    if($res->num_rows > 0) {
                        $sn = 1;
                        while($row = $res->fetch_assoc()) {
                            $dt = new DateTime($row['date_time']);
                            echo "<tr>
                                <td>".$sn++."</td>
                                <td><strong>".ucfirst($row['name'])."</strong></td>
                                <td>".strtoupper($row['matric_number'])."</td>
                                <td>".$row['course_code']."</td>
                                <td>".$dt->format('h:i A')."</td>
                                <td>".$dt->format('Y-m-d')."</td>
                                <td class='no-print'>
                                    <a href='manage_attendance.php?delete_id=".$row['id']."' style='color:red;' onclick='return confirm(\"Delete?\")'>Delete</a>
                                </td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7' style='text-align:center'>No records found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>