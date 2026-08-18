<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; padding: 20px; }
        h2 { text-align: center; color: #333; }
        table { width: 80%; margin: 0 auto; border-collapse: collapse; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: center; }
        th { background-color: #007BFF; color: white; }
        tr:hover { background-color: #f1f1f1; }
    </style>
</head>
<body>

    <h2>📅 Attendance Log</h2>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Time In</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $conn = new mysqli("localhost", "root", "", "smart_attendance");
            if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

            // Get records ordered by latest time
            $sql = "SELECT * FROM attendance ORDER BY date_time DESC";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Split the timestamp into Date and Time
                    $dt = new DateTime($row['date_time']);
                    $date = $dt->format('Y-m-d');
                    $time = $dt->format('h:i:s A');

                    echo "<tr>
                            <td>" . $row["id"] . "</td>
                            <td><strong>" . strtoupper($row["name"]) . "</strong></td>
                            <td>" . $time . "</td>
                            <td>" . $date . "</td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='4'>No attendance marked yet.</td></tr>";
            }
            $conn->close();
            ?>
        </tbody>
    </table>

</body>
</html>