<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Attendance Scanner</title>
    <style>
        body { margin: 0; padding: 0; width: 100vw; height: 100vh; display: flex; flex-direction: column; align-items: center; background-color: #222; color: white; font-family: sans-serif; }
        
        /* Input Form at the top */
        .course-info {
            background: #333; padding: 15px; border-radius: 8px; margin-top: 20px;
            display: flex; gap: 10px; z-index: 100;
        }
        input { padding: 8px; border-radius: 4px; border: none; }
        button { padding: 8px 15px; cursor: pointer; background: #28a745; color: white; border: none; border-radius: 4px; font-weight: bold; }

        .video-container { position: relative; margin-top: 20px; }
        video { border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
        canvas { position: absolute; top: 0; left: 0; }
    </style>
</head>
<body>

    <div class="course-info">
        <input type="text" id="courseCode" placeholder="Course Code (e.g. COM 112)" required>
        <input type="text" id="courseTitle" placeholder="Course Title (e.g. Java Prog)" required>
        <button onclick="lockCourse()">🔒 Set Course</button>
    </div>
    <p id="statusMsg" style="color: yellow;">Enter course details to start scanning.</p>

    <div class="video-container">
        <video id="video" width="720" height="560" autoplay muted></video>
    </div>

    <script src="js/face-api.min.js"></script>
    <script src="js/script.js"></script>

    <script>
        // Simple logic to ensure course is set before scanning works
        let courseLocked = false;
        function lockCourse() {
            const code = document.getElementById('courseCode').value;
            const title = document.getElementById('courseTitle').value;
            if(code && title) {
                courseLocked = true;
                document.getElementById('courseCode').disabled = true;
                document.getElementById('courseTitle').disabled = true;
                document.getElementById('statusMsg').innerText = "Course Set! Scanning active...";
                document.getElementById('statusMsg').style.color = "#00ff00";
            } else {
                alert("Please enter both Course Code and Title!");
            }
        }
    </script>
</body>
</html>