<?php
session_start();

// --- YOUR DATABASE CONNECTION ---
$host = '172.232.124.96';
$dbname = 's8796_TEST';
$username = 'u8796_cfFO0UT1xj'; 
$password = 'sDaB0hO8.p8A3^RhKECJq.5t';     

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$message = '';

// Auto-create the table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS nexus_users (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    username VARCHAR(100) UNIQUE, 
    password VARCHAR(255), 
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Automatically add 'role' column if it's missing from an older test
$checkColumn = $conn->query("SHOW COLUMNS FROM nexus_users LIKE 'role'");
if($checkColumn->num_rows == 0) {
    $conn->query("ALTER TABLE nexus_users ADD role VARCHAR(20) DEFAULT 'user'");
}

// AUTO-SEED ADMIN ACCOUNT
$admin_user = 'ADMIN';
$admin_pass = 'ADMIN123';
$admin_role = 'admin';

$stmt_check = $conn->prepare("SELECT id FROM nexus_users WHERE username = ?");
$stmt_check->bind_param("s", $admin_user);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows == 0) {
    $hashed_admin_pass = password_hash($admin_pass, PASSWORD_DEFAULT);
    $stmt_insert = $conn->prepare("INSERT INTO nexus_users (username, password, role) VALUES (?, ?, ?)");
    $stmt_insert->bind_param("sss", $admin_user, $hashed_admin_pass, $admin_role);
    $stmt_insert->execute();
    $stmt_insert->close();
}
$stmt_check->close();

// --- FORM HANDLING LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // REGISTER LOGIC
    if (isset($_POST['action']) && $_POST['action'] == 'register') {
        $user = trim($_POST['username']);
        $pass = $_POST['password'];
        $confirm_pass = $_POST['confirm_password'];

        if ($pass !== $confirm_pass) {
            $message = "<div class='alert error'>Passwords do not match. Try again.</div>";
        } else {
            $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO nexus_users (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $user, $hashed_password);

            if ($stmt->execute()) {
                $message = "<div class='alert success'>Registration successful! Please sign in.</div>";
            } else {
                if ($conn->errno == 1062) {
                    $message = "<div class='alert error'>Username is already taken.</div>";
                } else {
                    $message = "<div class='alert error'>Error: " . $stmt->error . "</div>";
                }
            }
            $stmt->close();
        }
    }

    // LOGIN LOGIC
    if (isset($_POST['action']) && $_POST['action'] == 'login') {
        $user = trim($_POST['username']);
        $pass = $_POST['password'];

        $stmt = $conn->prepare("SELECT id, username, password, role FROM nexus_users WHERE username = ?");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($pass, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['username'];
                $_SESSION['user_role'] = $row['role']; 
                
                header("Location: dashboard.php");
                exit();
            } else {
                $message = "<div class='alert error'>Invalid password.</div>";
            }
        } else {
            $message = "<div class='alert error'>No account found.</div>";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | 🌸 Sparkle Matcher 🌸</title>
    <style>
        :root { 
            --primary: #ff9a9e; 
            --primary-dark: #ff758c;
            --secondary: #fecfef;
            --bg: #fff0f5; 
            --panel: #ffffff; 
            --text: #5a4f63;
        }
        
        body { 
            background: linear-gradient(135deg, var(--bg) 0%, var(--secondary) 100%); 
            color: var(--text); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .auth-card {
            background: var(--panel);
            width: 100%;
            max-width: 400px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(255, 154, 158, 0.2);
            overflow: hidden;
            position: relative;
        }

        h2 { 
            text-align: center; 
            color: var(--primary-dark); 
            margin-top: 0; 
            margin-bottom: 25px;
            font-size: 24px;
        }

        .input-group { margin-bottom: 20px; }
        .input-group label { 
            display: block; 
            font-weight: bold; 
            margin-bottom: 8px; 
            font-size: 14px; 
            color: var(--text);
        }
        .input-group input {
            width: 100%; 
            padding: 12px; 
            border: 2px solid var(--secondary); 
            border-radius: 10px; 
            font-size: 15px; 
            color: var(--text);
            outline: none; 
            box-sizing: border-box; 
            transition: 0.3s;
            background: #fafafa;
        }
        .input-group input:focus { 
            border-color: var(--primary-dark); 
            background: #fff;
        }

        .btn {
            width: 100%;
            background: linear-gradient(to right, #ff758c 0%, #ff7eb3 100%);
            color: white; 
            border: none; 
            border-radius: 30px; 
            padding: 14px; 
            font-size: 16px; 
            font-weight: bold; 
            cursor: pointer; 
            box-shadow: 0 4px 10px rgba(255, 117, 140, 0.3); 
            transition: transform 0.2s;
            margin-top: 10px;
        }
        .btn:hover { transform: scale(1.03); }

        .toggle-link { text-align: center; margin-top: 20px; font-size: 14px; color: var(--text); }
        .toggle-link span { color: var(--primary-dark); cursor: pointer; font-weight: bold; transition: 0.2s; }
        .toggle-link span:hover { text-decoration: underline; }

        /* Form Swap Animations */
        .form-wrapper { display: none; opacity: 0; transform: translateX(50px); transition: all 0.4s ease; }
        .form-wrapper.active { display: block; opacity: 1; transform: translateX(0); }
        .form-wrapper.slide-out { display: block; opacity: 0; transform: translateX(-50px); }

        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; font-weight: bold; }
        .alert.success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert.error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
    </style>
</head>
<body>

    <div class="auth-card">
        <?= $message ?>

        <div id="login-form" class="form-wrapper active">
            <h2>✨ Welcome Back ✨</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Enter username">
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn">Login 🚀</button>
            </form>
            <div class="toggle-link">
                New here? <span onclick="switchForm('register')">Create an Account</span>
            </div>
        </div>

        <div id="register-form" class="form-wrapper">
            <h2>✨ Join Us ✨</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register">
                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Choose a username">
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <div class="input-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn">Register 🎉</button>
            </form>
            <div class="toggle-link">
                Already registered? <span onclick="switchForm('login')">Back to Login</span>
            </div>
        </div>
    </div>

    <script>
        function switchForm(target) {
            const loginForm = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            
            if (target === 'register') {
                loginForm.classList.remove('active');
                loginForm.classList.add('slide-out');
                setTimeout(() => {
                    loginForm.classList.remove('slide-out');
                    registerForm.classList.add('active');
                }, 300);
            } else {
                registerForm.classList.remove('active');
                registerForm.classList.add('slide-out');
                setTimeout(() => {
                    registerForm.classList.remove('slide-out');
                    loginForm.classList.add('active');
                }, 300);
            }
        }
    </script>
</body>
</html>