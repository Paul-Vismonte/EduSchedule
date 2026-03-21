<?php
// Teacher student view - read-only, grouped by subject
// Session configuration for InfinityFree
ini_set('session.save_path', '/tmp');
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);
ini_set('session.gc_maxlifetime', 1440);
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/db_connect_infinityfree.php';

$errors = [];
$success = null;
$teacherId = $_SESSION['teacher_id'];

// Handle adding notes to student assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_notes') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    if ($assignmentId > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE teacher_student_assignments SET notes = ? WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$notes, $assignmentId, $teacherId]);
            $success = 'Notes updated successfully!';
        } catch (PDOException $e) {
            $errors[] = 'Failed to update notes: ' . $e->getMessage();
        }
    }
}

// Fetch teacher's assigned students by subject
try {
    $stmt = $pdo->prepare("
        SELECT 
            tsa.id as assignment_id,
            s.id as student_id,
            s.first_name,
            s.last_name,
            s.email,
            s.student_id,
            s.grade_level,
            s.phone,
            s.address,
            subj.name as subject_name,
            subj.code as subject_code,
            tsa.notes,
            tsa.assigned_at
        FROM teacher_student_assignments tsa
        JOIN students s ON tsa.student_id = s.id
        LEFT JOIN subjects subj ON tsa.subject_id = subj.id
        WHERE tsa.teacher_id = ?
        ORDER BY subj.name, s.last_name, s.first_name
    ");
    $stmt->execute([$teacherId]);
    $assignedStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Failed to fetch students: ' . $e->getMessage();
    $assignedStudents = [];
}

// Group students by subject
$studentsBySubject = [];
foreach ($assignedStudents as $student) {
    $subjectName = $student['subject_name'] ?: 'General';
    if (!isset($studentsBySubject[$subjectName])) {
        $studentsBySubject[$subjectName] = [];
    }
    $studentsBySubject[$subjectName][] = $student;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students - EduSchedule</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="nav.css?v=<?php echo time(); ?>">
    <style>
        .students-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .section-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .subject-section {
            margin-bottom: 30px;
        }
        
        .subject-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .subject-title {
            font-size: 20px;
            font-weight: 600;
        }
        
        .student-count {
            background: rgba(255,255,255,0.2);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .student-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .student-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .student-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .student-info {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .student-info span {
            display: block;
            margin-bottom: 4px;
        }
        
        .subject-badge {
            background: #007bff;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
            margin-top: 8px;
        }
        
        .notes-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #dee2e6;
        }
        
        .notes-text {
            font-size: 13px;
            color: #555;
            font-style: italic;
            margin-bottom: 8px;
        }
        
        .btn {
            background: #007bff;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            margin-right: 8px;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #545b62;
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
            background: linear-gradient(135deg, #007bff, #0056b3);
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

    <main class="students-container">
        <h1>My Students</h1>
        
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
                <div class="stat-number"><?php echo count($assignedStudents); ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($studentsBySubject); ?></div>
                <div class="stat-label">Subjects</div>
            </div>
        </div>

        <!-- Students by Subject -->
        <?php if (empty($studentsBySubject)): ?>
            <div class="section-card">
                <div class="empty-state">
                    <h2>No Students Assigned</h2>
                    <p>You don't have any students assigned to you yet.</p>
                    <p>Contact an administrator to get students assigned to your classes.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($studentsBySubject as $subjectName => $students): ?>
                <div class="subject-section">
                    <div class="subject-header">
                        <div class="subject-title"><?php echo htmlspecialchars($subjectName); ?></div>
                        <div class="student-count"><?php echo count($students); ?> students</div>
                    </div>
                    
                    <div class="student-grid">
                        <?php foreach ($students as $student): ?>
                            <div class="student-card">
                                <div class="student-name">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </div>
                                <div class="student-info">
                                    <span><strong>ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></span>
                                    <span><strong>Grade:</strong> <?php echo htmlspecialchars($student['grade_level']); ?></span>
                                    <span><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></span>
                                    <?php if ($student['phone']): ?>
                                        <span><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone']); ?></span>
                                    <?php endif; ?>
                                    <span><strong>Assigned:</strong> <?php echo date('M j, Y', strtotime($student['assigned_at'])); ?></span>
                                </div>
                                
                                <?php if ($student['subject_name']): ?>
                                    <div class="subject-badge">
                                        <?php echo htmlspecialchars($student['subject_name']); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($student['notes']): ?>
                                    <div class="notes-section">
                                        <div class="notes-text">
                                            "<?php echo htmlspecialchars($student['notes']); ?>"
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div style="margin-top: 12px;">
                                    <button class="btn btn-secondary" onclick="editNotes(<?php echo $student['assignment_id']; ?>, '<?php echo htmlspecialchars($student['notes']); ?>')">Edit Notes</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <!-- Edit Notes Modal -->
    <div id="notesModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%;">
            <h3>Edit Student Notes</h3>
            <form method="POST" id="notesForm">
                <input type="hidden" name="action" value="update_notes">
                <input type="hidden" id="assignment_id" name="assignment_id">
                
                <div class="form-group">
                    <label for="modal_notes">Notes</label>
                    <textarea id="modal_notes" name="notes" rows="4" placeholder="Add notes about this student..."></textarea>
                </div>
                
                <div>
                    <button type="submit" class="btn">Save Notes</button>
                    <button type="button" class="btn btn-secondary" onclick="closeNotesModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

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

        // Notes modal functions
        function editNotes(assignmentId, currentNotes) {
            document.getElementById('assignment_id').value = assignmentId;
            document.getElementById('modal_notes').value = currentNotes || '';
            document.getElementById('notesModal').style.display = 'block';
        }

        function closeNotesModal() {
            document.getElementById('notesModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('notesModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeNotesModal();
            }
        });
    </script>
</body>
</html>
