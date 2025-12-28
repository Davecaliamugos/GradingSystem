<?php
// Protect all inner pages
if (!isset($_SESSION['admin'])) {
    // Redirect to the login page inside the StudentManagement app
    header("Location: /StudentManagement/index.php");
    exit;
}

// Detect current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
$current_path = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
            --sidebar-bg: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            --sidebar-hover: rgba(99, 102, 241, 0.1);
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            overflow-x: hidden;
            max-width: 100vw;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f8fafc;
            color: #1e293b;
            position: relative;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: #fff;
            padding: 24px 0;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        /* Mobile Burger Menu */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            width: 44px;
            height: 44px;
            background: var(--primary);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            transition: all 0.3s ease;
        }

        .mobile-menu-toggle:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
            opacity: 1;
        }

        @media (max-width: 1024px) {
            .main-content {
                padding: 24px;
            }

            .top-bar-title {
                font-size: 24px;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: flex !important;
                align-items: center;
                justify-content: center;
            }

            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 16px !important;
                padding-top: 80px !important;
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .top-bar-title {
                font-size: 22px;
            }

            .card {
                padding: 20px;
                width: 100%;
                max-width: 100%;
            }

            .card-title {
                font-size: 18px;
            }

            table {
                font-size: 12px;
                width: 100%;
                display: block;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            th, td {
                padding: 12px 8px;
                white-space: nowrap;
            }

            .logout-modal {
                width: 95% !important;
                max-width: 95% !important;
                margin: 20px auto !important;
            }

            .logout-modal-header {
                padding: 20px;
            }

            .logout-modal-body {
                padding: 20px;
            }

            .logout-modal-footer {
                padding: 16px 20px;
                flex-direction: column;
            }

            .btn-modal-cancel,
            .btn-modal-logout {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 12px !important;
                padding-top: 70px !important;
                margin-left: 0 !important;
                width: 100% !important;
            }

            .mobile-menu-toggle {
                top: 12px;
                left: 12px;
                width: 40px;
                height: 40px;
                font-size: 18px;
            }

            .sidebar {
                width: 260px;
            }

            .top-bar-title {
                font-size: 20px;
            }

            .card {
                padding: 16px !important;
            }

            table {
                font-size: 11px !important;
            }

            th, td {
                padding: 8px 4px !important;
            }
        }

        .sidebar-brand {
            padding: 0 20px 32px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 24px;
        }

        .sidebar-brand h2 {
            margin: 0;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-brand h2 i {
            color: var(--primary);
            font-size: 24px;
        }

        .nav-section-title {
            font-size: 11px;
            text-transform: uppercase;
            opacity: 0.6;
            margin-bottom: 12px;
            padding: 0 20px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0 0 32px;
        }

        .nav-links li {
            margin-bottom: 4px;
            padding: 0 12px;
        }

        .nav-links a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            position: relative;
        }

        .nav-links a i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        .nav-links a:hover {
            background: var(--sidebar-hover);
            color: #fff;
            transform: translateX(4px);
        }

        .nav-links a.active {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: #fff;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .nav-links a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 60%;
            background: #fff;
            border-radius: 0 4px 4px 0;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 12px;
            opacity: 0.7;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-footer i {
            color: var(--success);
        }

        .main-content {
            flex: 1;
            padding: 32px 40px;
            margin-left: 260px;
            min-height: 100vh;
            width: calc(100% - 260px);
        }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
        }

        .top-bar-title {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .top-bar-actions a {
            font-size: 14px;
            color: var(--primary);
            text-decoration: none;
            margin-left: 12px;
            font-weight: 500;
        }

        .top-bar-actions a:hover {
            text-decoration: underline;
        }

        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 24px;
            margin-bottom: 24px;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
        }

        .card:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05), 0 10px 20px rgba(0, 0, 0, 0.08);
        }

        .card-title {
            margin: 0 0 8px;
            font-size: 20px;
            font-weight: 600;
            color: #0f172a;
        }

        .card-subtitle {
            margin: 0;
            font-size: 14px;
            color: #64748b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        th, td {
            padding: 16px 20px;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }

        tr:nth-child(even) td {
            background: #f8fafc;
        }

        tr:hover td {
            background: #f1f5f9;
        }

        .btn-link {
            color: var(--primary);
            text-decoration: none;
            font-size: 13px;
            margin-right: 12px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .btn-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .btn-danger {
            color: var(--danger);
        }

        .btn-danger:hover {
            color: #dc2626;
        }

        /* Logout Modal */
        .logout-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.2s ease;
        }

        .logout-modal-backdrop.show {
            display: flex;
        }

        .logout-modal {
            background: #fff;
            border-radius: 16px;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            animation: slideUp 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logout-modal-header {
            padding: 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logout-modal-header i {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: var(--danger);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .logout-modal-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            color: #0f172a;
        }

        .logout-modal-body {
            padding: 24px;
        }

        .logout-modal-body p {
            margin: 0;
            color: #64748b;
            line-height: 1.6;
        }

        .logout-modal-footer {
            padding: 20px 24px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .btn-modal-cancel {
            padding: 10px 20px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #475569;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s;
        }

        .btn-modal-cancel:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .btn-modal-logout {
            padding: 10px 20px;
            border: none;
            background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
            color: #fff;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
            box-shadow: 0 4px 6px rgba(239, 68, 68, 0.2);
        }

        .btn-modal-logout:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(239, 68, 68, 0.3);
        }

        .logout-link {
            cursor: pointer;
        }

        /* Toast Notification System */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10001;
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-width: 400px;
            pointer-events: none;
        }

        .toast {
            background: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 300px;
            pointer-events: auto;
            animation: slideInRight 0.3s ease, fadeOut 0.3s ease 2.7s;
            border-left: 4px solid;
            position: relative;
            overflow: hidden;
        }

        .toast.success {
            border-left-color: var(--success);
        }

        .toast.error {
            border-left-color: var(--danger);
        }

        .toast.warning {
            border-left-color: var(--warning);
        }

        .toast.info {
            border-left-color: var(--primary);
        }

        .toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }

        .toast.success .toast-icon {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: var(--success);
        }

        .toast.error .toast-icon {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: var(--danger);
        }

        .toast.warning .toast-icon {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            color: var(--warning);
        }

        .toast.info .toast-icon {
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
            color: var(--primary);
        }

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            font-size: 15px;
            color: #0f172a;
            margin: 0 0 4px;
        }

        .toast-message {
            font-size: 14px;
            color: #64748b;
            margin: 0;
            line-height: 1.5;
        }

        .toast-close {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #94a3b8;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .toast-close:hover {
            background: #f1f5f9;
            color: #475569;
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: currentColor;
            opacity: 0.3;
            animation: progressBar 3s linear;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }

        @keyframes progressBar {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 280px;
            }

            .toast-container {
                right: 10px;
                left: 10px;
                top: 70px;
                max-width: none;
            }

            .toast {
                min-width: auto;
                padding: 14px 16px;
            }

            .toast-icon {
                width: 36px;
                height: 36px;
                font-size: 16px;
            }

            .toast-title {
                font-size: 14px;
            }

            .toast-message {
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .toast-container {
                top: 60px;
                right: 8px;
                left: 8px;
            }

            .toast {
                padding: 12px 14px;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>
<button class="mobile-menu-toggle" id="mobileMenuToggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<div class="layout">
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h2>
                <i class="fas fa-graduation-cap"></i>
                <span>SMS</span>
            </h2>
        </div>
        <div class="nav-section-title">Main Menu</div>
        <ul class="nav-links">
            <li>
                <a href="/StudentManagement/dashboard.php" class="<?= (strpos($current_path, 'dashboard.php') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="/StudentManagement/students/index.php" class="<?= (strpos($current_path, 'students') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Students</span>
                </a>
            </li>
            <li>
                <a href="/StudentManagement/grades/index.php" class="<?= (strpos($current_path, 'grades') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Grades</span>
                </a>
            </li>
        </ul>
        <div class="nav-section-title">Account</div>
        <ul class="nav-links">
            <li>
                <a href="javascript:void(0)" class="logout-link" onclick="openLogoutModal()">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        <div class="sidebar-footer">
            <i class="fas fa-user-circle"></i>
            <span>Logged in as admin</span>
        </div>
    </div>
    <div class="main-content">

<!-- Logout Modal -->
<div id="logoutModal" class="logout-modal-backdrop">
    <div class="logout-modal">
        <div class="logout-modal-header">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Confirm Logout</h3>
        </div>
        <div class="logout-modal-body">
            <p>Are you sure you want to logout? You will need to login again to access the admin panel.</p>
        </div>
        <div class="logout-modal-footer">
            <button type="button" class="btn-modal-cancel" onclick="closeLogoutModal()">Cancel</button>
            <button type="button" class="btn-modal-logout" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </div>
</div>

<script>
function openLogoutModal() {
    document.getElementById('logoutModal').classList.add('show');
}

function closeLogoutModal() {
    document.getElementById('logoutModal').classList.remove('show');
}

function confirmLogout() {
    window.location.href = '/StudentManagement/auth/logout.php';
}

// Close modal when clicking outside
document.getElementById('logoutModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeLogoutModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLogoutModal();
        closeSidebar();
    }
});

// Mobile sidebar toggle
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('mobileMenuToggle');
    
    sidebar.classList.toggle('open');
    overlay.classList.toggle('show');
    
    if (sidebar.classList.contains('open')) {
        toggle.innerHTML = '<i class="fas fa-times"></i>';
        document.body.style.overflow = 'hidden';
    } else {
        toggle.innerHTML = '<i class="fas fa-bars"></i>';
        document.body.style.overflow = '';
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('mobileMenuToggle');
    
    sidebar.classList.remove('open');
    overlay.classList.remove('show');
    toggle.innerHTML = '<i class="fas fa-bars"></i>';
    document.body.style.overflow = '';
}

// Close sidebar when clicking on a link (mobile)
document.querySelectorAll('.sidebar .nav-links a').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            closeSidebar();
        }
    });
});

// Toast Notification System
function showToast(message, type = 'success', duration = 3000) {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    
    const titles = {
        success: 'Success',
        error: 'Error',
        warning: 'Warning',
        info: 'Info'
    };
    
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="fas ${icons[type]}"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title">${titles[type]}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
        <div class="toast-progress"></div>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after duration
    setTimeout(() => {
        toast.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            if (toast.parentElement) {
                toast.remove();
            }
        }, 300);
    }, duration);
}

// Show toast if there's a message in URL
<?php if (isset($_GET['msg'])): ?>
    window.addEventListener('DOMContentLoaded', function() {
        showToast('<?= addslashes(htmlspecialchars($_GET['msg'])) ?>', 'success');
        // Clean URL
        const url = new URL(window.location);
        url.searchParams.delete('msg');
        window.history.replaceState({}, '', url);
    });
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    window.addEventListener('DOMContentLoaded', function() {
        showToast('<?= addslashes(htmlspecialchars($_GET['error'])) ?>', 'error');
        // Clean URL
        const url = new URL(window.location);
        url.searchParams.delete('error');
        window.history.replaceState({}, '', url);
    });
<?php endif; ?>
</script>