<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config/db.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduStream | Student Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --secondary: #4f46e5;
            --dark: #0f172a;
            --glass: rgba(255, 255, 255, 0.05);
            --border: rgba(255, 255, 255, 0.1);
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; scroll-behavior: smooth; margin: 0; padding: 0; }
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-color: var(--dark); 
            color: white; 
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* --- HIGH VISIBILITY TRIANGLE ANIMATION --- */
        .bg-animation {
            position: fixed;
            inset: 0;
            z-index: -1; 
            overflow: hidden;
            pointer-events: none;
        }

        .triangle-shape {
            position: absolute;
            bottom: -150px;
            width: 0;
            height: 0;
            /* Large, High-Contrast Indigo Triangles */
            border-left: 70px solid transparent;
            border-right: 70px solid transparent;
            border-bottom: 120px solid rgba(99, 102, 241, 0.6); 
            filter: drop-shadow(0 0 20px rgba(99, 102, 241, 0.5));
            animation: floatUp 14s linear infinite;
        }

        /* Create the "Hollow/Stroke" effect to see background through center */
        .triangle-shape::after {
            content: '';
            position: absolute;
            bottom: -115px;
            left: -65px;
            width: 0;
            height: 0;
            border-left: 65px solid transparent;
            border-right: 65px solid transparent;
            border-bottom: 110px solid var(--dark);
        }

        @keyframes floatUp {
            0% { transform: translateY(0) rotate(0deg); opacity: 0; }
            20% { opacity: 0.9; }
            80% { opacity: 0.9; }
            100% { transform: translateY(-130vh) rotate(360deg); opacity: 0; }
        }

        /* --- NAVBAR --- */
        .navbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border); padding: 1.2rem 2rem;
            display: flex; justify-content: space-between; align-items: center;
        }
        .navbar-brand { font-size: 1.5rem; font-weight: 800; color: white; text-decoration: none; }
        .navbar-brand span { color: var(--primary); }
        .navbar-links { display: flex; gap: 2rem; align-items: center; }
        .navbar-links a { color: #cbd5e1; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .navbar-links a:hover { color: var(--primary); }

        .btn-login {
            background: var(--primary); color: white; padding: 10px 24px; border-radius: 25px;
            text-decoration: none; font-weight: 600; border: 2px solid var(--primary); transition: 0.3s;
        }
        .btn-login:hover { background: transparent; transform: translateY(-2px); }

        /* --- HERO --- */
        .hero {
            min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 0 20px; position: relative;
        }
        .hero h1 { font-size: clamp(2.5rem, 8vw, 4.5rem); line-height: 1.1; letter-spacing: -2px; }
        .hero h1 span { color: var(--primary); }
        .hero p { color: var(--text-muted); font-size: 1.2rem; max-width: 600px; margin: 24px 0 32px; }

        /* --- FEATURES --- */
        .features-section { padding: 100px 20px; position: relative; }
        .section-title { text-align: center; margin-bottom: 60px; }
        .section-title h2 { font-size: 2.5rem; font-weight: 800; margin-bottom: 10px; }
        
        .grid {
            max-width: 1200px; margin: auto;
            display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;
        }
        .card {
            background: var(--glass); border: 1px solid var(--border);
            padding: 40px; border-radius: 24px; backdrop-filter: blur(10px);
            transition: 0.4s; text-align: center;
        }
        .card:hover { transform: translateY(-10px); border-color: var(--primary); box-shadow: 0 20px 40px rgba(0,0,0,0.3); }
        .card i { color: var(--primary); margin-bottom: 20px; }

        footer { padding: 40px; text-align: center; border-top: 1px solid var(--border); margin-top: auto; color: #64748b; }
    </style>
</head>
<body>

    <div class="bg-animation">
        <div class="triangle-shape" style="left: 15%; animation-delay: 0s;"></div>
        <div class="triangle-shape" style="left: 35%; animation-delay: 4s; transform: scale(0.7);"></div>
        <div class="triangle-shape" style="left: 55%; animation-delay: 2s; transform: scale(1.3);"></div>
        <div class="triangle-shape" style="left: 75%; animation-delay: 6s; transform: scale(0.8);"></div>
        <div class="triangle-shape" style="left: 90%; animation-delay: 1s;"></div>
    </div>

    <nav class="navbar">
        <a href="#" class="navbar-brand"><i class="fa fa-graduation-cap"></i> SM<span>S</span></a>
        <div class="navbar-links">
            <a href="#">Home</a>
            <a href="#features">Features</a>
            <a href="login.php" class="btn-login">Login</a>
        </div>
    </nav>

    <section class="hero">
        <h1>ONLINE GRADING <span>SYSTEM</span></h1>
        <p>Effortlessly manage and track student performance with our modern, secure, and real-time grading portal.</p>
        <a href="login.php" class="btn-login" style="padding: 16px 40px; font-size: 1.1rem;">Get Started</a>
    </section>

    <section class="features-section" id="features">
        <div class="section-title">
            <h2>Core Features</h2>
            <p>Everything you need to manage academic excellence.</p>
        </div>
        <div class="grid">
            <div class="card">
                <i class="fa fa-chart-line fa-3x"></i>
                <h3>Real-time Tracking</h3>
                <p>Monitor student progress as it happens with instant grade updates.</p>
            </div>
            <div class="card">
                <i class="fa fa-shield-halved fa-3x"></i>
                <h3>Secure Data</h3>
                <p>Your records are encrypted and protected with industry-standard security.</p>
            </div>
            <div class="card">
                <i class="fa fa-laptop-code fa-3x"></i>
                <h3>Automated Reports</h3>
                <p>Generate transcripts and performance reports with a single click.</p>
            </div>
        </div>
    </section>

    <footer>
        <p>© 2025 Grading System. All rights reserved. | Designed by Dave</p>
    </footer>

</body>
</html>