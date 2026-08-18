const video = document.getElementById('video');
const MODEL_URL = '/smart_attendance/js/models';

// --- VARIABLES ---
let attendanceMarked = false; // Lock to prevent spamming the database

// FORCE CPU (Prevents WebGL crashes on some laptops)
console.log("Setting backend to CPU...");
faceapi.tf.setBackend('cpu');

console.log("Loading models...");

// 1. Load All Models
Promise.all([
  faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
  faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
  faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
  faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_URL)
]).then(startApp).catch(err => console.error("Model Loading Failed:", err));


// 2. Main Application
async function startApp() {
  console.log("Models Loaded. Fetching student list...");

  // --- FETCH LABELS DYNAMICALLY FROM PHP ---
  let labels = [];
  try {
      const response = await fetch('get_labels.php');
      labels = await response.json();
      console.log("Found students:", labels);
      
      if (labels.length === 0) {
          console.warn("No students found in 'labeled_images'. Please register a student first.");
          return; // Stop if no folders exist
      }
  } catch (error) {
      console.error("Could not fetch student labels!", error);
      return;
  }
  
  // A. Load Reference Images using the fetched labels
  let labeledFaceDescriptors;
  try {
    labeledFaceDescriptors = await loadLabeledImages(labels);
    console.log("Reference photos processed successfully.");
  } catch (error) {
    console.error("Error processing reference photos.", error);
    return;
  }
  
  // B. Create Matcher (0.6 is the strictness threshold)
  const faceMatcher = new faceapi.FaceMatcher(labeledFaceDescriptors, 0.6);
  
  console.log("Starting Camera...");
  
  // C. Start Webcam
  navigator.mediaDevices.getUserMedia({ video: {} })
    .then(stream => { video.srcObject = stream; })
    .catch(err => console.error("Camera Error:", err));

  // D. Start Detection Loop
  video.addEventListener('play', () => {
    const canvas = faceapi.createCanvasFromMedia(video);
    
    // Target the camera-box correctly based on scan.php design
    const container = document.querySelector('.camera-box'); 
    if (container) {
        container.append(canvas);
    } else {
        console.error("Error: .camera-box not found in HTML");
        return;
    }
    
    const displaySize = { width: video.videoWidth, height: video.videoHeight };
    faceapi.matchDimensions(canvas, displaySize);

    setInterval(async () => {
      const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320 }))
        .withFaceLandmarks()
        .withFaceDescriptors();

      const resizedDetections = faceapi.resizeResults(detections, displaySize);
      canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);

      const results = resizedDetections.map(d => faceMatcher.findBestMatch(d.descriptor));

      results.forEach((result, i) => {
        const box = resizedDetections[i].detection.box;
        const fullLabel = result.toString().split(" (")[0]; 

        const drawBox = new faceapi.draw.DrawBox(box, { label: result.toString() });
        drawBox.draw(canvas);

        // If a face is recognized, course is locked, and we aren't already processing one
        if (fullLabel !== "unknown" && !attendanceMarked) {
             if (typeof courseLocked !== 'undefined' && courseLocked === true) {
                 markAttendance(fullLabel);
             }
        }
      });

    }, 1000);
  });
}


// 3. Send Data to PHP Server
function markAttendance(labelString) {
    // Split "Name__Matric" into parts
    const parts = labelString.split('__');
    const name = parts[0]; 
    const matric = parts[1] || "Unknown"; 

    // Get Course and Department Info from HTML Inputs
    const courseDept = document.getElementById('courseDept').value;
    const courseCode = document.getElementById('courseCode').value;
    const courseTitle = document.getElementById('courseTitle').value;

    // Lock to prevent firing 50 times a second
    attendanceMarked = true; 
    
    fetch('insert.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            name: name,
            matric: matric,
            course_code: courseCode,
            course_title: courseTitle,
            department: courseDept // Included the new department dropdown data
        })
    })
    .then(response => response.text())
    .then(data => {
        console.log("Server:", data);
        if(data.trim() === "Success") {
            alert(`✅ Attendance Marked!\n\nStudent: ${name}\nDept: ${courseDept}\nCourse: ${courseCode}`);
        } else if (data.includes("Already Marked")) {
            alert(`⚠️ ${name} is already marked present for ${courseCode} today.`);
        }
        
        // Unlock after 3 seconds so the NEXT student in line can be scanned
        setTimeout(() => { 
            attendanceMarked = false; 
        }, 3000);
    })
    .catch(error => { 
        console.error("Fetch Error:", error);
        // Unlock so we can try again on network failure
        attendanceMarked = false; 
    });
}


// 4. Load Reference Images Function
function loadLabeledImages(labels) {
  return Promise.all(
    labels.map(async label => {
      const descriptions = [];
      for (let i = 1; i <= 2; i++) {
        // Encode URI Component handles spaces in names safely
        const imgPath = `/smart_attendance/labeled_images/${encodeURIComponent(label)}/${i}.jpg`;
        console.log(`Scanning ${imgPath}...`);
        
        try {
            const img = await faceapi.fetchImage(imgPath);
            const detections = await faceapi.detectSingleFace(img).withFaceLandmarks().withFaceDescriptor();
            if(detections) {
                descriptions.push(detections.descriptor);
            }
        } catch (err) {
            console.error(`Could not load ${imgPath}. Does the file exist?`);
        }
      }
      return new faceapi.LabeledFaceDescriptors(label, descriptions);
    })
  );
}