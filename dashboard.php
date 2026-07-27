<?php
session_start();

// --- SECURITY CHECK ---
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// --- LOGOUT LOGIC ---
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit();
}

// --- BULLETPROOF DATABASE FOLDER SCANNER ---
$dbData = [];
$folderPath = 'personsdata';

// Safely check if the folder exists and scan it
if (is_dir($folderPath)) {
    $files = scandir($folderPath);
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    
    foreach ($files as $file) {
        // Skip system dots
        if ($file !== '.' && $file !== '..') {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            // Check if it's an image
            if (in_array($ext, $allowed_exts)) {
                $name = pathinfo($file, PATHINFO_FILENAME); 
                $dbData[] = ['name' => $name, 'path' => $folderPath . '/' . $file];
            }
        }
    }
}

// Convert data to JSON for the JavaScript AI
$dbDataJson = json_encode($dbData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | 🌸 Sparkle Matcher 🌸</title>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <style>
        :root { --primary: #ff9a9e; --secondary: #fecfef; --bg: #fff0f5; --panel: #ffffff; --text: #5a4f63; }
        body { background: linear-gradient(135deg, var(--bg) 0%, var(--secondary) 100%); color: var(--text); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 30px; min-height: 100vh; }
        .header { background: var(--panel); border-radius: 20px; padding: 20px 30px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 20px rgba(0,0,0,0.15); }
        h1 { margin: 0; font-size: 24px; color: #ff758c; }
        .user-info { margin-top: 5px; font-weight: bold; font-size: 14px; color: var(--text); }
        .role-badge { background: var(--secondary); padding: 2px 8px; border-radius: 10px; font-size: 11px; color: var(--text); text-transform: uppercase; }
        
        .container { display: grid; grid-template-columns: 1fr 350px; gap: 25px; }
        .viewport { background: var(--panel); border-radius: 20px; padding: 30px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); text-align: center; }
        .log-unit { background: var(--panel); border-radius: 20px; padding: 20px; height: 600px; overflow-y: auto; font-size: 13px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        
        .frame { position: relative; border: 4px dashed var(--secondary); border-radius: 15px; display: inline-block; background: #fafafa; overflow: hidden; margin-top: 20px; min-height: 200px; min-width: 200px; }
        canvas { position: absolute; top: 0; left: 0; pointer-events: none; }
        
        .btn-reset { background: linear-gradient(to right, #ff758c 0%, #ff7eb3 100%); color: white; border: none; border-radius: 30px; padding: 10px 20px; cursor: pointer; font-weight: bold; box-shadow: 0 4px 10px rgba(255, 117, 140, 0.3); transition: transform 0.2s; text-decoration: none; display: inline-block; font-size: 13px; }
        .btn-reset:hover { transform: scale(1.05); }
        .btn-logout { background: linear-gradient(to right, #ff4757, #ff6b81); box-shadow: 0 4px 10px rgba(255, 71, 87, 0.3); }
        .btn-admin { background: linear-gradient(to right, #ffd700, #ffb142); box-shadow: 0 4px 10px rgba(255, 177, 66, 0.3); color: #000; }

        .log-line { border-left: 4px solid var(--primary); background: var(--bg); border-radius: 0 10px 10px 0; padding: 8px 12px; margin-bottom: 10px; color: var(--text); }
        .log-line.match { background: #e8f5e9; border-left-color: #66bb6a; font-weight: bold; }
        .log-line.search { background: #fff8e1; border-left-color: #ffc107; font-style: italic; }
        .log-line.error { background: #ffebee; border-left-color: #ef5350; color: #c62828;}
        
        input[type="file"] { margin-top: 8px; font-size: 14px; }
        hr { border: none; height: 2px; background: var(--secondary); margin: 25px 0; }
        
        .pulse { animation: pulse-animation 1s infinite; }
        @keyframes pulse-animation { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h1>✨ Sparkle Matcher v2.0 ✨</h1>
        <div class="user-info">
            👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?> 
            <span class="role-badge"><?php echo htmlspecialchars($_SESSION['user_role'] ?? 'user'); ?></span>
        </div>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="admin_panel.php" class="btn-reset btn-admin">👑 Admin Panel</a>
        <?php endif; ?>
        <button class="btn-reset" onclick="location.reload()">Start Over 🔄</button>
        <a href="dashboard.php?action=logout" class="btn-reset btn-logout">Logout 🚪</a>
    </div>
</div>

<div class="container">
    <div class="viewport">
        <div id="status" style="font-weight: bold; color: #ff758c; font-size: 18px;">[ Status: Waking up the AI... 😴 ]</div>
        <hr>
        
        <div style="background: var(--bg); padding: 20px; border-radius: 15px; display: inline-block;">
            <label style="font-weight: bold; font-size: 16px;">📸 Upload Target Photo</label><br>
            <span style="font-size: 12px; color: #888;">AI will research the 'personsdata' folder for a match.</span><br>
            <input type="file" id="tIn" accept="image/*" disabled style="margin-top: 15px;">
        </div>

        <div>
            <div class="frame" id="eCont">
                <span id="placeholder" style="display: inline-block; padding: 50px; color: #aaa;">Awaiting photo...</span>
                <img id="tImg" style="display:none; max-width: 600px; border-radius: 10px;">
            </div>
        </div>
    </div>

    <div class="log-unit">
        <h3 style="border-bottom: 2px solid var(--secondary); padding-bottom: 10px; margin-top: 0;">📝 Activity Diary</h3>
        <div id="logBody"></div>
    </div>
</div>

<script>
    const dbData = <?php echo $dbDataJson; ?>;
    let labeledFaceDescriptors = [];

    const logBody = document.getElementById('logBody');
    const addLog = (msg, type = 'normal') => {
        const line = document.createElement('div');
        line.className = `log-line ${type}`;
        line.innerText = `[${new Date().toLocaleTimeString()}] ${msg}`;
        logBody.prepend(line);
    };

    addLog("Initializing friendly UI... 🌸");

    async function init() {
        const URL = 'https://justadudewhohacks.github.io/face-api.js/models';
        try {
            await Promise.all([
                faceapi.nets.ssdMobilenetv1.loadFromUri(URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(URL)
            ]);
            
            if(dbData.length === 0) {
                document.getElementById('status').innerText = "⚠️ No images found in database!";
                addLog("Please use the Admin Panel to upload some faces first.", 'error');
                return;
            }

            addLog(`Found ${dbData.length} files in database folder. Learning faces... 🧠`);
            
            for (let i = 0; i < dbData.length; i++) {
                try {
                    const img = await faceapi.fetchImage(dbData[i].path);
                    const detection = await faceapi.detectSingleFace(img).withFaceLandmarks().withFaceDescriptor();
                    if (detection) {
                        labeledFaceDescriptors.push(new faceapi.LabeledFaceDescriptors(dbData[i].name, [detection.descriptor]));
                        addLog(`Learned face for: ${dbData[i].name}`, 'success');
                    }
                } catch (e) {
                    console.warn(`Could not load ${dbData[i].path}`);
                }
            }

            if (labeledFaceDescriptors.length > 0) {
                window.matcher = new faceapi.FaceMatcher(labeledFaceDescriptors, 0.55);
                document.getElementById('status').innerText = "✨ Status: Ready to Search! ✨";
                document.getElementById('tIn').disabled = false;
            } else {
                document.getElementById('status').innerText = "⚠️ Failed to learn any faces.";
            }

        } catch(e) { addLog("Oops! Trouble loading the AI models. Are you connected to the internet?", 'error'); }
    }

    const sleep = ms => new Promise(r => setTimeout(r, ms));

    document.getElementById('tIn').onchange = async (e) => {
        const file = e.target.files[0];
        if(!file) return;

        const img = document.getElementById('tImg');
        document.getElementById('placeholder').style.display = 'none';
        
        const oldCanvas = document.querySelector('canvas');
        if(oldCanvas) oldCanvas.remove();

        img.onload = async () => {
            document.getElementById('tIn').disabled = true; 
            
            document.getElementById('status').innerText = "🔍 Researching database...";
            document.getElementById('status').className = "pulse";
            addLog("Target photo uploaded. Analyzing face... 👀");
            
            const detections = await faceapi.detectAllFaces(img).withFaceLandmarks().withFaceDescriptors();

            if (detections.length === 0) {
                addLog("Uh oh! I couldn't find a face in that picture. 🙈", 'error');
                document.getElementById('status').innerText = "✨ Status: Ready to Search! ✨";
                document.getElementById('status').className = "";
                document.getElementById('tIn').disabled = false;
                return;
            }

            addLog("Face detected! Accessing database directory...", 'search');
            await sleep(1000);
            addLog(`Cross-referencing against ${dbData.length} saved profiles...`, 'search');
            await sleep(1500);

            const canvas = faceapi.createCanvasFromMedia(img);
            document.getElementById('eCont').append(canvas);
            faceapi.matchDimensions(canvas, {width: img.width, height: img.height});
            const resized = faceapi.resizeResults(detections, {width: img.width, height: img.height});

            let matchCount = 0;

            resized.forEach(det => {
                const match = window.matcher.findBestMatch(det.descriptor);
                if(match.label !== 'unknown') {
                    matchCount++;
                    addLog(`🎉 MATCH FOUND! Identified as: ${match.label.toUpperCase()} 🎉`, 'match');
                    new faceapi.draw.DrawBox(det.detection.box, {label: `✨ ${match.label.toUpperCase()}`, boxColor: "#ff7eb3"}).draw(canvas);
                } else {
                    new faceapi.draw.DrawBox(det.detection.box, {label: "UNKNOWN", boxColor: "#aaa"}).draw(canvas);
                }
            });

            if(matchCount === 0) {
                addLog("No matches found in the database. 😔", 'error');
            }

            document.getElementById('status').innerText = "✨ Status: Ready to Search! ✨";
            document.getElementById('status').className = "";
            document.getElementById('tIn').disabled = false;
        };

        img.src = window.URL.createObjectURL(file);
        img.style.display = 'block';
    };

    init();
</script>
</body>
</html>