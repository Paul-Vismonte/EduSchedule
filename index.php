<?php
// Session configuration for InfinityFree
ini_set('session.save_path', '/tmp');
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);
ini_set('session.gc_maxlifetime', 1440);
session_start();

// Check if user is logged in
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/db_connect_infinityfree.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSchedule - Teacher's Scheduling Assistant</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="nav.css?v=<?php echo time(); ?>">
    <style>
        /* Hide hover-open on small screens, force JS toggle */
        @media (max-width: 768px) {
            .avatar-dropdown:hover .avatar-menu {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="topbar">
        <div class="brand">EduSchedule</div>

        <div class="top-actions">

            <!-- Avatar Dropdown -->
            <div class="avatar-dropdown">
                <button class="avatar-btn" id="avatarToggle">
                    <?php
                        if (isset($_SESSION['teacher_name'])) {
                            echo strtoupper(substr($_SESSION['teacher_name'], 0, 1));
                        } else {
                            echo "T";
                        }
                    ?>
                </button>

                <!-- Dropdown Menu -->
                <div class="avatar-menu" id="avatarMenu">
                    <div class="menu-profile">
                        <div class="mp-avatar">
                            <?php
                                if (isset($_SESSION['teacher_name'])) {
                                    echo strtoupper(substr($_SESSION['teacher_name'], 0, 1));
                                } else {
                                    echo "T";
                                }
                            ?>
                        </div>
                        <div class="mp-info">
                            <div class="mp-name">
                                <?php echo htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?>
                            </div>
                            <div class="mp-role">Educator</div>
                        </div>
                    </div>

                    <div class="menu-divider"></div>
                    <a href="profile.php">Profile</a>
                    <a href="MySchedule.php">My Schedule</a>
                    <a href="Students.php">My Students</a>
                    <a href="settings.php"> Settings</a>
                    <div class="menu-divider"></div>
                    <?php if (isset($_SESSION['teacher_id'])): ?>
                        <a href="logout.php">Log out</a>
                    <?php else: ?>
                        <a href="login.php">Log in</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Welcome Section -->
<section class="welcome">
    <h1>
        Welcome back, 
        <?php echo htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?>
    </h1>
    <p>
        Manage your class schedule, student appointments, 
        and teaching calendar in one place.
    </p>
</section>

<!-- Quick Actions -->
<section class="quick-actions">
    <a class="action-btn" href="MySchedule.php" title="See your upcoming classes and events">
        <span class="icon">📅</span>
        <span>View Schedule</span>
    </a>

    <a class="action-btn" href="Students.php" title="See your upcoming classes and events">
        <span class="icon">🧑‍🎓</span>
        <span>View Student List</span>
    </a>
</section>

<!-- Footer -->
<footer>
    <p>&copy; <?php echo date('Y'); ?> EduSchedule Pro. All rights reserved.</p>
</footer>

    <script>
        // Toggle menu on click
        const avatarToggle = document.getElementById('avatarToggle');
        const avatarMenu = document.getElementById('avatarMenu');

        avatarToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            avatarMenu.classList.toggle('show');
        });

        // Close when clicking outside
        document.addEventListener('click', (e) => {
            if (!avatarMenu.contains(e.target) && !avatarToggle.contains(e.target)) {
                avatarMenu.classList.remove('show');
            }
        });
    </script>
</body>
</html>
