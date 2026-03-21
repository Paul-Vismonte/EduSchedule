<?php
// Admin-only student management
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

// Handle student addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_student') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $gradeLevel = trim($_POST['grade_level'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    // Validation
    if (empty($firstName)) {
        $errors[] = 'First name is required.';
    }
    if (empty($lastName)) {
        $errors[] = 'Last name is required.';
    }
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($studentId)) {
        $errors[] = 'Student ID is required.';
    }
    if (empty($gradeLevel)) {
        $errors[] = 'Grade level is required.';
    }

    if (!$errors) {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'A student with this email already exists.';
            } else {
                // Check if student ID already exists
                $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
                $stmt->execute([$studentId]);
                if ($stmt->fetch()) {
                    $errors[] = 'A student with this student ID already exists.';
                } else {
                    // Insert new student
                    $stmt = $pdo->prepare("
                        INSERT INTO students (first_name, last_name, email, student_id, grade_level, phone, address)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$firstName, $lastName, $email, $studentId, $gradeLevel, $phone, $address]);
                    $success = 'Student added successfully!';
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle student deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_student') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    
    if ($studentId > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$studentId]);
            $success = 'Student deleted successfully.';
        } catch (PDOException $e) {
            $errors[] = 'Failed to delete student: ' . $e->getMessage();
        }
    }
}

// Fetch all students
try {
    $stmt = $pdo->query("
        SELECT id, first_name, last_name, email, student_id, grade_level, phone, address, created_at
        FROM students 
        ORDER BY last_name, first_name
    ");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Failed to fetch students: ' . $e->getMessage();
    $students = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin • Student Management</title>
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
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .students-table {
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
                    <div class="menu-divider"></div>
                    <a href="admin_logout.php">Log out</a>
                </div>
            </div>
        </div>
    </header>

    <main class="admin-container">
        <h1>Student Management</h1>
        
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

        <!-- Add Student Form -->
        <div class="form-section">
            <h2>Add New Student</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_student">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="student_id">Student ID *</label>
                        <input type="text" id="student_id" name="student_id" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="grade_level">Grade Level *</label>
                        <input type="text" id="grade_level" name="grade_level" placeholder="e.g., Grade 10, 11th Grade, Senior" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" placeholder="Enter student address"></textarea>
                </div>
                
                <button type="submit" class="btn">Add Student</button>
            </form>
        </div>

        <!-- Students List -->
        <div class="students-table">
            <h2 style="padding: 20px 20px 0 20px;">Registered Students</h2>
            
            <?php if (empty($students)): ?>
                <div class="empty-state">
                    <p>No students registered yet.</p>
                    <p>Use the form above to add the first student.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Grade</th>
                            <th>Phone</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['grade_level']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?: 'N/A'); ?></td>
                                <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                            <input type="hidden" name="action" value="delete_student">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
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
