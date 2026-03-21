<?php
// Admin-only comprehensive schedule management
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

// Handle schedule actions (delete, edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $scheduleId = (int)($_POST['schedule_id'] ?? 0);

    if ($scheduleId <= 0) {
        $errors[] = 'Invalid schedule selected.';
    } else {
        try {
            if ($action === 'delete_schedule') {
                $stmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
                $stmt->execute([$scheduleId]);
                $success = 'Schedule deleted successfully.';
            } elseif ($action === 'edit_schedule' && isset($_POST['edit_title'], $_POST['edit_course'], $_POST['edit_location'])) {
                $title = trim($_POST['edit_title']);
                $course = trim($_POST['edit_course']);
                $location = trim($_POST['edit_location']);

                if (empty($title)) {
                    $errors[] = 'Schedule title is required.';
                } else {
                    $stmt = $pdo->prepare('UPDATE schedules SET title = ?, notes = ?, location = ? WHERE id = ?');
                    $stmt->execute([$title, $course, $location ?: null, $scheduleId]);
                    $success = 'Schedule updated successfully.';
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Failed to process request. Please try again.';
        }
    }
}

// Handle filtering and search
$filter_teacher = $_GET['teacher'] ?? '';
$search_term = $_GET['search'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($filter_teacher)) {
    $where_conditions[] = 's.teacher_id = ?';
    $params[] = (int)$filter_teacher;
}

if (!empty($search_term)) {
    $where_conditions[] = '(s.title LIKE ? OR s.notes LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ?)';
    $search_param = '%' . $search_term . '%';
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch schedules organized by day and time for calendar view
$schedules_by_day = [];
try {
    $sql = "SELECT s.id, s.date, s.start_time, s.end_time, s.title, s.location, s.notes,
                   t.first_name, t.last_name, t.email, DAYOFWEEK(s.date) as day_of_week
            FROM schedules s
            JOIN teachers t ON s.teacher_id = t.id
            $where_clause
            ORDER BY s.date DESC, s.start_time DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group schedules by day of week and time
    $schedules_by_day = [];
    $time_slots = [];
    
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
}

$total_schedules = count($schedules);

// Fetch teachers for filter dropdown
$teachers = [];
try {
    $stmt = $pdo->query('SELECT id, first_name, last_name FROM teachers ORDER BY last_name, first_name');
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Failed to load teachers for filter.';
}

$total_schedules = count($schedules);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin • Schedule Management</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="nav.css">
  <style>
    .form-container {
      max-width: 100%;
      margin: 0 auto;
      background: white;
      padding: 0;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
      overflow: hidden;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #374151;
    }

    .form-control {
      width: 100%;
      padding: 12px;
      border: 2px solid #d1d5db;
      border-radius: 8px;
      font-size: 1rem;
      transition: border-color 0.2s ease;
    }

    .form-control:focus {
      outline: none;
      border-color: #3b82f6;
    }

    .btn {
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
    }

    .btn:hover {
      background: linear-gradient(135deg, #1d4ed8, #1e40af);
      transform: translateY(-2px);
    }

    .alert {
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 600;
    }

    .alert-success {
      background: #dcfce7;
      color: #166534;
      border: 1px solid #bbf7d0;
    }

    .alert-error {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca;
    }

    .alert ul {
      margin: 8px 0 0;
      padding-left: 20px;
    }

    /* Simple Filter Section */
    .filter-section {
      background: #f8fafc;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 20px;
      border-left: 4px solid #3b82f6;
    }

    .filter-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      align-items: end;
    }

    /* Calendar Grid Styles */
    #scheduleGrid {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      overflow: hidden;
      width: 100%;
    }

    .calendar-slot {
      position: relative;
      transition: all 0.2s ease;
      min-height: 100px;
      background: white;
      border: 1px solid #f3f4f6;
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

    .schedule-actions {
      position: absolute;
      top: 2px;
      right: 2px;
      opacity: 0;
      transition: opacity 0.2s ease;
    }

    .schedule-card:hover .schedule-actions {
      opacity: 1;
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

    .schedule-action-btn {
      background: rgba(255, 255, 255, 0.9);
      border: none;
      border-radius: 3px;
      padding: 2px 4px;
      font-size: 0.6rem;
      cursor: pointer;
      margin-left: 2px;
      transition: all 0.2s ease;
    }

    .schedule-action-btn:hover {
      background: white;
      transform: scale(1.1);
    }

    .btn-edit-small {
      color: #0ea5e9;
    }

    .btn-delete-small {
      color: #dc2626;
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
    }

    .day-header {
      background: #f8fafc;
      padding: 16px;
      text-align: center;
      font-weight: 600;
      color: #374151;
      border-right: 1px solid #e5e7eb;
      border-bottom: 1px solid #e5e7eb;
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

    .calendar-legend {
      display: flex;
      gap: 16px;
      margin-bottom: 16px;
      padding: 12px;
      background: #f8fafc;
      border-radius: 8px;
      border-left: 4px solid #3b82f6;
    }

    .legend-item {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.85rem;
      color: #64748b;
    }

    .legend-color {
      width: 16px;
      height: 16px;
      border-radius: 3px;
      border: 1px solid #e5e7eb;
    }

    .legend-schedule {
      background-color: #dbeafe;
      border-color: #3b82f6;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
      .calendar-grid {
        grid-template-columns: 80px repeat(7, 1fr);
      }
      
      .time-header {
        writing-mode: horizontal-tb;
        text-orientation: initial;
        min-height: auto;
        padding: 8px;
        font-size: 0.8rem;
      }
      
      .filter-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Modal Styles */
    .modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 10000;
    }

    .modal-content {
      background: white;
      border-radius: 16px;
      padding: 32px;
      max-width: 500px;
      width: 90%;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
    }

    .modal-title {
      margin: 0;
      color: #1e293b;
      font-size: 1.5rem;
      font-weight: 800;
    }

    .close-modal {
      background: none;
      border: none;
      font-size: 1.5rem;
      cursor: pointer;
      color: #64748b;
      padding: 4px 8px;
    }

    .form-grid {
      display: grid;
      gap: 16px;
    }

    .form-group label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
      color: #374151;
    }

    .form-control {
      width: 100%;
      padding: 12px;
      border: 2px solid #d1d5db;
      border-radius: 8px;
      font-size: 1rem;
    }

    .form-control:focus {
      outline: none;
      border-color: #3b82f6;
    }

    .modal-actions {
      display: flex;
      gap: 12px;
      justify-content: flex-end;
      margin-top: 24px;
    }

    .btn-primary {
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }

    .btn-secondary {
      background: #f1f5f9;
      color: #64748b;
      border: 1px solid #d1d5db;
      padding: 12px 24px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }
  </style>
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
          <a href="admin_dashboard.php">Dashboard</a>
          <a href="SchedulingAdmin.php">Create Schedule</a>
          <a href="AdminSchedules.php">View Schedules</a>
          <div class="menu-divider"></div>
          <a href="admin_logout.php">Log out</a>
        </div>
      </div>
    </div>
  </header>

  <main class="container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div style="text-align: center; margin-bottom: 32px;">
      <h1 style="margin: 0 0 12px; font-size: 2.5rem; font-weight: 900; color: #1e293b;">Schedule Management</h1>
      <p style="margin: 0; color: #64748b; font-size: 1.1rem;">View and manage all class schedules</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">
        ✅ <?php echo htmlspecialchars($success); ?>
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <strong>Please fix the following errors:</strong>
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?php echo htmlspecialchars($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Simple Filter Section -->
    <div class="filter-section">
      <form method="GET" class="filter-grid">
        <div>
          <label for="teacher">Filter by Teacher</label>
          <select name="teacher" id="teacher" class="form-control">
            <option value="">All Teachers</option>
            <?php foreach ($teachers as $teacher): ?>
              <option value="<?php echo $teacher['id']; ?>" <?php echo $filter_teacher == $teacher['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($teacher['last_name'] . ', ' . $teacher['first_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="search">Search</label>
          <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Title, course, teacher..." class="form-control">
        </div>

        <div>
          <button type="submit" class="btn" style="margin-top: 8px;">Filter</button>
          <a href="AdminSchedules.php" class="btn" style="background: #6b7280; margin-left: 8px; margin-top: 8px;">Clear</a>
        </div>
      </form>
    </div>

    <!-- Calendar View -->
    <div class="form-container">
      <div class="calendar-legend">
        <div class="legend-item">
          <div class="legend-color legend-schedule"></div>
          <span>Has Schedule</span>
        </div>
        <div class="legend-item">
          <div class="legend-color"></div>
          <span>Available</span>
        </div>
      </div>

      <?php if (empty($schedules)): ?>
        <div class="empty-state">
          <div class="empty-state-icon">📭</div>
          <h3 style="margin: 0 0 12px; font-size: 1.5rem; font-weight: 800;">No schedules found</h3>
          <p style="margin: 0; font-size: 1rem;">
            <?php if (!empty($filter_teacher) || !empty($search_term)): ?>
              No schedules match your current filters. Try adjusting your search criteria.
            <?php else: ?>
              No class schedules have been created yet. Start by creating your first schedule.
            <?php endif; ?>
          </p>
          <?php if (empty($filter_teacher) && empty($search_term)): ?>
            <a href="SchedulingAdmin.php" style="display: inline-block; margin-top: 20px; background: #3b82f6; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600;">
              <i class="fas fa-plus"></i> Create First Schedule
            </a>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div id="scheduleGrid">
          <!-- Days Header -->
          <div style="display: grid; grid-template-columns: 100px repeat(7, 1fr); background: #f8fafc; border-bottom: 1px solid #e5e7eb;">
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
                    echo '<div class="schedule-card" data-schedule-id="' . (int)$schedule['id'] . '" onclick="showScheduleDetails(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'])) . '\', \'' . htmlspecialchars(addslashes($schedule['start_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['end_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['location'])) . '\', \'' . htmlspecialchars(addslashes($schedule['last_name'] . ', ' . $schedule['first_name'])) . '\', \'' . htmlspecialchars(addslashes($schedule['email'])) . '\')">';
                    echo '<div class="schedule-title">' . htmlspecialchars($schedule['title']) . '</div>';
                    echo '<div class="schedule-time">🕐 ' . htmlspecialchars(substr($schedule['start_time'],0,5)) . ' - ' . htmlspecialchars(substr($schedule['end_time'],0,5)) . '</div>';
                    
                    if (!empty($schedule['notes'])) {
                      echo '<div class="schedule-details">📚 ' . htmlspecialchars($schedule['notes']) . '</div>';
                    }
                    
                    if (!empty($schedule['location'])) {
                      echo '<div class="schedule-details">📍 ' . htmlspecialchars($schedule['location']) . '</div>';
                    }
                    
                    echo '<div class="schedule-teacher">👨‍🏫 ' . htmlspecialchars($schedule['last_name'] . ', ' . $schedule['first_name']) . '</div>';
                    
                    echo '<div class="schedule-actions">';
                    echo '<button class="schedule-action-btn btn-edit-small" onclick="event.stopPropagation(); editSchedule(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['location'])) . '\')" title="Edit">✏️</button>';
                    echo '<form method="post" onsubmit="event.stopPropagation(); return confirm(\'Are you sure you want to delete this schedule? This action cannot be undone.\');" style="display: inline;">';
                            echo '<input type="hidden" name="action" value="delete_schedule">';
                            echo '<input type="hidden" name="schedule_id" value="' . (int)$schedule['id'] . '">';
                            echo '<button type="submit" class="schedule-action-btn btn-delete-small" title="Delete">🗑️</button>';
                          echo '</form>';
                    echo '</div>';
                    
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
                  echo '<div class="schedule-card" data-schedule-id="' . (int)$schedule['id'] . '" onclick="showScheduleDetails(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'])) . '\', \'' . htmlspecialchars(addslashes($schedule['start_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['end_time'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['location'])) . '\', \'' . htmlspecialchars(addslashes($schedule['last_name'] . ', ' . $schedule['first_name'])) . '\', \'' . htmlspecialchars(addslashes($schedule['email'])) . '\')">';
                  echo '<div class="schedule-title">' . htmlspecialchars($schedule['title']) . '</div>';
                  echo '<div class="schedule-time">🕐 ' . htmlspecialchars(substr($schedule['start_time'],0,5)) . ' - ' . htmlspecialchars(substr($schedule['end_time'],0,5)) . '</div>';
                  
                  if (!empty($schedule['notes'])) {
                    echo '<div class="schedule-details">📚 ' . htmlspecialchars($schedule['notes']) . '</div>';
                  }
                  
                  if (!empty($schedule['location'])) {
                    echo '<div class="schedule-details">📍 ' . htmlspecialchars($schedule['location']) . '</div>';
                  }
                  
                  echo '<div class="schedule-teacher">👨‍🏫 ' . htmlspecialchars($schedule['last_name'] . ', ' . $schedule['first_name']) . '</div>';
                  
                  echo '<div class="schedule-actions">';
                  echo '<button class="schedule-action-btn btn-edit-small" onclick="event.stopPropagation(); editSchedule(' . (int)$schedule['id'] . ', \'' . htmlspecialchars(addslashes($schedule['title'])) . '\', \'' . htmlspecialchars(addslashes($schedule['notes'])) . '\', \'' . htmlspecialchars(addslashes($schedule['location'])) . '\')" title="Edit">✏️</button>';
                  echo '<form method="post" onsubmit="event.stopPropagation(); return confirm(\'Are you sure you want to delete this schedule? This action cannot be undone.\');" style="display: inline;">';
                          echo '<input type="hidden" name="action" value="delete_schedule">';
                          echo '<input type="hidden" name="schedule_id" value="' . (int)$schedule['id'] . '">';
                          echo '<button type="submit" class="schedule-action-btn btn-delete-small" title="Delete">🗑️</button>';
                        echo '</form>';
                  echo '</div>';
                  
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
    <div style="margin-top: 24px; padding: 16px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #3b82f6;">
      <div style="font-size: 0.9rem; color: #374151; font-weight: 500; margin-bottom: 8px;">📋 How to Use:</div>
      <div style="font-size: 0.85rem; color: #6b7280; line-height: 1.5;">
        • Schedules are organized in a weekly calendar view<br>
        • Blue highlighted slots contain scheduled classes<br>
        • <strong>Click on schedule cards</strong> to view detailed start and end times<br>
        • Hover over schedule cards to see edit/delete options<br>
        • Use filters above to narrow down the view<br>
        • Click the action buttons (✏️/🗑️) to edit or delete schedules<br>
        • Time slots are vertically aligned on the left side
      </div>
    </div>

  <!-- Schedule Details Modal -->
  <div id="scheduleDetailsModal" class="schedule-details-modal" style="display: none;">
    <div class="schedule-details-content">
      <div class="schedule-details-header">
        <h3 class="schedule-details-title">📅 Schedule Details</h3>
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

  <!-- Edit Schedule Modal -->
  <div id="editModal" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title">Edit Schedule</h3>
        <button class="close-modal" onclick="closeEditModal()">&times;</button>
      </div>

      <form method="post" class="form-grid">
        <input type="hidden" name="action" value="edit_schedule">
        <input type="hidden" name="schedule_id" id="edit_schedule_id">

        <div class="form-group">
          <label for="edit_title">Subject Title</label>
          <input type="text" name="edit_title" id="edit_title" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="edit_course">Course</label>
          <input type="text" name="edit_course" id="edit_course" class="form-control" placeholder="e.g., Computer Science 101">
        </div>

        <div class="form-group">
          <label for="edit_location">Location</label>
          <input type="text" name="edit_location" id="edit_location" class="form-control" placeholder="e.g., Room 101">
        </div>

        <div class="modal-actions">
          <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
          <button type="submit" class="btn-primary">Update Schedule</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Avatar menu functionality
    (function() {
      const btn = document.getElementById('avatarToggleAdmin');
      const menu = document.getElementById('avatarMenuAdmin');
      if (!btn || !menu) return;

      function closeMenu() {
        menu.classList.remove('show');
        btn.setAttribute('aria-expanded', 'false');
      }

      function toggleMenu() {
        const open = menu.classList.toggle('show');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }

      btn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        toggleMenu();
      });

      menu.addEventListener('click', function(e) {
        if (e.target.closest('a')) closeMenu();
      });

      document.addEventListener('click', function(e) {
        if (!menu.contains(e.target) && !btn.contains(e.target)) closeMenu();
      });

      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeMenu();
      });
    })();

    // Edit schedule functionality
    function editSchedule(scheduleId, title, course, location) {
      document.getElementById('edit_schedule_id').value = scheduleId;
      document.getElementById('edit_title').value = title;
      document.getElementById('edit_course').value = course || '';
      document.getElementById('edit_location').value = location || '';
      document.getElementById('editModal').style.display = 'flex';
      document.getElementById('edit_title').focus();
    }

    function closeEditModal() {
      document.getElementById('editModal').style.display = 'none';
    }

    // Schedule details functionality
    function showScheduleDetails(scheduleId, title, startTime, endTime, course, location, teacher, email) {
      document.getElementById('modal-title').textContent = title;
      document.getElementById('modal-time').textContent = formatTime(startTime) + ' - ' + formatTime(endTime);
      document.getElementById('modal-course').textContent = course || 'Not specified';
      document.getElementById('modal-location').textContent = location || 'Not specified';
      document.getElementById('modal-teacher').textContent = teacher;
      document.getElementById('modal-email').textContent = email;
      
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

    document.getElementById('editModal').addEventListener('click', function(e) {
      if (e.target === this) closeEditModal();
    });
  </script>
</body>
</html>
