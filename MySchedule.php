<?php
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

$teacherId = (int)$_SESSION['teacher_id'];
$teacherEmail = '';

// Get teacher's email
try {
    $stmt = $pdo->prepare('SELECT email FROM teachers WHERE id = ?');
    $stmt->execute([$teacherId]);
    $teacherData = $stmt->fetch(PDO::FETCH_ASSOC);
    $teacherEmail = $teacherData['email'] ?? '';
} catch (PDOException $e) {
    // Email not critical, continue without it
}

$errors = [];

//# Initialize schedules variable
$schedules = [];
$schedules_by_day = [];
$time_slots = [];
try {
    if (!$pdo || !($pdo instanceof PDO)) {
        throw new Exception('Database connection not available.');
    }

    $query = 'SELECT s.id, s.date, s.start_time, s.end_time, s.title, s.notes,
                subj.name AS subject_name, subj.code AS subject_code,
                room.name AS classroom_name, room.capacity AS classroom_capacity,
                DAYOFWEEK(s.date) as day_of_week
         FROM schedules s
         LEFT JOIN subjects subj ON s.subject_id = subj.id
         LEFT JOIN classrooms room ON s.classroom_id = room.id
         WHERE s.teacher_id = ?
         ORDER BY s.date ASC, s.start_time ASC';

    $stmt = $pdo->prepare($query);
    if (!$stmt) {
        throw new Exception('Failed to prepare database query.');
    }

    $stmt->execute([$teacherId]);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group schedules by day of week and time
    foreach ($schedules as $schedule) {
        $day_of_week = $schedule['day_of_week'];
        $start_time = $schedule['start_time'];
        
        if (!isset($schedules_by_day[$day_of_week])) {
            $schedules_by_day[$day_of_week] = [];
        }
        if (!isset($schedules_by_day[$day_of_week][$start_time])) {
            $schedules_by_day[$day_of_week][$start_time] = [];
        }
        
        $schedules_by_day[$day_of_week][$start_time][] = $schedule;
        
        // Collect all unique time slots
        if (!in_array($start_time, $time_slots)) {
            $time_slots[] = $start_time;
        }
    }
    
    // Sort time slots
    sort($time_slots);
    
} catch (PDOException $e) {
    $errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
} catch (Exception $e) {
    $errors[] = 'Error loading schedules: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>My Schedule - EduSchedule</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="nav.css?v=<?php echo time(); ?>">
    <style>
        .schedule-page {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        .schedule-header {
            text-align: center;
            margin-bottom: 48px;
        }

        .schedule-title {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            font-weight: 900;
            background: linear-gradient(135deg, var(--text-primary) 0%, var(--primary-color) 50%, var(--text-primary) 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 16px;
            letter-spacing: -0.02em;
        }

        .schedule-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

>        .schedule-grid {
            display: grid;
            grid-template-columns: 100px repeat(7, 1fr);
            gap: 1px;
            background: #e5e7eb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            width: 100%;
        }

        .calendar-slot {
            position: relative;
            transition: all 0.2s ease;
            min-height: 120px;
            background: white;
            border: 1px solid #f3f4f6;
            padding: 4px;
        }

        .calendar-slot:hover {
            background-color: #f8fafc;
        }

        .calendar-slot.has-schedule {
            background-color: #dbeafe;
            border-color: #3b82f6;
        }

        .calendar-slot.has-schedule:hover {
            background-color: #bfdbfe;
        }

        .schedule-card {
            background: white;
            border-radius: 6px;
            padding: 8px;
            margin-bottom: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            font-size: 0.75rem;
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 3px solid #3b82f6;
        }

        .schedule-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            border-left-color: #1d4ed8;
        }

        .schedule-card:active {
            transform: translateY(0);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .schedule-title {
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 2px;
            word-wrap: break-word;
            font-size: 0.8rem;
        }

        .schedule-time-info {
            font-size: 0.65rem;
            color: #059669;
            font-weight: 600;
            margin-bottom: 2px;
            font-family: 'Courier New', monospace;
        }

        .schedule-details {
            font-size: 0.65rem;
            color: #3730a3;
            margin-bottom: 2px;
        }

        .schedule-teacher {
            font-size: 0.6rem;
            color: #64748b;
            font-style: italic;
        }

        .time-header {
            background: #f8fafc;
            padding: 16px;
            font-weight: 600;
            color: #374151;
            border-right: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            writing-mode: vertical-lr;
            text-orientation: mixed;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 80px;
            font-size: 0.8rem;
        }

        .day-header {
            background: #f8fafc;
            padding: 16px;
            text-align: center;
            font-weight: 600;
            color: #374151;
            border-right: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.9rem;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 16px;
        }

        /* Schedule Details Modal */
        .schedule-details-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10001;
        }

        .schedule-details-content {
            background: white;
            border-radius: 16px;
            padding: 32px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            position: relative;
        }

        .schedule-details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            border-bottom: 2px solid #f3f4f6;
            padding-bottom: 16px;
        }

        .schedule-details-title {
            margin: 0;
            color: #1e293b;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .schedule-details-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #64748b;
            padding: 4px 8px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        .schedule-details-close:hover {
            background: #f3f4f6;
            color: #374151;
        }

        .schedule-details-info {
            display: grid;
            gap: 16px;
        }

        .schedule-details-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }

        .schedule-details-icon {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .schedule-details-label {
            font-weight: 600;
            color: #374151;
            min-width: 80px;
        }

        .schedule-details-value {
            color: #1e293b;
            font-weight: 500;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .schedule-grid {
                grid-template-columns: 80px repeat(7, 1fr);
            }
            
            .time-header {
                writing-mode: horizontal-tb;
                text-orientation: initial;
                min-height: auto;
                padding: 8px;
                font-size: 0.7rem;
            }
            
            .day-header {
                padding: 8px;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">EduSchedule</div>
        <div class="top-actions">
            <div class="avatar-dropdown">
                <button class="avatar-btn" id="avatarToggle"><?php echo strtoupper(substr($_SESSION['teacher_name'] ?? 'T', 0, 1)); ?></button>
                <div class="avatar-menu" id="avatarMenu">
                    <div class="menu-profile">
                        <div class="mp-avatar"><?php echo strtoupper(substr($_SESSION['teacher_name'] ?? 'T', 0, 1)); ?></div>
                        <div class="mp-info">
                            <div class="mp-name"><?php echo htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher'); ?></div>
                            <div class="mp-role">Teacher</div>
                        </div>
                    </div>
                    <div class="menu-divider"></div>
                    <a href="index.php">Home</a>
                    <a href="MySchedule.php" class="active">My Schedule</a>
                    <a href="Students.php">Students</a>
                    <div class="menu-divider"></div>
                    <a href="logout.php">Log out</a>
                </div>
            </div>
        </div>
    </header>

    <main class="schedule-page">
        <div class="schedule-header">
            <h1 class="schedule-title">My Schedule</h1>
            <p class="schedule-subtitle">
                <?php
                $scheduleCount = count($schedules);
                echo "View your weekly class schedule in calendar format";
                if ($scheduleCount > 0) {
                    echo " ($scheduleCount " . ($scheduleCount === 1 ? 'class' : 'classes') . ")";
                }
                ?>
            </p>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-error" style="background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; padding: 16px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
                <strong>Please fix the following errors:</strong>
                <ul style="margin: 8px 0 0; padding-left: 20px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="form-container" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); margin-bottom: 20px;">
            <div style="display: flex; gap: 16px; margin-bottom: 16px; padding: 12px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #3b82f6;">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #64748b;">
                    <div style="width: 16px; height: 16px; background-color: #dbeafe; border: 1px solid #3b82f6; border-radius: 3px;"></div>
                    <span>Has Class</span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #64748b;">
                    <div style="width: 16px; height: 16px; background-color: white; border: 1px solid #e5e7eb; border-radius: 3px;"></div>
                    <span>Available</span>
                </div>
            </div>
            <?php if (empty($schedules)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3 style="margin: 0 0 12px; font-size: 1.5rem; font-weight: 800;">No classes scheduled</h3>
                    <p style="margin: 0; font-size: 1rem;">You don't have any classes scheduled for this week.</p>
            <?php else: ?>
                <div id="scheduleGrid">
                    <!-- Days Header -->
                    <div style="display: grid; grid-template-columns: 100px repeat(7, 1fr); background: #f8fafc; border-bottom: 1px solid #e5e7eb; margin-bottom: 20px;">
                        <div class="time-header">Time</div>
                        <div class="day-header">Sunday</div>
                        <div class="day-header">Monday</div>
                        <div class="day-header">Tuesday</div>
                        <div class="day-header">Wednesday</div>
                        <div class="day-header">Thursday</div>
                        <div class="day-header">Friday</div>
                        <div class="day-header">Saturday</div>
                    </div>

                    <!-- Time Slots Grid -->
                    <?php
                    $day_names = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                    $time_display_format = 'g:i A';
                    
                    if (!empty($time_slots)) {
                        foreach ($time_slots as $time_slot) {
                            echo '<div style="display: grid; grid-template-columns: 100px repeat(7, 1fr); border-bottom: 1px solid #f3f4f6;">';
                            
                            // Time column
                            echo '<div class="time-header">' . htmlspecialchars(date($time_display_format, strtotime($time_slot))) . '</div>';
                            
                            // Day columns
                            for ($day = 1; $day <= 7; $day++) {
                                $has_schedules = isset($schedules_by_day[$day][$time_slot]) && !empty($schedules_by_day[$day][$time_slot]);
                                $slot_class = $has_schedules ? 'calendar-slot has-schedule' : 'calendar-slot';
                                
                                echo '<div class="' . $slot_class . '" data-day="' . $day . '" data-time="' . htmlspecialchars($time_slot) . '">';
                                
                                if ($has_schedules) {
                                    foreach ($schedules_by_day[$day][$time_slot] as $schedule) {
                                        echo '<div class="schedule-card" data-schedule-id="' . (int)$schedule['id'] . '" onclick="showScheduleDetails(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'] ?: $schedule['subject_name'])) . '\', \'' . htmlspecialchars(addslashes($schedule['start_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['end_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['classroom_name'])) . '\', \'' . htmlspecialchars(addslashes($_SESSION['teacher_name'])) . '\', \'' . htmlspecialchars(addslashes($teacherEmail)) . '\')">';
                                        echo '<div class="schedule-title">' . htmlspecialchars($schedule['title'] ?: $schedule['subject_name']) . '</div>';
                                        echo '<div class="schedule-time-info">🕐 ' . htmlspecialchars(substr($schedule['start_time'],0,5)) . ' - ' . htmlspecialchars(substr($schedule['end_time'],0,5)) . '</div>';
                                        
                                        if (!empty($schedule['notes'])) {
                                            echo '<div class="schedule-details">📚 ' . htmlspecialchars($schedule['notes']) . '</div>';
                                        }
                                        
                                        $room = $schedule['classroom_name'];
                                        if (!empty($room)) {
                                            echo '<div class="schedule-details">📍 ' . htmlspecialchars($room) . '</div>';
                                        }
                                        
                                        echo '<div class="schedule-teacher">👨‍🏫 ' . htmlspecialchars($_SESSION['teacher_name']) . '</div>';
                                        echo '</div>';
                                    }
                                }
                                
                                echo '</div>';
                            }
                            
                            echo '</div>';
                        }
                    } else {
                        // Fallback: show all schedules without time grouping
                        echo '<div style="display: grid; grid-template-columns: 100px repeat(7, 1fr); border-bottom: 1px solid #f3f4f6;">';
                        echo '<div class="time-header">All Times</div>';
                        
                        for ($day = 1; $day <= 7; $day++) {
                            $day_schedules = array_filter($schedules, function($s) use ($day) {
                                return $s['day_of_week'] == $day;
                            });
                            
                            $has_schedules = !empty($day_schedules);
                            $slot_class = $has_schedules ? 'calendar-slot has-schedule' : 'calendar-slot';
                            
                            echo '<div class="' . $slot_class . '">';
                            
                            if ($has_schedules) {
                                foreach ($day_schedules as $schedule) {
                                    echo '<div class="schedule-card" data-schedule-id="' . (int)$schedule['id'] . '" onclick="showScheduleDetails(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'] ?: $schedule['subject_name'])) . '\', \'' . htmlspecialchars(addslashes($schedule['start_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['end_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['classroom_name'])) . '\', \'' . htmlspecialchars(addslashes($_SESSION['teacher_name'])) . '\', \'' . htmlspecialchars(addslashes($_SESSION['teacher_email'] ?? '')) . '\')">';
                                    echo '<div class="schedule-title">' . htmlspecialchars($schedule['title'] ?: $schedule['subject_name']) . '</div>';
                                    echo '<div class="schedule-time-info">🕐 ' . htmlspecialchars(substr($schedule['start_time'],0,5)) . ' - ' . htmlspecialchars(substr($schedule['end_time'],0,5)) . '</div>';
                                    
                                    if (!empty($schedule['notes'])) {
                                        echo '<div class="schedule-details">📚 ' . htmlspecialchars($schedule['notes']) . '</div>';
                                    }
                                    
                                    $room = $schedule['classroom_name'];
                                    if (!empty($room)) {
                                        echo '<div class="schedule-details">📍 ' . htmlspecialchars($room) . '</div>';
                                    }
                                    
                                    echo '<div class="schedule-teacher">👨‍🏫 ' . htmlspecialchars($_SESSION['teacher_name']) . '</div>';
                                    echo '</div>';
                                }
                            }
                            
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Schedule Details Modal -->
    <div id="scheduleDetailsModal" class="schedule-details-modal" style="display: none;">
        <div class="schedule-details-content">
            <div class="schedule-details-header">
                <h3 class="schedule-details-title">📅 Class Details</h3>
                <button class="schedule-details-close" onclick="closeScheduleDetails()">&times;</button>
            </div>

            <div class="schedule-details-info">
                <div class="schedule-details-row">
                    <div class="schedule-details-icon">📋</div>
                    <div class="schedule-details-label">Subject:</div>
                    <div class="schedule-details-value" id="modal-title"></div>
                </div>

                <div class="schedule-details-row">
                    <div class="schedule-details-icon">🕐</div>
                    <div class="schedule-details-label">Time:</div>
                    <div class="schedule-details-value" id="modal-time"></div>
                </div>

                <div class="schedule-details-row">
                    <div class="schedule-details-icon">📚</div>
                    <div class="schedule-details-label">Course:</div>
                    <div class="schedule-details-value" id="modal-course"></div>
                </div>

                <div class="schedule-details-row">
                    <div class="schedule-details-icon">📍</div>
                    <div class="schedule-details-label">Location:</div>
                    <div class="schedule-details-value" id="modal-location"></div>
                </div>

                <div class="schedule-details-row">
                    <div class="schedule-details-icon">👨‍🏫</div>
                    <div class="schedule-details-label">Teacher:</div>
                    <div class="schedule-details-value" id="modal-teacher"></div>
                </div>

                <div class="schedule-details-row">
                    <div class="schedule-details-icon">📧</div>
                    <div class="schedule-details-label">Email:</div>
                    <div class="schedule-details-value" id="modal-email"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Schedule details functionality
        function showScheduleDetails(scheduleId, title, startTime, endTime, course, classroom, teacher, email) {
            document.getElementById('modal-title').textContent = title;
            document.getElementById('modal-time').textContent = formatTime(startTime) + ' - ' + formatTime(endTime);
            document.getElementById('modal-course').textContent = course || 'Not specified';
            document.getElementById('modal-location').textContent = classroom || 'Not specified';
            document.getElementById('modal-teacher').textContent = teacher;
            document.getElementById('modal-email').textContent = email || 'Not specified';
            
            document.getElementById('scheduleDetailsModal').style.display = 'flex';
        }

        function closeScheduleDetails() {
            document.getElementById('scheduleDetailsModal').style.display = 'none';
        }

        function formatTime(timeString) {
            if (!timeString) return '';
            const [hours, minutes] = timeString.split(':');
            const hour = parseInt(hours, 10);
            const ampm = hour >= 12 ? 'PM' : 'AM';
            const displayHour = hour % 12 || 12;
            return displayHour + ':' + minutes + ' ' + ampm;
        }

        // Close modal on outside click
        document.getElementById('scheduleDetailsModal').addEventListener('click', function(e) {
            if (e.target === this) closeScheduleDetails();
        });

        // Avatar menu functionality
        (function() {
            const btn = document.getElementById('avatarToggle');
            const menu = document.getElementById('avatarMenu');
            if (!btn || !menu) return;
            btn.addEventListener('click', (e) => { e.stopPropagation(); menu.classList.toggle('show'); });
            document.addEventListener('click', (e) => { if (!menu.contains(e.target) && !btn.contains(e.target)) menu.classList.remove('show'); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') menu.classList.remove('show'); });
        })();
    </script>
</html>
