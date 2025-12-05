<?php

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header('Location: /tesda-alumni-tracker/login.php');
    exit();
}

//get superadmin info with profile picture
$user_id = $_SESSION['user_id'];
$query = "SELECT u.email, sp.profile_picture, sp.first_name, sp.last_name 
          FROM users u 
          LEFT JOIN superadmin_profiles sp ON u.user_id = sp.user_id 
          WHERE u.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$superadmin = mysqli_fetch_assoc($result);

//get superadmin name or default to "superadmin"
$superadmin_name = 'Superadmin';
if ($superadmin && !empty($superadmin['first_name']) && !empty($superadmin['last_name'])) {
    $superadmin_name = trim($superadmin['first_name'] . ' ' . $superadmin['last_name']);
}

//get profile picture url
$profile_pic_filename = $superadmin['profile_picture'] ?? 'default-avatar.png';
$profile_pic_url = '/tesda-alumni-tracker/uploads/profile_pictures/' . $profile_pic_filename;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Superadmin Dashboard'; ?> - TESDA Alumni Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    <style>
        :root {
            --superadmin-purple: #6f42c1;
            --superadmin-dark-purple: #5a32a3;
        }
        
        body {
            background-color: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--superadmin-purple) 0%, var(--superadmin-dark-purple) 100%);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            padding-top: 1rem;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            margin: 0.25rem 0;
            border-radius: 0;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }
        
        .top-bar {
            background: white;
            padding: 1rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: relative;
        }
        
        .stat-card {
            border-left: 4px solid var(--superadmin-purple);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .profile-img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e0e0e0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1001;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--superadmin-purple);
            color: white;
            border: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            font-size: 1.5rem;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .top-bar {
                padding: 1rem;
                margin: -1rem -1rem 1rem -1rem;
            }
            
            .top-bar .d-flex {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 1rem;
            }
            
            .top-bar .text-end {
                text-align: left !important;
            }
            
            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .profile-img {
                width: 40px;
                height: 40px;
            }
            
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .row > [class*='col-'] {
                margin-bottom: 1rem;
            }
            .card {
                margin-bottom: 1rem;
            }
            
            .stat-card:hover {
                transform: none;
            }
        }
        
        @media (max-width: 576px) {
            .top-bar h4 {
                font-size: 1.25rem;
            }
            
            .top-bar small {
                font-size: 0.75rem;
            }
            
            .fw-bold {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center py-4 border-bottom border-light" style="border-color: rgba(255,255,255,0.1)!important;">
            <img src="/tesda-alumni-tracker/assets/images/tesda-logo.png"
                 alt="TESDA Logo"
                 style="width: 60px; height: 60px; object-fit: contain; margin-bottom: 10px; padding: 12px; background: white; border-radius: 50%; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
            <h5 class="mb-0">TESDA Superadmin</h5>
        </div>
        
        <nav class="nav flex-column mt-3">
            <a class="nav-link <?php echo ($current_page ?? '') == 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a class="nav-link <?php echo ($current_page ?? '') == 'admins' ? 'active' : ''; ?>" href="manage_admins.php">
                <i class="bi bi-shield-check"></i> Manage Admins
            </a>
            <a class="nav-link <?php echo ($current_page ?? '') == 'system_analytics' ? 'active' : ''; ?>" href="system_analytics.php">
                <i class="bi bi-graph-up-arrow"></i> System Analytics
            </a>
            <a class="nav-link <?php echo ($current_page ?? '') == 'audit_logs' ? 'active' : ''; ?>" href="audit_logs.php">
                <i class="bi bi-journal-text"></i> Audit Logs
            </a>
            <a class="nav-link <?php echo ($current_page ?? '') == 'recycle_bin' ? 'active' : ''; ?>" href="recycle_bin.php">
                <i class="bi bi-trash"></i> Recycle Bin
            </a>
            <a class="nav-link <?php echo ($current_page ?? '') == 'settings' ? 'active' : ''; ?>" href="settings.php">
                <i class="bi bi-gear"></i> System Settings
            </a>
            <hr style="border-color: rgba(255,255,255,0.2);">
            <a class="nav-link" href="/tesda-alumni-tracker/logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
    </div>
    
    <!--main content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><?php echo $page_title ?? 'Dashboard'; ?></h4>
                    <small class="text-muted">System Administration Panel</small>
                </div>
                <div class="d-flex align-items-center">
                    <div class="me-3 text-end">
                        <div class="fw-bold"><?php echo htmlspecialchars($superadmin_name); ?></div>
                        <small class="text-muted"><?php echo htmlspecialchars($superadmin['email']); ?></small>
                    </div>
                    <img src="<?php echo htmlspecialchars($profile_pic_url); ?>" 
                         alt="Profile" 
                         class="profile-img"
                         onerror="this.src='/tesda-alumni-tracker/uploads/profile_pictures/default-avatar.png';">
                </div>
            </div>
        </div>
        
        <!--mobile menu toggle -->
        <button class="mobile-menu-toggle" id="mobileMenuToggle" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>
        
        <!-- sidebar overlay for mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
        
        <script>
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.getElementById('mobileMenuToggle');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');

            const icon = toggleBtn.querySelector('i');
            if (sidebar.classList.contains('show')) {
                icon.className = 'bi bi-x-lg';
            } else {
                icon.className = 'bi bi-list';
            }
        }

        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    toggleSidebar();
                }
            });
        });
        </script>
