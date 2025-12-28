<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config/db.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS | Portal Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --secondary: #4f46e5;
            --dark: #020617;
            --glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.1);
        }

        * { box-sizing: border-box; }

        body { 
            margin: 0; 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--dark); 
            color: white; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
            position: relative;
        }

        /* --- DESKTOP BACKGROUND ANIMATIONS --- */
        body::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            clip-path: polygon(0 0, 100% 0, 0% 100%);
            -webkit-clip-path: polygon(0 0, 100% 0, 0% 100%);
            opacity: 0.15;
            z-index: -1;
            animation: slideFromLeft 1.2s ease-out forwards;
        }

        body::after {
            content: "";
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.05);
            clip-path: polygon(100% 0, 100% 100%, 0% 100%);
            -webkit-clip-path: polygon(100% 0, 100% 100%, 0% 100%);
            z-index: -2;
            animation: slideFromRight 1.2s ease-out forwards;
        }

        @keyframes slideFromLeft {
            from { opacity: 0; transform: translateX(-20%); }
            to { opacity: 0.15; transform: translateX(0); }
        }

        @keyframes slideFromRight {
            from { opacity: 0; transform: translateX(20%); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* --- LOGIN CARD --- */
        .login-card {
            width: 100%;
            max-width: 450px;
            background: rgba(15, 23, 42, 0.8);
            border-radius: 24px;
            border: 1px solid var(--border);
            padding: 40px;
            box-shadow: 0 40px 100px rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            animation: cardFadeIn 0.8s ease-out 0.4s both;
            z-index: 10;
        }

        @keyframes cardFadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-card h1 { margin: 0 0 8px; font-size: 26px; }
        .login-card h1 span { color: var(--primary); }
        .login-card p { margin: 0 0 24px; font-size: 14px; color: #9ca3af; line-height: 1.5; }

        .login-toggle {
            display: flex; background: rgba(0,0,0,0.3); border-radius: 12px; margin-bottom: 25px; padding: 6px; border: 1px solid var(--border);
        }
        .login-toggle label {
            flex: 1; text-align: center; cursor: pointer; border-radius: 8px; transition: all 0.3s; margin: 0; color: #94a3b8; font-size: 14px;
        }
        .login-toggle input { display: none; }
        .login-toggle span { display: block; padding: 10px; border-radius: 8px; }
        .login-toggle input:checked + span { 
            background: var(--primary); color: white; box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);
        }

        label.field-label { display: block; margin-bottom: 6px; font-size: 13px; color: #cbd5e1; font-weight: 600; }
        input[type="text"], input[type="password"] {
            width: 100%; padding: 12px 14px; border-radius: 10px; border: 1px solid var(--border); background: rgba(15,23,42,0.7); color: white; margin-bottom: 16px; font-size: 14px; transition: all 0.2s;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            outline: none; border-color: var(--primary); box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.4);
        }

        .btn-submit {
            width: 100%; padding: 14px 0; border-radius: 999px; border: none; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px; transition: 0.2s; box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 12px 30px rgba(99, 102, 241, 0.5); }

        .error-box { background: rgba(254, 226, 226, 0.1); color: #f87171; padding: 12px; border-radius: 10px; border: 1px solid rgba(248, 113, 113, 0.2); font-size: 13px; margin-bottom: 20px; }
        .small-link { margin-top: 24px; font-size: 13px; text-align: center; }
        .small-link a { color: var(--primary); text-decoration: none; transition: 0.2s; }
        .small-link a:hover { color: white; }

        /* --- FIXED CONSOLIDATED MOBILE VIEW --- */
        @media (max-width: 768px) {
            body {
                align-items: flex-start;
                padding-top: 40px;
                overflow-y: auto;
            }

            body::before {
                animation: mobileFadeIn 1.5s ease-out forwards;
                opacity: 0.1;
                /* Static clip-path for mobile performance */
            }

            body::after {
                animation: mobileFadeIn 1.5s ease-out forwards;
                opacity: 0.05;
            }

            @keyframes mobileFadeIn {
                from { opacity: 0; transform: scale(1.1); }
                to { opacity: 0.1; transform: scale(1); }
            }

            .login-card {
                padding: 30px 20px;
                width: 100%;
                max-width: 380px;
                margin-bottom: 40px;
            }
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h1><i class="fa fa-graduation-cap"></i> SM<span>S</span></h1>
        <p id="form-description">Sign in as a student to access your academic records.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="error-box"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <form action="auth/login.php" method="POST">
            <div class="login-toggle">
                <label>
                    <input type="radio" name="role" value="student" checked onclick="updateForm('student')">
                    <span>Student</span>
                </label>
                <label>
                    <input type="radio" name="role" value="admin" onclick="updateForm('admin')">
                    <span>Admin</span>
                </label>
            </div>

            <label class="field-label" id="user-label">Student ID Number</label>
            <input type="text" name="user_id" id="user-input" placeholder="00-00-00" 
                   pattern="\d{2}-\d{2}-\d{2}" 
                   title="Format must be 00-00-00" required>

            <label class="field-label">Password</label>
            <input type="password" name="password" placeholder="Enter your password" required>

            <button type="submit" class="btn-submit">
                <i class="fa fa-sign-in-alt"></i> <span id="btn-text">Student Login</span>
            </button>
        </form>

        <div class="small-link">
            <a href="index.php"><i class="fa fa-arrow-left"></i> Back to Homepage</a>
        </div>
    </div>

    <script>
        function updateForm(role) {
            const userLabel = document.getElementById('user-label');
            const userInput = document.getElementById('user-input');
            const btnText = document.getElementById('btn-text');
            const formDesc = document.getElementById('form-description');

            if (role === 'admin') {
                userLabel.innerText = "Admin Username";
                userInput.placeholder = "Enter your username";
                btnText.innerText = "Admin Login";
                formDesc.innerText = "Welcome back, Admin. Please sign in to manage system records.";
                userInput.removeAttribute('pattern');
                userInput.title = "";
            } else {
                userLabel.innerText = "Student ID Number";
                userInput.placeholder = "00-00-00";
                btnText.innerText = "Student Login";
                formDesc.innerText = "Sign in as a student to access your academic records.";
                userInput.setAttribute('pattern', '\\d{2}-\\d{2}-\\d{2}');
                userInput.title = "Format must be 00-00-00";
            }
        }
    </script>
</body>
</html>