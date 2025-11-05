<?php
/**
 * Navigation Component
 * Task Manager Hub - PHP + MySQL Version
 */

// Get current page for active navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$userEmail = getCurrentUserEmail();
$userName = explode('@', $userEmail)[0]; // Get username from email
?>

<nav class="main-nav">
    <div class="nav-container">
        <div class="nav-brand">
            <i class="fas fa-tasks"></i>
            <span>Task Manager Hub</span>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-item <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="tasks.php" class="nav-item <?php echo $currentPage === 'tasks' ? 'active' : ''; ?>">
                <i class="fas fa-check-square"></i>
                <span>My Tasks</span>
            </a>
            
            <a href="team-tasks.php" class="nav-item <?php echo $currentPage === 'team-tasks' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Team Tasks</span>
            </a>
            
            <a href="time-tracker.php" class="nav-item <?php echo $currentPage === 'time-tracker' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i>
                <span>Time Tracker</span>
            </a>
            
            <a href="quick-access.php" class="nav-item <?php echo $currentPage === 'quick-access' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i>
                <span>Quick Access</span>
            </a>
            
            <a href="notes.php" class="nav-item <?php echo $currentPage === 'notes' ? 'active' : ''; ?>">
                <i class="fas fa-sticky-note"></i>
                <span>Notes</span>
            </a>
            
            <div class="nav-dropdown">
                <a href="#" class="nav-item dropdown-toggle">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($userName); ?></span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <div class="dropdown-menu">
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user-edit"></i>
                        Profile Settings
                    </a>
                    <a href="settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i>
                        App Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
        
        <div class="nav-toggle">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
</nav>

<style>
    .main-nav {
        background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.1));
        backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(255,255,255,0.2);
        position: sticky;
        top: 0;
        z-index: 1000;
        padding: 0;
    }

    .nav-container {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 2rem;
    }

    .nav-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        color: white;
        font-size: 1.25rem;
        font-weight: 600;
        text-decoration: none;
    }

    .nav-brand i {
        color: #72AEC8;
        font-size: 1.5rem;
    }

    .nav-menu {
        display: flex;
        align-items: center;
        gap: 2rem;
    }

    .nav-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        padding: 0.75rem 1rem;
        border-radius: 25px;
        transition: all 0.3s ease;
        font-weight: 500;
        position: relative;
    }

    .nav-item:hover {
        color: white;
        background: rgba(255,255,255,0.1);
        transform: translateY(-2px);
    }

    .nav-item.active {
        color: white;
        background: linear-gradient(45deg, #72AEC8, #5a9ab8);
        box-shadow: 0 4px 15px rgba(114, 174, 200, 0.3);
    }

    .nav-item i {
        font-size: 1.1rem;
    }

    .nav-dropdown {
        position: relative;
    }

    .dropdown-toggle {
        cursor: pointer;
    }

    .dropdown-toggle .fa-chevron-down {
        font-size: 0.8rem;
        margin-left: 4px;
        transition: transform 0.3s ease;
    }

    .nav-dropdown:hover .dropdown-toggle .fa-chevron-down {
        transform: rotate(180deg);
    }

    .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.1));
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: 15px;
        min-width: 200px;
        padding: 0.5rem 0;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.3s ease;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    .nav-dropdown:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        color: rgba(255,255,255,0.8);
        text-decoration: none;
        padding: 0.75rem 1.25rem;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }

    .dropdown-item:hover {
        color: white;
        background: rgba(255,255,255,0.1);
    }

    .dropdown-divider {
        height: 1px;
        background: rgba(255,255,255,0.2);
        margin: 0.5rem 0;
    }

    .nav-toggle {
        display: none;
        flex-direction: column;
        cursor: pointer;
        gap: 4px;
    }

    .nav-toggle span {
        width: 25px;
        height: 3px;
        background: white;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    @media (max-width: 768px) {
        .nav-container {
            padding: 1rem;
        }

        .nav-menu {
            position: fixed;
            top: 80px;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.1));
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            flex-direction: column;
            padding: 1rem;
            gap: 0.5rem;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-20px);
            transition: all 0.3s ease;
        }

        .nav-menu.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .nav-toggle {
            display: flex;
        }

        .nav-item {
            width: 100%;
            justify-content: center;
            padding: 1rem;
        }

        .dropdown-menu {
            position: static;
            opacity: 1;
            visibility: visible;
            transform: none;
            background: rgba(255,255,255,0.05);
            margin-top: 0.5rem;
        }
    }
</style>

<script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function() {
        const navToggle = document.querySelector('.nav-toggle');
        const navMenu = document.querySelector('.nav-menu');
        
        if (navToggle && navMenu) {
            navToggle.addEventListener('click', function() {
                navMenu.classList.toggle('active');
            });
        }
    });
</script>