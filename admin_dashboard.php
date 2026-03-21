<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

ini_set('session.save_path', '/tmp');
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

require_once 'config/db_connect_infinityfree.php';

// Handle teacher approval/rejection/deny
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['teacher_id'])) {
    $teacher_id = (int)$_POST['teacher_id'];
    $action = $_POST['action'];
    
    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE teachers SET is_approved = 1, approved_at = NOW(), approved_by = ?, denied_at = NULL, denied_by = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id'], $teacher_id]);
            $success = 'Teacher account approved successfully.';
        } elseif ($action === 'deny') {
            $stmt = $pdo->prepare("UPDATE teachers SET is_approved = 0, denied_at = NOW(), denied_by = ?, approved_at = NULL, approved_by = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id'], $teacher_id]);
            $success = 'Teacher registration has been denied.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ? AND is_approved = 0");
            $stmt->execute([$teacher_id]);
            $success = 'Teacher registration has been permanently deleted.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to process request. Please try again.';
        error_log($e->getMessage());
    }
}

// Fetch all teachers with approval status
$pending_teachers = [];
$approved_teachers = [];
$denied_teachers = [];

try {
    // Get pending teachers (not approved or denied yet)
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, created_at 
                         FROM teachers 
                         WHERE is_approved = 0 AND denied_at IS NULL 
                         ORDER BY created_at ASC");
    $pending_teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get approved teachers
    $stmt = $pdo->query("SELECT t.id, t.first_name, t.last_name, t.email, t.created_at, t.approved_at, a.username as approved_by 
                         FROM teachers t 
                         LEFT JOIN admins a ON t.approved_by = a.id 
                         WHERE t.is_approved = 1 
                         ORDER BY t.approved_at DESC");
    $approved_teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get denied teachers
    $stmt = $pdo->query("SELECT t.id, t.first_name, t.last_name, t.email, t.created_at, t.denied_at, a.username as denied_by 
                         FROM teachers t 
                         LEFT JOIN admins a ON t.denied_by = a.id 
                         WHERE t.denied_at IS NOT NULL 
                         ORDER BY t.denied_at DESC");
    $denied_teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Failed to fetch teacher data. Please try again later.';
    error_log($e->getMessage());
}

// Fetch student assignment data
try {
    // Get all current assignments
    $stmt = $pdo->query("
        SELECT 
            tsa.id as assignment_id,
            tsa.notes,
            tsa.assigned_at,
            t.first_name as teacher_first_name,
            t.last_name as teacher_last_name,
            s.first_name as student_first_name,
            s.last_name as student_last_name,
            s.student_id,
            s.grade_level,
            subj.name as subject_name
        FROM teacher_student_assignments tsa
        JOIN teachers t ON tsa.teacher_id = t.id
        JOIN students s ON tsa.student_id = s.id
        LEFT JOIN subjects subj ON tsa.subject_id = subj.id
        ORDER BY t.last_name, s.last_name, subj.name
    ");
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all approved teachers for assignment form
    $stmt = $pdo->query("
        SELECT id, first_name, last_name, email 
        FROM teachers 
        WHERE is_approved = 1 
        ORDER BY last_name, first_name
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all students for assignment form
    $stmt = $pdo->query("SELECT id, first_name, last_name, student_id, grade_level FROM students ORDER BY last_name, first_name");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all subjects for assignment form
    $stmt = $pdo->query("SELECT id, name, code FROM subjects ORDER BY name");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $assignments = $teachers = $students = $subjects = [];
}

// Handle student assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_student') {
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $subjectName = trim($_POST['subject_name'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    if ($teacherId > 0 && $studentId > 0) {
        try {
            // Check if assignment already exists
            $stmt = $pdo->prepare("SELECT id FROM teacher_student_assignments WHERE teacher_id = ? AND student_id = ?");
            $stmt->execute([$teacherId, $studentId]);
            if ($stmt->fetch()) {
                $error = 'This student is already assigned to this teacher.';
            } else {
                $subjectId = null;
                
                // If subject name provided, try to find existing subject or create new one
                if (!empty($subjectName)) {
                    // Try to find existing subject
                    $stmt = $pdo->prepare("SELECT id FROM subjects WHERE name = ? OR code = ? LIMIT 1");
                    $stmt->execute([$subjectName, $subjectName]);
                    $subject = $stmt->fetch();
                    
                    if ($subject) {
                        $subjectId = $subject['id'];
                    } else {
                        // Create new subject
                        $subjectCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', substr($subjectName, 0, 10)));
                        if (empty($subjectCode)) {
                            $subjectCode = 'SUBJ' . rand(100, 999);
                        }
                        
                        $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
                        $stmt->execute([$subjectName, $subjectCode, 'Auto-created from student assignment']);
                        $subjectId = $pdo->lastInsertId();
                    }
                }
                
                // Insert new assignment
                $stmt = $pdo->prepare("
                    INSERT INTO teacher_student_assignments (teacher_id, student_id, subject_id, notes)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$teacherId, $studentId, $subjectId, $notes]);
                $success = 'Student assigned to teacher successfully!';
                
                // Refresh data
                header('Location: admin_dashboard.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = 'Failed to assign student: ' . $e->getMessage();
        }
    }
}

// Handle removing assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_assignment') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    
    if ($assignmentId > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM teacher_student_assignments WHERE id = ?");
            $stmt->execute([$assignmentId]);
            $success = 'Assignment removed successfully!';
            
            // Refresh data
            header('Location: admin_dashboard.php');
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to remove assignment: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduSchedule</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="nav.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="admin-dashboard">
    <header class="topbar">
        <div class="brand">EduSchedule Admin</div>
        <div class="top-actions">
            <div class="avatar-dropdown">
                <button class="avatar-btn" id="avatarToggleAdmin">
                    <?php
                        $adminInitial = 'A';
                        if (isset($_SESSION['admin_username']) && $_SESSION['admin_username'] !== '') {
                            $adminInitial = strtoupper(substr($_SESSION['admin_username'], 0, 1));
                        }
                        echo $adminInitial;
                    ?>
                </button>
                <div class="avatar-menu" id="avatarMenuAdmin">
                    <div class="menu-profile">
                        <div class="mp-avatar"><?php echo $adminInitial; ?></div>
                        <div class="mp-info">
                            <div class="mp-name"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
                            <div class="mp-role">Administrator</div>
                        </div>
                    </div>
                    <div class="menu-divider"></div>
                    <a href="SchedulingAdmin.php">Add Schedule</a>
                    <a href="AdminSchedules.php">View Schedules</a>
                    <a href="add_students.php">Add Student</a>
                    <a href="assign_students.php">Assign Students</a>
                    <a href="#">Settings</a>
                    <div class="menu-divider"></div>
                    <a href="admin_logout.php">Log out</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Stats Cards Section (moved to top) -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(16, 185, 129, 0.1);">
                    <i class="fas fa-chalkboard-teacher" style="color: #10b981;"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Teachers</h3>
                    <p><?php echo count($approved_teachers); ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(244, 63, 94, 0.1);">
                    <i class="fas fa-user-clock" style="color: #f43f5e;"></i>
                </div>
                <div class="stat-content">
                    <h3>Pending Approvals</h3>
                    <p><?php echo count($pending_teachers); ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(139, 92, 246, 0.1);">
                    <i class="fas fa-user-times" style="color: #8b5cf6;"></i>
                </div>
                <div class="stat-content">
                    <h3>Denied Accounts</h3>
                    <p><?php echo count($denied_teachers); ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: rgba(99, 102, 241, 0.1);">
                    <i class="fas fa-calendar-alt" style="color: #6366f1;"></i>
                </div>
                <div class="stat-content">
                    <h3>New This Month</h3>
                    <p>
                    <?php 
                        $thisMonth = date('Y-m-01');
                        $newThisMonth = array_filter($approved_teachers, function($teacher) use ($thisMonth) {
                            return strtotime($teacher['created_at']) >= strtotime($thisMonth);
                        });
                        echo count($newThisMonth);
                    ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Approved Teachers Section -->
        <div class="dashboard-section" id="approved-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-user-check"></i>
                    Approved Teachers
                    <span class="badge"><?php echo count($approved_teachers); ?></span>
                    <i class="fas fa-chevron-down toggle-icon"></i>
                </h2>
            </div>
            <div class="section-content">
                <?php if (empty($approved_teachers)): ?>
                    <div class="no-approved">No approved teachers yet.</div>
                <?php else: ?>
                    <div class="approved-teachers">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Approved On</th>
                                    <th>Approved By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($approved_teachers as $teacher): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                        <td><?php echo $teacher['approved_at'] ? date('M j, Y', strtotime($teacher['approved_at'])) : 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($teacher['approved_by'] ?? 'System'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Denied Accounts Section -->
        <div class="dashboard-section" id="denied-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-user-times"></i>
                    Denied Accounts
                    <span class="badge"><?php echo count($denied_teachers); ?></span>
                    <i class="fas fa-chevron-down toggle-icon"></i>
                </h2>
            </div>
            <div class="section-content">
                <?php if (empty($denied_teachers)): ?>
                    <div class="no-denied">No denied accounts found.</div>
                <?php else: ?>
                    <div class="denied-teachers">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Registered On</th>
                                    <th>Denied On</th>
                                    <th>Denied By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($denied_teachers as $teacher): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($teacher['created_at'])); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($teacher['denied_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['denied_by'] ?? 'System'); ?></td>
                                        <td class="actions">
                                            <form method="post" style="display: inline-block;">
                                                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn-approve"><i class="fas fa-check"></i> Approve</button>
                                            </form>
                                            <form method="post" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to permanently delete this denied registration? This cannot be undone.');">
                                                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button type="submit" class="btn-reject"><i class="fas fa-trash"></i> Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Approvals Section -->
        <div class="dashboard-section" id="pending-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-user-clock"></i>
                    Pending Teacher Approvals
                    <span class="badge"><?php echo count($pending_teachers); ?></span>
                    <i class="fas fa-chevron-down toggle-icon"></i>
                </h2>
            </div>
            <div class="section-content">
                <?php if (empty($pending_teachers)): ?>
                    <div class="no-pending">No pending teacher approvals.</div>
                <?php else: ?>
                    <div class="pending-teachers">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Registered On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_teachers as $teacher): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($teacher['created_at'])); ?></td>
                                        <td class="actions">
                                            <form method="post" style="display: inline-block;">
                                                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn-approve"><i class="fas fa-check"></i> Approve</button>
                                            </form>
                                            <form method="post" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to deny this teacher registration? The teacher will be moved to the denied accounts section.');">
                                                <input type="hidden" name="teacher_id" value="<?php echo $teacher['id']; ?>">
                                                <input type="hidden" name="action" value="deny">
                                                <button type="submit" class="btn-deny"><i class="fas fa-times"></i> Deny</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Student Assignments Section -->
        <div class="dashboard-section" id="assignments-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-users"></i>
                    Student Assignments
                    <span class="badge"><?php echo count($assignments); ?></span>
                    <i class="fas fa-chevron-down toggle-icon"></i>
                </h2>
            </div>
            <div class="section-content">
                <!-- Assignment Form -->
                <div class="assignment-form" style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <h3 style="margin-bottom: 15px; color: #333;">Assign Student to Teacher</h3>
                    <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
                        <input type="hidden" name="action" value="assign_student">
                        
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Teacher *</label>
                            <select name="teacher_id" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <option value="">Select Teacher</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Student *</label>
                            <select name="student_id" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student['id']; ?>">
                                        <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                                        (<?php echo htmlspecialchars($student['student_id']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Subject</label>
                            <input type="text" name="subject_name" placeholder="e.g., Mathematics, Physics, Chemistry" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        
                        <div style="grid-column: 1 / -1;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Notes</label>
                            <textarea name="notes" placeholder="Add notes about this assignment..." style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; resize: vertical; min-height: 60px;"></textarea>
                        </div>
                        
                        <div style="grid-column: 1 / -1;">
                            <button type="submit" class="btn-approve" style="background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
                                <i class="fas fa-plus"></i> Assign Student
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Current Assignments -->
                <?php if (empty($assignments)): ?>
                    <div class="no-approved" style="text-align: center; padding: 40px; color: #6c757d;">
                        <i class="fas fa-users" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>No student assignments found.</p>
                        <p>Use the form above to assign students to teachers.</p>
                    </div>
                <?php else: ?>
                    <div class="assignments-table">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Teacher</th>
                                    <th>Student</th>
                                    <th>Student ID</th>
                                    <th>Grade</th>
                                    <th>Subject</th>
                                    <th>Assigned</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $assignment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($assignment['teacher_first_name'] . ' ' . $assignment['teacher_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['student_first_name'] . ' ' . $assignment['student_last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['student_id']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['grade_level']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['subject_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($assignment['assigned_at'])); ?></td>
                                        <td class="actions">
                                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('Remove this assignment?');">
                                                <input type="hidden" name="action" value="remove_assignment">
                                                <input type="hidden" name="assignment_id" value="<?php echo $assignment['assignment_id']; ?>">
                                                <button type="submit" class="btn-deny" style="background: #dc3545; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer;">
                                                    <i class="fas fa-trash"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Include JavaScript -->
    <script src="js/admin.js"></script>
    <script>
      (function() {
        const btn = document.getElementById('avatarToggleAdmin');
        const menu = document.getElementById('avatarMenuAdmin');
        if (!btn || !menu) return;

        function closeMenu() { menu.classList.remove('show'); btn.setAttribute('aria-expanded', 'false'); }
        function toggleMenu() {
          const open = menu.classList.toggle('show');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        btn.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          toggleMenu();
        });

        // Close when clicking a link inside the menu
        menu.addEventListener('click', function(e) {
          if (e.target.closest('a')) closeMenu();
        });

        // Close on outside click
        document.addEventListener('click', function(e) {
          if (!menu.contains(e.target) && !btn.contains(e.target)) closeMenu();
        });

        // Close on Escape
        document.addEventListener('keydown', function(e) {
          if (e.key === 'Escape') closeMenu();
        });
      })();
    </script>
</body>
</html>
