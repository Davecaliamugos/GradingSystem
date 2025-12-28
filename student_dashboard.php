<?php
session_start();
include 'config/db.php';

// 1. Session Check
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$studentDbId = (int) $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';

// 2. Fetch student info
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $studentDbId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 3. Filtering Logic
$filterSubject = isset($_GET['subject']) ? $conn->real_escape_string($_GET['subject']) : 'all';

// Get unique subjects for dropdown
$subjStmt = $conn->prepare("SELECT DISTINCT subject FROM grades WHERE student_id = ?");
$subjStmt->bind_param("i", $studentDbId);
$subjStmt->execute();
$subjRes = $subjStmt->get_result();
$availableSubjects = [];
while($s = $subjRes->fetch_assoc()) { $availableSubjects[] = $s['subject']; }
$subjStmt->close();

// 4. Fetch Grades
$query = "SELECT subject, grade FROM grades WHERE student_id = ?";
if ($filterSubject !== 'all') {
    $query .= " AND subject = ?";
    $gradesStmt = $conn->prepare($query);
    $gradesStmt->bind_param("is", $studentDbId, $filterSubject);
} else {
    $gradesStmt = $conn->prepare($query);
    $gradesStmt->bind_param("i", $studentDbId);
}
$gradesStmt->execute();
$gradesResult = $gradesStmt->get_result();

$totalSubjects = 0; $passed = 0; $failed = 0; $gradeRows = [];
while ($row = $gradesResult->fetch_assoc()) {
    $totalSubjects++;
    $numeric = is_numeric($row['grade']) ? (float) $row['grade'] : null;
    $status = ($numeric !== null && $numeric >= 75) ? 'Pass' : 'Fail';
    if ($status === 'Pass') $passed++; else $failed++;
    $row['status'] = $status;
    $gradeRows[] = $row;
}
$gradesStmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal | Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #8b5cf6;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --sidebar-bg: #0f172a;
            --bg-light: #f1f5f9;
            --bg-card: #fff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,.1);
            --shadow-xl: 0 20px 25px -5px rgba(0,0,0,.1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0); 
            font-family: 'Inter', sans-serif; 
            color: var(--text-main); 
            display: flex; 
            min-height: 100vh; 
        }

        /* --- SIDEBAR (Shared Logic) --- */
        .sidebar { width: 280px; background: var(--sidebar-bg); height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000; transition: 0.3s; }
        .sidebar-header { padding: 30px 24px; color: white; font-weight: 800; font-size: 1.4rem; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; align-items: center; gap: 12px; }
        .sidebar-header i { color: var(--primary); }
        .sidebar-nav { padding: 20px 0; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 16px 24px; color: #94a3b8; text-decoration: none; cursor: pointer; transition: 0.3s; font-weight: 500; }
        .nav-link:hover { color: white; background: rgba(255,255,255,0.05); }
        .nav-link.active { background: linear-gradient(90deg, rgba(99,102,241,0.15) 0%, transparent 100%); color: white; border-left: 4px solid var(--primary); }
        .nav-link.logout { color: #f87171; margin-top: 40px; }

        /* --- MAIN CONTENT & HEADER --- */
        .main-content { flex: 1; margin-left: 280px; padding: 32px 40px; transition: 0.3s; width: calc(100% - 280px); }
        
        .dashboard-header { 
            position: sticky; top: -32px; z-index: 100; 
            background: rgba(255,255,255,0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border); padding: 24px 40px; margin: -32px -40px 32px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.02); display: flex; justify-content: space-between; align-items: center;
        }
        .dashboard-header h1 { font-size: 28px; font-weight: 800; letter-spacing: -0.02em; }
        .dashboard-header p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        /* --- STAT CARDS --- */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; margin-bottom: 32px; }
        .stat-card { 
            background: var(--bg-card); border-radius: 20px; padding: 24px; border: 1px solid var(--border); 
            box-shadow: var(--shadow-md); position: relative; overflow: hidden; transition: 0.3s; 
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-xl); border-color: rgba(99,102,241,0.2); }
        .stat-card:before { content:''; position:absolute; top:0; left:0; right:0; height:4px; background:linear-gradient(90deg, var(--primary), var(--secondary)); }
        
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 16px; }
        .stat-icon.primary { background: #eef2ff; color: var(--primary); }
        .stat-icon.success { background: #ecfdf5; color: var(--success); }
        .stat-icon.danger { background: #fef2f2; color: var(--danger); }
        
        .stat-label { font-size: 13px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
        .stat-value { font-size: 32px; font-weight: 800; margin-top: 4px; }

        /* --- CONTENT CARDS & TABLES --- */
        .content-card { background: var(--bg-card); border-radius: 20px; padding: 28px; border: 1px solid var(--border); box-shadow: var(--shadow-md); }
        .card-title { font-size: 18px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
        
        .controls-bar { display: flex; gap: 16px; margin-bottom: 24px; }
        .search-box { position: relative; flex: 1; }
        .search-box i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
        .search-box input { width: 100%; padding: 12px 16px 12px 48px; border-radius: 12px; border: 1px solid var(--border); background: #f8fafc; outline: none; transition: 0.2s; }
        .search-box input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(99,102,241,0.1); }

        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th { padding: 16px; text-align: left; background: #f8fafc; color: var(--text-muted); font-size: 12px; font-weight: 700; text-transform: uppercase; border-bottom: 1px solid var(--border); }
        td { padding: 18px 16px; border-bottom: 1px solid var(--border); font-size: 14px; transition: 0.2s; }
        tr:hover td { background: #fcfdfe; }
        
        .status-badge { padding: 6px 12px; border-radius: 99px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .status-badge.pass { background: #dcfce7; color: #166534; }
        .status-badge.fail { background: #fee2e2; color: #991b1b; }

        /* --- PROFILE VIEW --- */
        .profile-container { display: grid; grid-template-columns: 300px 1fr; gap: 32px; }
        .profile-sidebar { text-align: center; padding: 40px 20px; background: white; border-radius: 20px; border: 1px solid var(--border); }
        .profile-avatar { width: 120px; height: 120px; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; border-radius: 30px; display: flex; align-items: center; justify-content: center; font-size: 48px; font-weight: 800; margin: 0 auto 20px; box-shadow: 0 10px 20px rgba(99,102,241,0.2); }
        
        .info-group { margin-bottom: 20px; text-align: left; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid var(--border); }
        .info-group label { display: block; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 4px; }
        .info-group p { font-size: 15px; font-weight: 600; color: var(--text-main); }

        /* --- MODAL --- */
        .modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(8px); z-index: 2000; align-items: center; justify-content: center; padding: 20px; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 40px; border-radius: 28px; width: 100%; max-width: 400px; text-align: center; box-shadow: var(--shadow-xl); }
        .btn-group { display: flex; gap: 12px; margin-top: 32px; }
        .btn { flex: 1; padding: 14px; border-radius: 14px; font-weight: 700; border: none; cursor: pointer; transition: 0.2s; }
        .btn-secondary { background: #f1f5f9; color: #475569; }
        .btn-danger { background: var(--danger); color: white; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2); }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .profile-container { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><i class="fas fa-graduation-cap"></i> SM<span>S</span> Portal</div>
    <nav class="sidebar-nav">
        <a class="nav-link active" onclick="showSection('overview', this)"><i class="fas fa-grid-2"></i> Dashboard Overview</a>
        <a class="nav-link" onclick="showSection('profile', this)"><i class="fas fa-user-circle"></i> Personal Profile</a>
        <a class="nav-link logout" onclick="openLogout()"><i class="fas fa-sign-out-alt"></i> Sign Out</a>
    </nav>
</aside>

<main class="main-content">
    <header class="dashboard-header" id="dashboardHeader">
        <div>
            <h1>Academic Dashboard</h1>
            <p>Welcome back, <strong><?= htmlspecialchars($studentName) ?></strong></p>
        </div>
        <div class="header-actions">
             <span class="status-badge pass" style="background: #eef2ff;"><i class="fa fa-calendar"></i> <?= date('M d, Y') ?></span>
        </div>
    </header>

    <div class="container">
        <section id="overview" class="section active">
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon primary"><i class="fas fa-book"></i></div>
                    <p class="stat-label">Total Subjects</p>
                    <h2 class="stat-value"><?= $totalSubjects ?></h2>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success"><i class="fas fa-check-double"></i></div>
                    <p class="stat-label">Units Passed</p>
                    <h2 class="stat-value" style="color: var(--success)"><?= $passed ?></h2>
                </div>
                <div class="stat-card">
                    <div class="stat-icon danger"><i class="fas fa-exclamation-circle"></i></div>
                    <p class="stat-label">Units Failed</p>
                    <h2 class="stat-value" style="color: var(--danger)"><?= $failed ?></h2>
                </div>
            </div>

            <div class="content-card">
                <div class="card-title"><i class="fa fa-list-check"></i> My Academic Records</div>
                
                <div class="controls-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="subjectSearch" placeholder="Filter by subject name..." onkeyup="filterTable()">
                    </div>
                    <select onchange="applyFilter(this.value)" style="padding: 12px; border-radius: 12px; border: 1px solid var(--border); font-weight: 600;">
                        <option value="all">All Semesters</option>
                        <?php foreach($availableSubjects as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= $filterSubject == $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="table-container">
                    <table id="gradesTable">
                        <thead>
                            <tr>
                                <th>Subject Code & Description</th>
                                <th>Final Grade</th>
                                <th>Performance Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($gradeRows as $row): ?>
                            <tr>
                                <td style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($row['subject']) ?></td>
                                <td style="font-family: 'JetBrains Mono', monospace; font-size: 16px; font-weight: 600;"><?= htmlspecialchars($row['grade']) ?></td>
                                <td>
                                    <span class="status-badge <?= strtolower($row['status']) ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="profile" class="section" style="display:none;">
            <div class="profile-container">
                <div class="profile-sidebar">
                    <div class="profile-avatar"><?= strtoupper(substr($studentName, 0, 1)) ?></div>
                    <h2 style="font-weight: 800;"><?= htmlspecialchars($studentName) ?></h2>
                    <p style="color: var(--text-muted); margin-bottom: 24px;">Regular Student</p>
                    <div class="status-badge pass"><i class="fa fa-shield-check"></i> Verified Account</div>
                </div>

                <div class="content-card">
                    <div class="card-title"><i class="fa fa-id-card"></i> Student Information</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="info-group">
                            <label>Official Student ID</label>
                            <p><?= htmlspecialchars($student['student_id']) ?></p>
                        </div>
                        <div class="info-group">
                            <label>Enrolled Course</label>
                            <p><?= htmlspecialchars($student['course']) ?></p>
                        </div>
                        <div class="info-group">
                            <label>Current Year Level</label>
                            <p><?= htmlspecialchars($student['year_level']) ?> Year</p>
                        </div>
                        <div class="info-group">
                            <label>Default Portal Password</label>
                            <p><?= htmlspecialchars($student['student_id']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<div class="modal" id="logoutModal">
    <div class="modal-content">
        <div style="background: #fee2e2; width: 64px; height: 64px; border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
            <i class="fas fa-sign-out-alt" style="color: var(--danger); font-size: 24px;"></i>
        </div>
        <h2 style="font-weight: 800;">Sign Out?</h2>
        <p style="color: var(--text-muted); margin-top: 8px;">Are you sure you want to end your student portal session?</p>
        <div class="btn-group">
            <button class="btn btn-secondary" onclick="closeLogout()">Stay Logged In</button>
            <button class="btn btn-danger" onclick="window.location.href='auth/logout.php'">Sign Out</button>
        </div>
    </div>
</div>

<script>
    function showSection(id, el) {
        document.querySelectorAll('.section').forEach(s => s.style.display = 'none');
        document.getElementById(id).style.display = 'block';
        document.querySelectorAll('.nav-link').forEach(n => n.classList.remove('active'));
        if(el) el.classList.add('active');
    }

    function applyFilter(val) {
        const path = window.location.pathname;
        window.location.href = path + (val === 'all' ? '' : '?subject=' + encodeURIComponent(val));
    }

    function filterTable() {
        const input = document.getElementById("subjectSearch").value.toUpperCase();
        const rows = document.getElementById("gradesTable").getElementsByTagName("tr");
        for (let i = 1; i < rows.length; i++) {
            const td = rows[i].getElementsByTagName("td")[0];
            if (td) {
                rows[i].style.display = td.textContent.toUpperCase().indexOf(input) > -1 ? "" : "none";
            }
        }
    }

    function openLogout() { document.getElementById('logoutModal').classList.add('active'); }
    function closeLogout() { document.getElementById('logoutModal').classList.remove('active'); }
</script>

</body>
</html>