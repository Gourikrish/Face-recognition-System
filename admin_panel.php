<?php
session_start();

// --- SECURITY CHECK: ONLY ADMINS ALLOWED ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$message = '';
$folderPath = 'personsdata';

// Ensure directory exists
if (!is_dir($folderPath)) {
    mkdir($folderPath, 0777, true);
}

// --- HANDLE POST ACTIONS (ADD, RENAME, REPLACE) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // 1. ADD NEW FACE
    if ($_POST['action'] === 'add' && isset($_FILES['person_image'])) {
        $raw_name = trim($_POST['person_name']);
        $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $raw_name); 
        $file = $_FILES['person_image'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_ext, $allowed_exts) && $file['error'] === 0) {
            $target = $folderPath . '/' . $safe_name . '.' . $file_ext;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $message = "<div class='alert success'>✅ Added <b>$safe_name</b> to the database!</div>";
            } else {
                $message = "<div class='alert error'>❌ Error saving file.</div>";
            }
        } else {
            $message = "<div class='alert error'>❌ Invalid file type or upload error.</div>";
        }
    }

    // 2. RENAME PERSON
    if ($_POST['action'] === 'rename') {
        $old_name = basename($_POST['old_name']); // basename prevents directory traversal hacks
        $new_raw = trim($_POST['new_name']);
        $safe_new_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $new_raw); 

        // Find the old file to get its extension
        $existing_files = glob($folderPath . '/' . $old_name . '.*');
        if (!empty($existing_files) && $safe_new_name !== '') {
            $old_file_path = $existing_files[0];
            $ext = pathinfo($old_file_path, PATHINFO_EXTENSION);
            $new_file_path = $folderPath . '/' . $safe_new_name . '.' . $ext;
            
            if (!file_exists($new_file_path)) {
                if (rename($old_file_path, $new_file_path)) {
                    $message = "<div class='alert success'>✅ Successfully renamed to <b>$safe_new_name</b>!</div>";
                } else {
                    $message = "<div class='alert error'>❌ Failed to rename file.</div>";
                }
            } else {
                $message = "<div class='alert error'>❌ A person with that name already exists!</div>";
            }
        }
    }

    // 3. REPLACE IMAGE (EDIT)
    if ($_POST['action'] === 'replace' && isset($_FILES['new_image'])) {
        $target_name = basename($_POST['target_name']);
        $file = $_FILES['new_image'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_ext, $allowed_exts) && $file['error'] === 0) {
            // Delete the old image file(s) for this person first
            $existing_files = glob($folderPath . '/' . $target_name . '.*');
            foreach ($existing_files as $old_file) {
                unlink($old_file);
            }
            
            // Save the new image
            $new_target = $folderPath . '/' . $target_name . '.' . $file_ext;
            if (move_uploaded_file($file['tmp_name'], $new_target)) {
                $message = "<div class='alert success'>✅ Successfully updated image for <b>$target_name</b>!</div>";
            }
        } else {
            $message = "<div class='alert error'>❌ Invalid file type.</div>";
        }
    }
}

// --- FETCH ALL SAVED FACES ---
$saved_faces = [];
$files = scandir($folderPath);
$allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
foreach ($files as $file) {
    if ($file !== '.' && $file !== '..') {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_exts)) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $saved_faces[] = [
                'name' => $name,
                'file' => $file,
                'path' => $folderPath . '/' . $file
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel | Database Manager</title>
    <style>
        :root { --primary: #ff9a9e; --secondary: #fecfef; --bg: #fff0f5; --panel: #ffffff; --text: #5a4f63; --admin-gold: #ffd700; }
        body { background: linear-gradient(135deg, var(--bg) 0%, var(--secondary) 100%); color: var(--text); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; min-height: 100vh; display: flex; flex-direction: column; }
        
        .header { background: var(--panel); padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.05); z-index: 10; }
        h1 { margin: 0; font-size: 24px; color: #ffb142; text-shadow: 0 2px 4px rgba(0,0,0,0.1);}
        .btn-back { background: var(--secondary); color: var(--text); text-decoration: none; padding: 10px 20px; border-radius: 30px; font-weight: bold; font-size: 14px; }
        
        .layout { display: flex; flex: 1; overflow: hidden; }
        
        /* SIDEBAR */
        .sidebar { width: 250px; background: rgba(255,255,255,0.6); backdrop-filter: blur(10px); padding: 20px; border-right: 1px solid rgba(255,255,255,0.5); }
        .nav-btn { display: block; width: 100%; padding: 15px; margin-bottom: 10px; background: transparent; border: none; text-align: left; font-size: 16px; font-weight: bold; color: var(--text); border-radius: 10px; cursor: pointer; transition: 0.3s; }
        .nav-btn:hover { background: rgba(255, 255, 255, 0.8); }
        .nav-btn.active { background: linear-gradient(to right, #ffd700, #ffb142); color: #000; box-shadow: 0 4px 10px rgba(255, 177, 66, 0.3); }

        /* MAIN CONTENT */
        .content { flex: 1; padding: 30px; overflow-y: auto; }
        .tab-content { display: none; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .card-panel { background: var(--panel); border-radius: 20px; padding: 40px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); max-width: 600px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: var(--text); }
        input[type="text"] { width: 100%; padding: 12px; border: 2px solid var(--secondary); border-radius: 10px; font-size: 16px; outline: none; box-sizing: border-box; }
        input[type="text"]:focus { border-color: var(--primary); }
        input[type="file"] { width: 100%; padding: 10px; background: #fafafa; border: 2px dashed var(--secondary); border-radius: 10px; cursor: pointer; }
        
        .btn-submit { width: 100%; background: linear-gradient(to right, #ffd700, #ffb142); color: #000; border: none; padding: 12px; border-radius: 10px; font-weight: bold; font-size: 15px; cursor: pointer; transition: 0.2s; margin-top: 10px;}
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255, 177, 66, 0.4); }

        /* DATABASE GRID */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .db-card { background: var(--panel); border-radius: 15px; padding: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; }
        .db-card img { width: 100%; height: 180px; object-fit: cover; border-radius: 10px; margin-bottom: 10px; border: 2px solid var(--secondary); }
        .db-name { font-weight: bold; font-size: 18px; margin-bottom: 15px; word-break: break-all; }
        
        .action-btns { display: flex; gap: 10px; justify-content: center; }
        .btn-small { flex: 1; padding: 8px; border: none; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; transition: 0.2s; color: white;}
        .btn-rename { background: #3b82f6; }
        .btn-replace { background: #10b981; }
        .btn-small:hover { filter: brightness(1.1); transform: scale(1.05); }

        /* HIDDEN FORMS ON CARDS */
        .hidden-form { display: none; margin-top: 15px; text-align: left; background: #fafafa; padding: 10px; border-radius: 8px; border: 1px solid #eee; }
        .hidden-form.active { display: block; animation: fadeIn 0.2s; }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: bold; max-width: 600px; }
        .alert.success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert.error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
    </style>
</head>
<body>

<div class="header">
    <h1>👑 Admin Database Manager</h1>
    <a href="dashboard.php" class="btn-back">⬅️ Back to Dashboard</a>
</div>

<div class="layout">
    <div class="sidebar">
        <button class="nav-btn active" onclick="switchTab('tab-manage', this)">📂 Manage Database</button>
        <button class="nav-btn" onclick="switchTab('tab-add', this)">➕ Add New Face</button>
    </div>

    <div class="content">
        <?= $message ?>

        <div id="tab-manage" class="tab-content active">
            <h2 style="margin-top:0; border-bottom: 2px solid var(--secondary); padding-bottom: 10px;">Saved Subjects (<?= count($saved_faces) ?>)</h2>
            
            <?php if (count($saved_faces) === 0): ?>
                <p style="color: #888;">No faces in database yet. Go to 'Add New Face'.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($saved_faces as $face): ?>
                        <div class="db-card">
                            <img src="<?= $face['path'] ?>?t=<?= time() ?>" alt="<?= $face['name'] ?>">
                            <div class="db-name"><?= $face['name'] ?></div>
                            
                            <div class="action-btns">
                                <button class="btn-small btn-rename" onclick="toggleForm('rename-<?= $face['name'] ?>')">✏️ Rename</button>
                                <button class="btn-small btn-replace" onclick="toggleForm('replace-<?= $face['name'] ?>')">🖼️ Replace</button>
                            </div>

                            <div id="rename-<?= $face['name'] ?>" class="hidden-form">
                                <form method="POST">
                                    <input type="hidden" name="action" value="rename">
                                    <input type="hidden" name="old_name" value="<?= $face['name'] ?>">
                                    <input type="text" name="new_name" placeholder="New Name..." required style="padding: 8px; font-size: 13px; margin-bottom: 5px;">
                                    <button type="submit" class="btn-submit" style="padding: 8px; font-size: 13px;">Save Name</button>
                                </form>
                            </div>

                            <div id="replace-<?= $face['name'] ?>" class="hidden-form">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="replace">
                                    <input type="hidden" name="target_name" value="<?= $face['name'] ?>">
                                    <input type="file" name="new_image" accept="image/*" required style="padding: 5px; font-size: 12px; margin-bottom: 5px;">
                                    <button type="submit" class="btn-submit" style="padding: 8px; font-size: 13px;">Upload New Image</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="tab-add" class="tab-content">
            <div class="card-panel">
                <h2 style="margin-top:0; border-bottom: 2px solid var(--secondary); padding-bottom: 10px;">Add New Subject</h2>
                <p style="font-size: 14px; color: #888; margin-bottom: 25px;">Upload a clear photo. The AI will use this name when a match is found.</p>

                <form action="admin_panel.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="form-group">
                        <label>Subject Name (File Name)</label>
                        <input type="text" name="person_name" placeholder="e.g. John Doe" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Upload Photo</label>
                        <input type="file" name="person_image" accept="image/jpeg, image/png, image/webp" required>
                    </div>
                    
                    <button type="submit" class="btn-submit">➕ Save to Database</button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    // Handles switching between Sidebar tabs
    function switchTab(tabId, btnElement) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
        document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById(tabId).classList.add('active');
        btnElement.classList.add('active');
    }

    // Handles expanding the Rename and Replace menus inside the cards
    function toggleForm(formId) {
        // Close all other open forms first
        document.querySelectorAll('.hidden-form').forEach(form => {
            if(form.id !== formId) form.classList.remove('active');
        });
        
        // Toggle the clicked one
        const form = document.getElementById(formId);
        form.classList.toggle('active');
    }
</script>

</body>
</html>