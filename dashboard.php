<?php include 'config/db.php'; ?>
<?php include 'includes/header.php'; ?>

<?php
// --- DATA FETCHING FOR CHARTS ---

// 1. Enrollment Trend (Last 7 Days) - handle missing created_at column
$enrollmentData = [];
try {
    $enrollmentResult = $conn->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM students 
        WHERE created_at IS NOT NULL
        GROUP BY DATE(created_at) 
        ORDER BY date DESC LIMIT 7
    ");
    if ($enrollmentResult) {
        $enrollmentData = $enrollmentResult->fetch_all(MYSQLI_ASSOC);
        $enrollmentData = array_reverse($enrollmentData);
    }
} catch (Exception $e) {
    // If created_at doesn't exist, use id as proxy
    $enrollmentData = [];
}

// 2. Grade Distribution - handle both numeric and text grades
$gradeDist = [];
try {
    $gradeDistResult = $conn->query("
        SELECT 
            CASE 
                WHEN CAST(grade AS DECIMAL(5,2)) >= 90 THEN 'A'
                WHEN CAST(grade AS DECIMAL(5,2)) >= 80 THEN 'B'
                WHEN CAST(grade AS DECIMAL(5,2)) >= 70 THEN 'C'
                ELSE 'D/F'
            END as letter_grade,
            COUNT(*) as count
        FROM grades
        WHERE grade REGEXP '^[0-9]+\.?[0-9]*$'
        GROUP BY letter_grade
    ");
    if ($gradeDistResult) {
        $gradeDist = $gradeDistResult->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    // If query fails, try alternative column names
    try {
        $gradeDistResult = $conn->query("
            SELECT 
                CASE 
                    WHEN CAST(grade_value AS DECIMAL(5,2)) >= 90 THEN 'A'
                    WHEN CAST(grade_value AS DECIMAL(5,2)) >= 80 THEN 'B'
                    WHEN CAST(grade_value AS DECIMAL(5,2)) >= 70 THEN 'C'
                    ELSE 'D/F'
                END as letter_grade,
                COUNT(*) as count
            FROM grades
            WHERE grade_value REGEXP '^[0-9]+\.?[0-9]*$'
            GROUP BY letter_grade
        ");
        if ($gradeDistResult) {
            $gradeDist = $gradeDistResult->fetch_all(MYSQLI_ASSOC);
        }
    } catch (Exception $e2) {
        $gradeDist = [];
    }
}

// Standard stats for cards
$totalStudents = $conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'];
$totalGrades = $conn->query("SELECT COUNT(*) AS total FROM grades")->fetch_assoc()['total'];
$studentsWithGrades = $conn->query("SELECT COUNT(DISTINCT student_id) AS total FROM grades")->fetch_assoc()['total'];
// Get recent students - handle missing created_at
try {
    $recentStudents = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 5");
} catch (Exception $e) {
    $recentStudents = $conn->query("SELECT * FROM students ORDER BY id DESC LIMIT 5");
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root { 
        --primary: #6366f1;
        --primary-dark: #4f46e5;
        --secondary: #8b5cf6;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
        --bg-light: #f1f5f9;
        --bg-card: #ffffff;
        --text-main: #0f172a;
        --text-muted: #64748b;
        --border: #e2e8f0;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    * { box-sizing: border-box; }
    
    body { 
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        color: var(--text-main);
        line-height: 1.6;
    }
    
    /* Dashboard Header with Blur */
    .dashboard-header {
        position: sticky;
        top: 0;
        z-index: 100;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid var(--border);
        padding: 24px 0;
        margin: -32px -40px 32px -40px;
        padding-left: 40px;
        padding-right: 40px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .dashboard-header.scrolled {
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .dashboard-header h1 {
        margin: 0 0 8px;
        font-size: 32px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .dashboard-header h1 i {
        color: var(--primary);
    }
    
    .dashboard-header p {
        color: #64748b;
        margin: 0;
        font-size: 15px;
        font-weight: 500;
    }
    
    /* Stats Row */
    .stats-row { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
        gap: 20px; 
        margin-bottom: 32px; 
    }
    
    /* Enhanced Cards */
    .card { 
        background: var(--bg-card);
        border-radius: 20px;
        padding: 28px;
        box-shadow: var(--shadow-md);
        margin-bottom: 24px;
        border: 1px solid var(--border);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        opacity: 0;
        transition: opacity 0.3s;
    }
    
    .card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
        border-color: rgba(99, 102, 241, 0.2);
    }
    
    .card:hover::before {
        opacity: 1;
    }
    
    .card h3, .card h4 {
        margin: 0 0 20px;
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
    }
    
    /* Stat Cards - Matching Student Dashboard Style */
    .stat-card { 
        background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
        border-radius: 16px;
        padding: 24px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }
    
    .stat-card-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-bottom: 16px;
    }

    .stat-card-icon.primary { 
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); 
        color: var(--primary); 
    }

    .stat-card-icon.success { 
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); 
        color: var(--success); 
    }

    .stat-card-icon.warning { 
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); 
        color: var(--warning); 
    }

    .stat-card-icon.info { 
        background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); 
        color: #6366f1; 
    }
    
    .stat-card-label {
        font-size: 14px;
        color: #64748b;
        margin: 0 0 8px;
        font-weight: 500;
    }
    
    .stat-card-value {
        font-size: 36px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1;
    }
    
    /* Dashboard Grid */
    .dashboard-grid { 
        display: grid; 
        grid-template-columns: 2fr 1fr; 
        gap: 24px; 
        margin-top: 32px; 
    }
    
    /* Charts Section */
    .charts-row {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 24px;
        margin-bottom: 32px;
    }
    
    .chart-container { 
        position: relative; 
        height: 280px; 
        width: 100%;
        padding: 10px;
    }
    
    /* Enhanced Table */
    table { 
        width: 100%; 
        border-collapse: separate;
        border-spacing: 0;
        background: var(--bg-card);
        border-radius: 12px;
        overflow: hidden;
    }
    
    thead {
        background: linear-gradient(135deg, #f8fafc, #f1f5f9);
    }
    
    th { 
        text-align: left; 
        padding: 16px 20px;
        border-bottom: 2px solid var(--border);
        color: var(--text-muted);
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    tbody tr {
        transition: all 0.2s;
    }
    
    tbody tr:hover {
        background: #f8fafc;
        transform: scale(1.01);
    }
    
    td { 
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
        font-size: 14px;
        color: var(--text-main);
    }
    
    tbody tr:last-child td {
        border-bottom: none;
    }
    
    /* Badge */
    .badge { 
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        background: linear-gradient(135deg, #dcfce7, #bbf7d0);
        color: #166534;
        display: inline-block;
        box-shadow: var(--shadow-sm);
    }
    
    /* Button */
    .btn-primary { 
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        padding: 12px 24px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        border: none;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
    }
    
    /* Action Card */
    .action-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 120px;
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.05), rgba(139, 92, 246, 0.05));
        border: 2px dashed rgba(99, 102, 241, 0.3);
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .charts-row {
            grid-template-columns: 1fr;
        }

        .dashboard-header {
            margin: -24px -24px 24px -24px;
            padding: 20px 24px;
        }

        .dashboard-header h1 {
            font-size: 28px;
        }
    }
    
    @media (max-width: 768px) {
        .stats-row {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .dashboard-header {
            margin: -16px -16px 24px -16px;
            padding: 16px;
            position: sticky;
            top: 0;
        }

        .dashboard-header h1 {
            font-size: 22px;
        }

        .dashboard-header p {
            font-size: 14px;
        }

        .stat-card {
            padding: 20px;
        }

        .stat-card-value {
            font-size: 28px;
        }

        .card {
            padding: 20px;
        }

        .card-title {
            font-size: 18px;
        }

        .card-subtitle {
            font-size: 13px;
        }

        table {
            font-size: 13px;
        }

        th, td {
            padding: 12px 8px;
        }

        .btn-primary {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 480px) {
        .dashboard-header {
            margin: -12px -12px 20px -12px;
            padding: 12px;
        }

        .dashboard-header h1 {
            font-size: 20px;
        }

        .dashboard-header h1 i {
            font-size: 18px;
        }

        .card {
            padding: 16px;
        }

        .card-title {
            font-size: 16px;
        }

        .stat-card {
            padding: 16px;
        }

        .stat-card-value {
            font-size: 24px;
        }

        .stat-card-icon {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }

        table {
            font-size: 12px;
        }

        th, td {
            padding: 10px 6px;
        }

        .badge {
            font-size: 11px;
            padding: 4px 10px;
        }
    }
</style>

<div class="dashboard-header" id="dashboardHeader">
    <h1><i class="fas fa-chart-line"></i> System Dashboard</h1>
    <p>Welcome back! Here's your data overview and analytics</p>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-card-icon primary">
            <i class="fas fa-users"></i>
        </div>
        <p class="stat-card-label">Total Students</p>
        <h2 class="stat-card-value"><?= $totalStudents ?></h2>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon success">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <p class="stat-card-label">Total Grades Recorded</p>
        <h2 class="stat-card-value"><?= $totalGrades ?></h2>
    </div>
    <div class="stat-card">
        <div class="stat-card-icon info">
            <i class="fas fa-user-check"></i>
        </div>
        <p class="stat-card-label">Students With Grades</p>
        <h2 class="stat-card-value"><?= $studentsWithGrades ?></h2>
    </div>
    <div class="stat-card action-card">
        <div class="stat-card-icon warning">
            <i class="fas fa-cog"></i>
        </div>
        <p class="stat-card-label">Quick Actions</p>
        <a href="students/index.php" class="btn-primary" style="margin-top: 12px;">
            <i class="fas fa-cog"></i> Manage Data
        </a>
    </div>
</div>

<div class="charts-row">
    <div class="card">
        <h4><i class="fa fa-chart-area"></i> Enrollment Growth (7 Days)</h4>
        <div class="chart-container">
            <canvas id="enrollmentChart"></canvas>
        </div>
    </div>
    <div class="card">
        <h4><i class="fa fa-chart-pie"></i> Grading Participation</h4>
        <div class="chart-container">
            <canvas id="participationChart"></canvas>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <h3><i class="fa fa-user-plus"></i> Recent Enrollments</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Added</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $recentStudents->fetch_assoc()): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($row['name']) ?></td>
                    <td style="color: var(--text-muted);"><?= htmlspecialchars($row['email']) ?></td>
                    <td style="color: var(--text-muted);">
                        <?php 
                        if (isset($row['created_at']) && !empty($row['created_at'])) {
                            echo date('M d, Y', strtotime($row['created_at']));
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </td>
                    <td><span class="badge"><i class="fa fa-check-circle"></i> Active</span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h4><i class="fa fa-chart-bar"></i> Grade Performance</h4>
        <div class="chart-container">
            <canvas id="gradeChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Header scroll effect with blur
    window.addEventListener('scroll', function() {
        const header = document.getElementById('dashboardHeader');
        if (window.scrollY > 20) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });

    // 1. Enrollment Line Chart
    const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
    new Chart(enrollmentCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                if (count($enrollmentData) > 0) {
                    foreach($enrollmentData as $d) {
                        echo "'".date('M d', strtotime($d['date']))."',";
                    }
                } else {
                    echo "'No Data',";
                }
            ?>],
            datasets: [{
                label: 'New Students',
                data: [<?php 
                    if (count($enrollmentData) > 0) {
                        foreach($enrollmentData as $d) {
                            echo $d['count'].",";
                        }
                    } else {
                        echo "0,";
                    }
                ?>],
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#6366f1',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // 2. Participation Doughnut Chart
    const partCtx = document.getElementById('participationChart').getContext('2d');
    new Chart(partCtx, {
        type: 'doughnut',
        data: {
            labels: ['Graded', 'Pending'],
            datasets: [{
                data: [<?= $studentsWithGrades ?>, <?= ($totalStudents - $studentsWithGrades) ?>],
                backgroundColor: ['#10b981', '#e2e8f0'],
                borderWidth: 0
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false, 
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 12,
                            weight: '500'
                        }
                    }
                }
            }
        }
    });

    // 3. Grade Bar Chart
    const gradeCtx = document.getElementById('gradeChart').getContext('2d');
    new Chart(gradeCtx, {
        type: 'bar',
        data: {
            labels: [<?php foreach($gradeDist as $g) echo "'".$g['letter_grade']."',"; ?>],
            datasets: [{
                label: 'Number of Students',
                data: [<?php foreach($gradeDist as $g) echo $g['count'].","; ?>],
                backgroundColor: [
                    'rgba(99, 102, 241, 0.8)',
                    'rgba(139, 92, 246, 0.8)',
                    'rgba(168, 85, 247, 0.8)',
                    'rgba(192, 132, 252, 0.8)'
                ],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
</script>

<?php include 'includes/footer.php'; ?>