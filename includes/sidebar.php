<?php
// includes/sidebar.php - Reusable Sidebar Navigation Component
// Include this file on any page that needs the sidebar

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar CSS -->
<style>
    :root {
        --sidebar-width: 280px;
        --sidebar-collapsed: 80px;
    }

    /* Mobile Toggle Button */
    .mobile-toggle {
        display: none;
        position: fixed;
        top: 20px;
        left: 20px;
        width: 50px;
        height: 50px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        cursor: pointer;
        z-index: 998;
        font-size: 24px;
        transition: all 0.3s;
    }

    .mobile-toggle:hover {
        transform: scale(1.1);
    }

    /* Sidebar Overlay (Mobile) */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 999;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .sidebar-overlay.active {
        display: block;
        opacity: 1;
    }

    /* Sidebar */
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        height: 100vh;
        width: var(--sidebar-width);
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        box-shadow: 4px 0 12px rgba(0, 0, 0, 0.1);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        display: flex;
        flex-direction: column;
        overflow-x: hidden;
    }

    .sidebar.collapsed {
        width: var(--sidebar-collapsed);
    }

    /* Sidebar Header */
    .sidebar-header {
        padding: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        min-height: 80px;
    }

    .logo-container {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
        overflow: hidden;
    }

    .sidebar-logo {
        width: 45px;
        height: 45px;
        min-width: 45px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .logo-text {
        font-weight: 700;
        font-size: 18px;
        color: var(--dark);
        white-space: nowrap;
        transition: opacity 0.3s;
    }

    .sidebar.collapsed .logo-text {
        opacity: 0;
        width: 0;
    }

    .sidebar-toggle-btn {
        width: 35px;
        height: 35px;
        min-width: 35px;
        border-radius: 8px;
        background: var(--light);
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
        color: var(--gray);
    }

    .sidebar-toggle-btn:hover {
        background: var(--primary);
        color: white;
        transform: scale(1.1);
    }

    /* Navigation Menu */
    .nav-menu {
        flex: 1;
        padding: 20px 10px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .nav-menu::-webkit-scrollbar {
        width: 6px;
    }

    .nav-menu::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.2);
        border-radius: 3px;
    }

    .nav-section {
        margin-bottom: 25px;
    }

    .nav-section-title {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--gray);
        padding: 0 15px;
        margin-bottom: 10px;
        transition: opacity 0.3s;
    }

    .sidebar.collapsed .nav-section-title {
        opacity: 0;
        height: 0;
        margin: 0;
        overflow: hidden;
    }

    .nav-item {
        display: flex;
        align-items: center;
        padding: 12px 15px;
        margin: 5px 0;
        border-radius: 10px;
        color: var(--gray);
        text-decoration: none;
        transition: all 0.3s;
        cursor: pointer;
        position: relative;
    }

    .nav-item:hover {
        background: var(--light);
        color: var(--primary);
        transform: translateX(5px);
    }

    .nav-item.active {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .nav-item.active:hover {
        transform: translateX(0);
    }

    .nav-icon {
        width: 24px;
        height: 24px;
        min-width: 24px;
        font-size: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        transition: margin 0.3s;
    }

    .sidebar.collapsed .nav-icon {
        margin-right: 0;
    }

    .nav-text {
        font-size: 14px;
        font-weight: 500;
        white-space: nowrap;
        flex: 1;
        transition: opacity 0.3s;
    }

    .sidebar.collapsed .nav-text {
        opacity: 0;
        width: 0;
    }

    .nav-badge {
        background: var(--primary);
        color: white;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 10px;
        transition: opacity 0.3s;
    }

    .sidebar.collapsed .nav-badge {
        opacity: 0;
        width: 0;
    }

    .nav-arrow {
        font-size: 16px;
        transition: transform 0.3s, opacity 0.3s;
    }

    .sidebar.collapsed .nav-arrow {
        opacity: 0;
    }

    .nav-item.has-submenu.open .nav-arrow {
        transform: rotate(90deg);
    }

    /* Submenu */
    .submenu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease;
        margin-left: 0;
    }

    .submenu.open {
        max-height: 500px;
    }

    .submenu-item {
        padding: 10px 15px 10px 50px;
        margin: 3px 0;
        border-radius: 8px;
        color: var(--gray);
        text-decoration: none;
        font-size: 13px;
        display: block;
        transition: all 0.3s;
    }

    .submenu-item:hover {
        background: var(--light);
        color: var(--primary);
        transform: translateX(5px);
    }

    .submenu-item.active {
        color: var(--primary);
        font-weight: 600;
        background: var(--light);
    }

    .sidebar.collapsed .submenu {
        display: none;
    }

    /* Sidebar Footer */
    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(0, 0, 0, 0.1);
    }

    .user-profile-sidebar {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
        border-radius: 10px;
        background: var(--light);
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
    }

    .user-profile-sidebar:hover {
        background: var(--primary);
    }

    .user-profile-sidebar:hover .user-name-sidebar,
    .user-profile-sidebar:hover .user-email-sidebar {
        color: white;
    }

    .user-avatar-sidebar {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--primary);
    }

    .user-info-sidebar {
        flex: 1;
        overflow: hidden;
        transition: opacity 0.3s;
    }

    .sidebar.collapsed .user-info-sidebar {
        opacity: 0;
        width: 0;
    }

    .user-name-sidebar {
        font-weight: 600;
        font-size: 14px;
        color: var(--dark);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-email-sidebar {
        font-size: 12px;
        color: var(--gray);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Tooltip for collapsed state */
    .nav-item::after {
        content: attr(data-tooltip);
        position: absolute;
        left: 100%;
        top: 50%;
        transform: translateY(-50%);
        margin-left: 10px;
        padding: 8px 12px;
        background: var(--dark);
        color: white;
        font-size: 12px;
        border-radius: 6px;
        white-space: nowrap;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s;
        z-index: 1001;
    }

    .sidebar.collapsed .nav-item:hover::after {
        opacity: 1;
    }

    .sidebar:not(.collapsed) .nav-item::after {
        display: none;
    }

    /* Adjust main content margin */
    body.has-sidebar .container {
        margin-left: var(--sidebar-width);
        transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body.has-sidebar.sidebar-collapsed .container {
        margin-left: var(--sidebar-collapsed);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar.mobile-visible {
            transform: translateX(0);
        }

        body.has-sidebar .container {
            margin-left: 0;
        }

        .mobile-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }
</style>

<!-- Mobile Toggle Button -->
<button class="mobile-toggle" onclick="toggleMobileSidebar()">☰</button>

<!-- Sidebar Overlay (Mobile) -->
<div class="sidebar-overlay" onclick="toggleMobileSidebar()"></div>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="logo-container">
            <div class="sidebar-logo">🎓</div>
            <span class="logo-text">Student Portal</span>
        </div>
        <button class="sidebar-toggle-btn" onclick="toggleSidebar()">
            <span id="toggleIcon">←</span>
        </button>
    </div>

    <!-- Navigation Menu -->
    <div class="nav-menu">
        <!-- Main Section -->
        <div class="nav-section">
            <div class="nav-section-title">Main</div>
            
            <a href="dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" data-tooltip="Dashboard">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Dashboard</span>
            </a>

            <a href="grades.php" class="nav-item <?php echo $current_page == 'grades.php' ? 'active' : ''; ?>" data-tooltip="Grades & Analytics">
                <span class="nav-icon">📈</span>
                <span class="nav-text">Grades & Analytics</span>
            </a>

            <a href="profile.php" class="nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>" data-tooltip="My Profile">
                <span class="nav-icon">👤</span>
                <span class="nav-text">My Profile</span>
            </a>
        </div>

        <!-- Academic Section -->
        <div class="nav-section">
            <div class="nav-section-title">Academic</div>
            
            <div class="nav-item has-submenu" data-tooltip="My Courses" onclick="toggleSubmenu(this)">
                <span class="nav-icon">📚</span>
                <span class="nav-text">My Courses</span>
                <span class="nav-arrow">›</span>
            </div>
            <div class="submenu">
                <a href="#" class="submenu-item">Current Semester</a>
                <a href="#" class="submenu-item">Past Courses</a>
                <a href="#" class="submenu-item">Course Materials</a>
            </div>

            <a href="#" class="nav-item" data-tooltip="Timetable">
                <span class="nav-icon">📅</span>
                <span class="nav-text">Timetable</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Assignments">
                <span class="nav-icon">📝</span>
                <span class="nav-text">Assignments</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Exams">
                <span class="nav-icon">📋</span>
                <span class="nav-text">Exams</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Library">
                <span class="nav-icon">📖</span>
                <span class="nav-text">Library</span>
            </a>
        </div>

        <!-- Services Section -->
        <div class="nav-section">
            <div class="nav-section-title">Services</div>
            
            <div class="nav-item has-submenu" data-tooltip="Finance" onclick="toggleSubmenu(this)">
                <span class="nav-icon">💰</span>
                <span class="nav-text">Finance</span>
                <span class="nav-arrow">›</span>
            </div>
            <div class="submenu">
                <a href="#" class="submenu-item">Fee Statement</a>
                <a href="#" class="submenu-item">Payment History</a>
                <a href="#" class="submenu-item">Pay Fees</a>
            </div>

            <a href="#" class="nav-item" data-tooltip="Messages">
                <span class="nav-icon">✉️</span>
                <span class="nav-text">Messages</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Announcements">
                <span class="nav-icon">📢</span>
                <span class="nav-text">Announcements</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Support">
                <span class="nav-icon">🎧</span>
                <span class="nav-text">Support</span>
            </a>
        </div>

        <!-- Settings Section -->
        <div class="nav-section">
            <div class="nav-section-title">Settings</div>
            
            <a href="#" class="nav-item" data-tooltip="Preferences">
                <span class="nav-icon">⚙️</span>
                <span class="nav-text">Preferences</span>
            </a>

            <a href="#" class="nav-item" data-tooltip="Help & FAQs">
                <span class="nav-icon">❓</span>
                <span class="nav-text">Help & FAQs</span>
            </a>
        </div>
    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <a href="profile.php" class="user-profile-sidebar">
            <img src="<?php echo isset($profile_photo) && file_exists('uploads/profiles/' . $profile_photo) ? 'uploads/profiles/' . $profile_photo : 'uploads/profiles/default-avatar.png'; ?>" 
                 alt="Profile" 
                 class="user-avatar-sidebar">
            <div class="user-info-sidebar">
                <div class="user-name-sidebar"><?php echo htmlspecialchars($user_name ?? 'Student'); ?></div>
                <div class="user-email-sidebar"><?php echo htmlspecialchars($email ?? 'student@portal.com'); ?></div>
            </div>
        </a>
    </div>
</nav>

<!-- Sidebar JavaScript -->
<script>
    // Add has-sidebar class to body
    document.body.classList.add('has-sidebar');

    // Toggle sidebar collapse/expand
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const toggleIcon = document.getElementById('toggleIcon');
        
        sidebar.classList.toggle('collapsed');
        document.body.classList.toggle('sidebar-collapsed');
        
        // Change toggle icon
        if (sidebar.classList.contains('collapsed')) {
            toggleIcon.textContent = '→';
        } else {
            toggleIcon.textContent = '←';
        }
        
        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    }

    // Toggle mobile sidebar
    function toggleMobileSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        
        sidebar.classList.toggle('mobile-visible');
        overlay.classList.toggle('active');
    }

    // Toggle submenu
    function toggleSubmenu(element) {
        const submenu = element.nextElementSibling;
        
        // Close all other submenus
        document.querySelectorAll('.nav-item.has-submenu').forEach(item => {
            if (item !== element) {
                item.classList.remove('open');
                item.nextElementSibling.classList.remove('open');
            }
        });
        
        // Toggle current submenu
        element.classList.toggle('open');
        submenu.classList.toggle('open');
    }

    // Close mobile sidebar when clicking a nav item
    document.querySelectorAll('.nav-item:not(.has-submenu), .submenu-item').forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                toggleMobileSidebar();
            }
        });
    });

    // Restore sidebar state from localStorage
    window.addEventListener('load', function() {
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            toggleSidebar();
        }
    });

    // Close mobile sidebar on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.remove('mobile-visible');
            overlay.classList.remove('active');
        }
    });
</script>