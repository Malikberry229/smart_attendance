<?php
// web_scan.php
session_start();

// --- 1. SESSION CHECK ---
// Ensure a class session is actually running.
if (!file_exists("current_session.txt")) {
    die("
        <div style='display:flex; justify-content:center; align-items:center; height:100vh; background:#111; color:white; font-family:sans-serif; flex-direction:column;'>
            <h1 style='color:#ff5252; font-size:50px;'>⛔</h1>
            <h2>No Active Class Session</h2>
            <p>Please go back to the dashboard and start a class first.</p>
            <a href='dashboard.php' style='color:#4caf50; text-decoration:none; font-size:20px; border:1px solid #4caf50; padding:10px 20px; border-radius:5px;'>Return to Dashboard</a>
        </div>
    ");
}

$active_session = file_get_contents("current_session.txt");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Live Attendance Scanner</title>
    <style>
        /* --- CSS STYLING --- */
        body { margin: 0; padding: 0; background-color: #121212; color: #ffffff; font-family: 'Segoe UI', sans-serif; display: flex; flex-direction: column; align-items: center; min-height: 100vh; }
        
        .header { width: 100%; background: linear-gradient(90deg, #004d40, #00695c); padding: 20px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.5); }
        .header h1 { margin: 0; font-size: 24px; letter-spacing: 1px; }
        .session-badge { background: #00e676; color: #000; padding: 5px 15px; border-radius: 20px; font-size: 14px; font-weight: bold; margin-left: 10px; vertical-align: middle; }

        .scanner-wrapper { position: relative; margin-top: 30px; width: 720px; height: 560px; background: #000; border: 5px solid #333; border-radius: 15px; overflow: hidden; box-shadow: 0 0 30px rgba(0, 230, 118, 0.1); }
        
        video { position: absolute; top: 0; left: 0; width: 720px; height: 560px; object-fit: cover; transform: scaleX(-1); }
        canvas { position: absolute; top: 0; left: 0; }

        #status-bar { margin-top: 20px; font-size: 20px; font-weight: bold; color: #ffd600; text-transform: uppercase; letter-spacing: 1px; }

        .log-container { width: 720px; background: #1e1e1e; border: 1px solid #333; border-radius: 8px; margin-top: 20px; padding: 15px; height: 150px; overflow-y: auto; font-family: 'Courier New', monospace; font-size: 13px; box-shadow: inset 0 0 10px rgba(0,0,0,0.5); }
        .log-entry { margin-bottom: 5px; border-bottom: 1px solid #333; padding-bottom: 2px; }

        .btn-stop { margin-top: 20px; margin-bottom: 40px; padding: 15px 40px; background: #d32f2f; color: white; text-decoration: none; font-size: 18px; font-weight: bold; border-radius: 50px; transition: background 0.3s; box-shadow: 0 5px 15px rgba(211, 47, 47, 0.4); }
        .btn-stop:hover { background: #b71c1c; transform: translateY(-2px); }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #1e1e1e; }
        ::-webkit-scrollbar-thumb { background: #555; border-radius: 4px; }
    </style>
    
    <script defer src="js/face-api.min.js"></script>
</head>
<body>

    <div class="header">
        <h1>Kwara Poly Attendance <span class="session-badge"><?php echo $active_session; ?></span></h1>
    </div>

    <div id="status-bar">⏳ System Initializing...</div>

    <div class="scanner-wrapper">
        <video id="video" width="720" height="560" autoplay muted></video>
    </div>

    <div class="log-container" id="logs">
        <div class="log-entry" style="color:#888;">> Interface loaded. Waiting for camera access...</div>
    </div>

    <a href="dashboard.php" class="btn-stop">⏹ End Attendance Session</a>

<script>
    // --- CONFIGURATION ---
    const video = document.getElementById('video');
    const status = document.getElementById('status-bar');
    const logBox = document.getElementById('logs');
    
    // ✅ OFFLINE PATH: Looks in your local folder
    // Ensure C:\xampp\htdocs\kwara_attendance_updated\js\models exists!
    const MODEL_PATH = 'js/models'; 

    let labeledFaceDescriptors = [];
    let faceMatcher;
    let isProcessing = false;

    // --- HELPER: Add Log Message ---
    function addLog(msg, color = 'white') {
        const div = document.createElement('div');
        div.className = 'log-entry';
        div.style.color = color;
        div.innerText = `> ${msg}`;
        logBox.insertBefore(div, logBox.firstChild);
    }

    // --- STEP 1: LOAD AI MODELS (OFFLINE) ---
    Promise.all([
        faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_PATH),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_PATH),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_PATH)
    ]).then(startSystem).catch(err => {
        console.error(err);
        status.innerText = "❌ Model Load Error";
        addLog("Error: Could not load AI models from 'js/models'.", "red");
        addLog("Check if shard files are missing.", "orange");
    });

    // --- STEP 2: START WEBCAM ---
    async function startSystem() {
        status.innerText = "🚀 Requesting Camera...";
        
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: {} });
            video.srcObject = stream;
        } catch (err) {
            status.innerText = "❌ Camera Blocked";
            addLog("Error: " + err, "red");
            addLog("Please allow camera permissions.", "orange");
            return;
        }

        status.innerText = "📚 Loading Database...";
        labeledFaceDescriptors = await loadLabeledImages();
        
        if (labeledFaceDescriptors.length > 0) {
            faceMatcher = new faceapi.FaceMatcher(labeledFaceDescriptors, 0.55);
            
            status.innerText = "✅ SYSTEM ACTIVE: SCANNING";
            status.style.color = "#00e676";
            addLog("System Ready. Waiting for students...", "#00e676");
            
            startScanning();
        } else {
            status.innerText = "⚠️ Database Empty";
            addLog("No registered students found.", "orange");
        }
    }

    // --- STEP 3: FETCH STUDENTS FROM PHP ---
    async function loadLabeledImages() {
        try {
            const response = await fetch('api_students.php');
            const students = await response.json();
            
            return Promise.all(
                students.map(async student => {
                    try {
                        const img = await faceapi.fetchImage(student.image);
                        const detections = await faceapi.detectSingleFace(img).withFaceLandmarks().withFaceDescriptor();
                        
                        if (detections) {
                            return new faceapi.LabeledFaceDescriptors(student.matric, [detections.descriptor]);
                        }
                    } catch(e) {
                        console.log("Error loading student: " + student.matric);
                    }
                })
            ).then(results => results.filter(item => item !== undefined));
            
        } catch (error) {
            addLog("API Error: Could not connect to database.", "red");
            return [];
        }
    }

    // --- STEP 4: SCANNING LOOP ---
    function startScanning() {
        const container = document.querySelector('.scanner-wrapper');
        const canvas = faceapi.createCanvasFromMedia(video);
        container.append(canvas);
        
        const displaySize = { width: 720, height: 560 };
        faceapi.matchDimensions(canvas, displaySize);

        setInterval(async () => {
            if (isProcessing) return; 

            const detections = await faceapi.detectAllFaces(video).withFaceLandmarks().withFaceDescriptors();
            const resizedDetections = faceapi.resizeResults(detections, displaySize);
            
            canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);

            const results = resizedDetections.map(d => faceMatcher.findBestMatch(d.descriptor));

            results.forEach((result, i) => {
                const box = resizedDetections[i].detection.box;
                const isUnknown = result.label === 'unknown';
                const boxColor = isUnknown ? 'red' : '#00e676';

                const drawBox = new faceapi.draw.DrawBox(box, { label: result.toString(), boxColor: boxColor });
                drawBox.draw(canvas);

                if (!isUnknown) {
                    markAttendance(result.label);
                }
            });
        }, 200);
    }

    // --- STEP 5: MARK ATTENDANCE ---
    let lastMarkedMatric = "";
    
    function markAttendance(matric) {
        if (lastMarkedMatric === matric) return;

        isProcessing = true; 

        fetch('api_mark.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ matric: matric })
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                addLog("✅ ATTENDANCE MARKED: " + data.matric, '#00e676');
                lastMarkedMatric = data.matric;
                setTimeout(() => { lastMarkedMatric = ""; }, 5000); 
            }
        })
        .finally(() => {
            isProcessing = false;
        });
    }
</script>

</body>
</html>