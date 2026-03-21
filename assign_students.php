<?php
// Admin student assignment management
require_once __DIR__ . '/config/db_connect_infinityfree.php';

// Session configuration for InfinityFree
ini_set('session.save_path', '/tmp');
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);
ini_set('session.gc_maxlifetime', 1440);
ini_set('session.save_path', '/tmp');
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

$errors = [];
$success = null;

// Handle student assignment to teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_student') {
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    if ($teacherId <= 0) {
        $errors[] = 'Please select a teacher.';
    } elseif ($studentId <= 0) {
        $errors[] = 'Please select a student.';
    } else {
        try {
            // Check if assignment already exists
            $stmt = $pdo->prepare("SELECT id FROM teacher_student_assignments WHERE teacher_id = ? AND student_id = ?");
            $stmt->execute([$teacherId, $studentId]);
            if ($stmt->fetch()) {
                $errors[] = 'This student is already assigned to this teacher.';
            } else {
                // Insert new assignment
                $stmt = $pdo->prepare("
                    INSERT INTO teacher_student_assignments (teacher_id, student_id, subject_id, notes)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$teacherId, $studentId, $subjectId ?: null, $notes]);
                $success = 'Student assigned to teacher successfully!';
            }
        } catch (PDOException $e) {
            $errors[] = 'Failed to assign student: ' . $e->getMessage();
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
        } catch (PDOException $e) {
            $errors[] = 'Failed to remove assignment: ' . $e->getMessage();
        }
    }
}

// Fetch data
try {
    // Get all approved teachers
    $stmt = $pdo->query("
        SELECT id, first_name, last_name, email 
        FROM teachers 
        WHERE is_approved = 1 
        ORDER BY last_name, first_name
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all students
    $stmt = $pdo->query("SELECT id, first_name, last_name, student_id, grade_level FROM students ORDER BY last_name, first_name");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all subjects
    $stmt = $pdo->query("SELECT id, name, code FROM subjects ORDER BY name");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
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
    
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
    $teachers = $students = $subjects = $assignments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin • Student Assignments</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="nav.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .form-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }
        
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-success:hover {
            background: #1e7e34;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .assignments-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .actions {
            display: flex;
            gap: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body class="admin-dashboard">
    <header class="topbar">
        <div class="brand">EduSchedule Admin</div>
        <div class="top-actions">
            <div class="avatar-dropdown">
                <button class="avatar-btn" id="avatarToggleAdmin">
                    <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                </button>
                <div class="avatar-menu" id="avatarMenuAdmin">
                    <div class="menu-profile">
                        <div class="mp-avatar">
                            <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                        </div>
                        <div class="mp-info">
                            <div class="mp-name"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></div>
                            <div class="mp-role">Administrator</div>
                        </div>
                    </div>
                    <div class="menu-divider"></div>
                    <a href="admin_dashboard.php">Dashboard</a>
                    <a href="SchedulingAdmin.php">Add Schedule</a>
                    <a href="AdminSchedules.php">View Schedules</a>
                    <a href="add_students.php">Add Student</a>
                    <a href="assign_students.php">Assign Students</a>
                    <div class="menu-divider"></div>
                    <a href="admin_logout.php">Log out</a>
                </div>
            </div>
        </div>
    </header>

    <main class="admin-container">
        <h1>Student Assignments</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <?php echo htmlspecialchars($error); ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($assignments); ?></div>
                <div class="stat-label">Total Assignments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($teachers); ?></div>
                <div class="stat-label">Active Teachers</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($students); ?></div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>

        <!-- Assign Student Form -->
        <div class="form-section">
            <h2>Assign Student to Teacher</h2>
            <form method="POST">
                <input type="hidden" name="action" value="assign_student">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="teacher_id">Teacher *</label>
                        <select id="teacher_id" name="teacher_id" required>
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['id']; ?>">
                                    <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_id">Student *</label>
                        <select id="student_id" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?> 
                                    (<?php echo htmlspecialchars($student['student_id']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject_id">Subject (Optional)</label>
                        <select id="subject_id" name="subject_id">
                            <option value="">No specific subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo htmlspecialchars($subject['name'] . ' (' . $subject['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="notes">Assignment Notes</label>
                    <textarea id="notes" name="notes" placeholder="Add notes about this assignment..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">Assign Student</button>
            </form>
        </div>

        <!-- Current Assignments -->
        <div class="assignments-table">
            <h2 style="padding: 20px 20px 0 20px;">Current Assignments</h2>
            
            <?php if (empty($assignments)): ?>
                <div class="empty-state">
                    <p>No student assignments found.</p>
                    <p>Use the form above to assign students to teachers.</p>
                </div>
            <?php else: ?>
                <table class="table">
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
                                <td>
                                    <div class="actions">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Remove this assignment?');">
                                            <input type="hidden" name="action" value="remove_assignment">
                                            <input type="hidden" name="assignment_id" value="<?php echo $assignment['assignment_id']; ?>">
                                            <button type="submit" class="btn btn-danger">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Toggle menu on click
        const avatarToggle = document.getElementById('avatarToggleAdmin');
        const avatarMenu = document.getElementById('avatarMenuAdmin');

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
