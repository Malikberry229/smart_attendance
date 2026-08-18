<?php
session_start();
include 'db.php';

$error = "";

if (isset($_POST['login'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // 1. Check if user exists
    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // 2. Verify Password
        if (password_verify($password, $row['password'])) {
            // Set Session Variables
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['fullname'] = $row['fullname'];

            // 3. LOG THE ACTIVITY (New Feature)
            $log_user = $row['username'];
            $log_action = "Login";
            $log_details = "User logged in successfully from IP: " . $_SERVER['REMOTE_ADDR'];
            $log_ip = $_SERVER['REMOTE_ADDR'];

            // Save to database
            $log_sql = "INSERT INTO activity_logs (username, action, details, ip_address) 
                        VALUES ('$log_user', '$log_action', '$log_details', '$log_ip')";
            $conn->query($log_sql);

            // 4. Redirect based on Role
            if ($row['role'] == 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();

        } else {
            $error = "Invalid Password. Please try again.";
        }
    } else {
        $error = "User not found. Please check your username.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kwara Poly Portal - Secure Login</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Local override for login specific layout */
        body.login-body {
            background: linear-gradient(135deg, #006b3f 0%, #004d2c 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            width: 100%;
            max-width: 380px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            text-align: center;
            border-top: 5px solid #fdb913; /* Kwara Gold */
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 20px 0;
            display: inline-block;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        label {
            display: block;
            text-align: left;
            font-weight: bold;
            color: #555;
            font-size: 14px;
        }
    </style>
</head>
<body class="login-body">

    <div class="login-box">
        <div style="width: 80px; height: 80px; background: white; border-radius: 50%; margin: 0 auto 15px auto; display: flex; align-items: center; justify-content: center; border: 2px solid #fdb913;">
            <span style="color: #006b3f; font-weight: bold; font-size: 24px;">KP</span>
        </div>

        <h2 style="color:#006b3f; margin:0;">KWARA STATE POLY</h2>
        <p style="color:#777; font-size:13px; margin-top:5px;">Smart Attendance System</p>
        
        <?php if($error): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; font-size: 14px; margin-bottom: 15px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Enter ID">
            
            <label>Password</label>
            <input type="password" name="password" required placeholder="Enter Password">

            <button type="submit" name="login" class="btn-kp" style="width:100%; padding:12px; font-size:16px;">SECURE LOGIN</button>
        </form>

        <p style="margin-top:25px; font-size:12px; color:#aaa;">
            &copy; <?php echo date("Y"); ?> Kwara Poly RASAK MALIK.O SWD Dept.<br>
            Restricted Access Only
        </p>
    </div>

</body>
</html>