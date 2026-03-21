<?php
// Admin-only simple schedule creation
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

// Handle schedule creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_schedule') {
    $teacherId = (int)($_POST['teacher_id'] ?? 0);

    if ($teacherId <= 0) {
        $errors[] = 'Please select a teacher.';
    }

    // Process selected time slots from hidden form fields
    $selectedSlots = $_POST['selected_slots'] ?? [];

    if (empty($selectedSlots)) {
        $errors[] = 'Please select at least one time slot.';
    }

    if (!$errors) {
        try {
            $successCount = 0;
            $today = new DateTime();
            $scheduledItems = [];

            foreach ($selectedSlots as $slotKey => $slotData) {
                // Parse slot data: "day|time|course|title|startTime|endTime|location"
                $parts = explode('|', $slotData);
                if (count($parts) >= 5) {
                    $dayOfWeek = (int)$parts[0];
                    $timeSlot = $parts[1];
                    $course = $parts[2];
                    $title = $parts[3];
                    $startTime = $parts[4];
                    $endTime = $parts[5];
                    $location = $parts[6] ?? '';

                    // Find next occurrence of the target day
                    $daysUntilTarget = ($dayOfWeek - $today->format('w') + 7) % 7;
                    if ($daysUntilTarget === 0) {
                        $daysUntilTarget = 7; // If today is the target day, schedule for next week
                    }

                    $targetDate = clone $today;
                    $targetDate->modify("+{$daysUntilTarget} days");

                    // Check if this exact schedule already exists
                    $checkStmt = $pdo->prepare('SELECT id FROM schedules WHERE teacher_id = ? AND date = ? AND start_time = ? AND end_time = ? AND title = ?');
                    $checkStmt->execute([$teacherId, $targetDate->format('Y-m-d'), $startTime, $endTime, $title]);
                    $existingSchedule = $checkStmt->fetch(PDO::FETCH_ASSOC);

                    if (!$existingSchedule) {
                        $stmt = $pdo->prepare('INSERT INTO schedules (teacher_id, title, date, start_time, end_time, location, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([$teacherId, $title, $targetDate->format('Y-m-d'), $startTime, $endTime, $location ?: null, $course ?: null]);
                        $successCount++;
                        $scheduledItems[] = $title . ' (' . substr($startTime, 0, 5) . '-' . substr($endTime, 0, 5) . ')';
                    }
                }
            }

            if ($successCount > 0) {
                $dayList = implode(', ', $scheduledItems);
                $success = "Successfully created $successCount schedule(s): $dayList";
            } else {
                $errors[] = 'No new schedules were created. Schedules may already exist for the selected times.';
            }
        } catch (PDOException $e) {
            $errors[] = 'Failed to create schedules. Please try again.';
        }
    }
}

// Fetch teachers for dropdown
$teachers = [];
try {
    $stmt = $pdo->query('SELECT id, first_name, last_name, email FROM teachers ORDER BY last_name, first_name');
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = 'Failed to load teachers.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin • Add Schedule</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="nav.css">
  <style>
    .form-container {
      max-width: 100%;
      margin: 0 auto;
      background: white;
      padding: 32px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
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

    /* Visual Grid Styles */
    #scheduleGrid {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      overflow: hidden;
      width: 100%;
    }

    .time-row {
      transition: background-color 0.2s ease;
    }

    .schedule-slot {
      position: relative;
      transition: all 0.2s ease;
      min-height: 60px;
    }

    .schedule-slot:hover {
      background-color: #f8fafc;
    }

    .slot-content {
      font-size: 0.75rem;
      color: #9ca3af;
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
          <a href="AdminSchedules.php">View Schedules</a>
          <div class="menu-divider"></div>
          <a href="admin_logout.php">Log out</a>
        </div>
      </div>
    </div>
  </header>

  <main class="container" style="max-width: 1400px; margin: 0 auto; padding: 20px;">
    <div style="text-align: center; margin-bottom: 32px;">
      <h1 style="margin: 0 0 12px; font-size: 2.5rem; font-weight: 900; color: #1e293b;">Add Schedule</h1>
      <p style="margin: 0; color: #64748b; font-size: 1.1rem;">Create a new class schedule for a teacher</p>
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

    <form method="POST" class="form-container">
      <input type="hidden" name="action" value="add_schedule">

      <div class="form-group">
        <label for="teacher">Teacher</label>
        <select id="teacher" name="teacher_id" class="form-control" required>
          <option value="">Select a teacher...</option>
          <?php foreach ($teachers as $teacher): ?>
            <option value="<?php echo (int)$teacher['id']; ?>">
              <?php echo htmlspecialchars($teacher['last_name'] . ', ' . $teacher['first_name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Visual Weekly Schedule Grid -->
      <div class="form-group">
        <label>Weekly Schedule</label>
        <div style="margin-bottom: 16px;">
          <button type="button" id="clearSchedule" style="background: #ef4444; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-size: 0.85rem; cursor: pointer; transition: all 0.2s ease;">
            🗑️ Clear All
          </button>
          <span style="margin-left: 16px; font-size: 0.9rem; color: #64748b;">Click on time slots to add/edit schedules</span>
        </div>

        <div id="scheduleGrid">
          <!-- Days Header -->
          <div style="display: grid; grid-template-columns: 140px repeat(7, 140px); background: #f8fafc; border-bottom: 1px solid #e5e7eb;">
            <div style="padding: 16px; font-weight: 600; color: #374151; border-right: 1px solid #e5e7eb;">Time</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Mon</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Tue</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Wed</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Thu</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Fri</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Sat</div>
            <div style="padding: 16px; text-align: center; font-weight: 600; color: #374151;">Sun</div>
          </div>

          <!-- Time Slots -->
          <div id="gridBody">
            <?php
            $timeSlots = [];
            for ($hour = 8; $hour <= 20; $hour++) {
              $timeSlots[] = sprintf('%02d:00', $hour);
            }
            ?>

            <?php foreach ($timeSlots as $timeSlot): ?>
              <div class="time-row" style="display: grid; grid-template-columns: 140px repeat(7, 140px); border-bottom: 1px solid #f3f4f6; transition: background-color 0.2s ease;" data-time="<?php echo $timeSlot; ?>">
                <div style="padding: 12px 16px; font-size: 0.9rem; color: #6b7280; border-right: 1px solid #e5e7eb; background: #fafbfc; display: flex; align-items: center; font-weight: 500;">
                  <?php echo $timeSlot; ?>
                </div>

                <?php for ($day = 1; $day <= 7; $day++): ?>
                  <div class="schedule-slot" data-day="<?php echo $day; ?>" data-time="<?php echo $timeSlot; ?>"
                       style="padding: 16px; min-height: 80px; border-right: 1px solid #f3f4f6; cursor: pointer; position: relative; transition: all 0.2s ease;">
                    <div class="slot-content" style="font-size: 0.8rem; color: #9ca3af;"></div>
                  </div>
                <?php endfor; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="margin-top: 16px; padding: 16px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #3b82f6;">
          <div style="font-size: 0.9rem; color: #374151; font-weight: 500; margin-bottom: 8px;">📋 How to Use:</div>
          <div style="font-size: 0.85rem; color: #6b7280; line-height: 1.5;">
            • Click on any time slot to add or edit a schedule<br>
            • Enter course name and set the exact start and end times for each class<br>
            • Selected slots will be highlighted in blue<br>
            • Click "Create Schedule" to save all selected time slots<br>
            • Use "Clear All" to start over
          </div>
        </div>
      </div>

      <!-- Hidden form fields to store selected schedules -->
      <div id="selectedSchedulesContainer" style="display: none;">
        <!-- Selected schedules will be stored here as hidden inputs -->
      </div>

      <div style="text-align: center;">
        <button type="submit" class="btn">Create Schedule</button>
        <a href="AdminSchedules.php" style="display: inline-block; margin-left: 12px; color: #64748b; text-decoration: none;">Cancel</a>
      </div>
    </form>
  </main>

  <script>
    (function() {
      const btn = document.getElementById('avatarToggleAdmin');
      const menu = document.getElementById('avatarMenuAdmin');
      if (!btn || !menu) return;
      function closeMenu(){ menu.classList.remove('show'); btn.setAttribute('aria-expanded','false'); }
      btn.addEventListener('click', (e)=>{ e.stopPropagation(); const open = menu.classList.toggle('show'); btn.setAttribute('aria-expanded', open?'true':'false'); });

      // Visual Grid Schedule Management
      const scheduleGrid = document.getElementById('scheduleGrid');
      const clearScheduleBtn = document.getElementById('clearSchedule');
      const selectedSchedulesContainer = document.getElementById('selectedSchedulesContainer');
      const scheduleSlots = document.querySelectorAll('.schedule-slot');

      let selectedSlots = new Map(); // Store selected slot data

      // Handle slot clicks
      scheduleSlots.forEach(slot => {
        slot.addEventListener('click', function() {
          const day = parseInt(this.dataset.day);
          const time = this.dataset.time;
          const slotKey = `${day}-${time}`;

          if (selectedSlots.has(slotKey)) {
            // Remove selection
            selectedSlots.delete(slotKey);
            this.style.backgroundColor = '';
            this.querySelector('.slot-content').innerHTML = '';
          } else {
            // Open edit modal for new selection
            openScheduleModal(day, time, slotKey, this);
          }
        });
      });

      // Clear all selected schedules
      if (clearScheduleBtn) {
        clearScheduleBtn.addEventListener('click', () => {
          selectedSlots.clear();
          scheduleSlots.forEach(slot => {
            slot.style.backgroundColor = '';
            slot.querySelector('.slot-content').innerHTML = '';
          });
          updateHiddenFields();
        });
      }

      // Modal for editing schedule details
      function openScheduleModal(day, time, slotKey, slotElement) {
        // Create modal HTML
        const modalHTML = `
          <div id="scheduleModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); display: flex; align-items: center; justify-content: center; z-index: 10000;">
            <div style="background: white; border-radius: 16px; padding: 32px; max-width: 500px; width: 90%; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="margin: 0; color: #1e293b; font-size: 1.5rem; font-weight: 800;">📅 Add Schedule</h2>
                <button id="closeModal" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b; padding: 4px 8px;">&times;</button>
              </div>

              <div style="margin-bottom: 20px;">
                <div style="font-size: 0.9rem; color: #374151; margin-bottom: 8px; font-weight: 500;">Time Slot: <strong>${getDayName(day)} ${time}</strong></div>
                <div style="font-size: 0.8rem; color: #6b7280;">Set the exact start and end times for this class</div>
              </div>

              <form id="scheduleForm">
                <input type="hidden" name="slot_day" value="${day}">
                <input type="hidden" name="slot_time" value="${time}">

                <div style="margin-bottom: 20px;">
                  <label style="display: block; font-size: 0.9rem; color: #374151; margin-bottom: 6px; font-weight: 500;">Course</label>
                  <input type="text" name="course" class="form-control" style="padding: 12px;" placeholder="e.g., Computer Science 101">
                </div>

                <div style="margin-bottom: 20px;">
                  <label style="display: block; font-size: 0.9rem; color: #374151; margin-bottom: 6px; font-weight: 500;">Subject Title</label>
                  <input type="text" name="title" class="form-control" style="padding: 12px;" placeholder="e.g., Introduction to Programming" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                  <div>
                    <label style="display: block; font-size: 0.9rem; color: #374151; margin-bottom: 6px; font-weight: 500;">Start Time</label>
                    <input type="time" name="start_time" class="form-control" style="padding: 12px;" required>
                  </div>
                  <div>
                    <label style="display: block; font-size: 0.9rem; color: #374151; margin-bottom: 6px; font-weight: 500;">End Time</label>
                    <input type="time" name="end_time" class="form-control" style="padding: 12px;" required>
                  </div>
                </div>

                <div style="margin-bottom: 20px;">
                  <label style="display: block; font-size: 0.9rem; color: #374151; margin-bottom: 6px; font-weight: 500;">Location (Optional)</label>
                  <input type="text" name="location" class="form-control" style="padding: 12px;" placeholder="e.g., Room 101, Auditorium A, Online">
                </div>

                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                  <button type="button" id="cancelModal" style="padding: 12px 24px; background: #f1f5f9; color: #64748b; border: 1px solid #d1d5db; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    Cancel
                  </button>
                  <button type="submit" style="padding: 12px 24px; background: linear-gradient(135deg, #4f46e5, #7c3aed); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    ✅ Add Schedule
                  </button>
                </div>
              </form>
            </div>
          </div>
        `;

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Handle modal interactions
        const modal = document.getElementById('scheduleModal');
        const closeBtn = document.getElementById('closeModal');
        const cancelBtn = document.getElementById('cancelModal');
        const scheduleForm = document.getElementById('scheduleForm');

        function closeModal() {
          modal.remove();
        }

        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        modal.addEventListener('click', (e) => {
          if (e.target === modal) closeModal();
        });

        // Handle form submission
        scheduleForm.addEventListener('submit', (e) => {
          e.preventDefault();

          const formData = new FormData(scheduleForm);
          const course = formData.get('course');
          const title = formData.get('title');
          const startTime = formData.get('start_time');
          const endTime = formData.get('end_time');
          const location = formData.get('location');
          const slotDay = formData.get('slot_day');
          const slotTime = formData.get('slot_time');

          if (!title.trim()) {
            alert('Please enter a subject title.');
            return;
          }

          if (!startTime) {
            alert('Please select a start time.');
            return;
          }

          if (!endTime) {
            alert('Please select an end time.');
            return;
          }

          if (startTime && endTime && startTime >= endTime) {
            alert('End time must be after start time.');
            return;
          }

          // Store slot data
          selectedSlots.set(slotKey, {
            day: slotDay,
            time: slotTime,
            course: course,
            title: title,
            startTime: startTime,
            endTime: endTime,
            location: location
          });

          // Update visual representation
          slotElement.style.backgroundColor = '#dbeafe';
          slotElement.querySelector('.slot-content').innerHTML = `
            <div style="font-weight: 600; color: #1e40af; margin-bottom: 2px;">${title}</div>
            <div style="font-size: 0.7rem; color: #3730a3;">${startTime} - ${endTime}</div>
            <div style="font-size: 0.7rem; color: #3730a3;">${course || 'No course'}</div>
            <div style="font-size: 0.7rem; color: #3730a3;">${location || 'No location'}</div>
          `;

          updateHiddenFields();
          closeModal();
        });

        // Focus on title input and set default start time
        setTimeout(() => {
          const titleInput = scheduleForm.querySelector('input[name="title"]');
          const startTimeInput = scheduleForm.querySelector('input[name="start_time"]');

          titleInput.focus();

          // Set default start time based on clicked slot
          if (startTimeInput && time) {
            startTimeInput.value = time;
          }
        }, 100);
      }

      // Update hidden form fields
      function updateHiddenFields() {
        selectedSchedulesContainer.innerHTML = '';

        selectedSlots.forEach((data, key) => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'selected_slots[]';
          input.value = `${data.day}|${data.time}|${data.course}|${data.title}|${data.startTime}|${data.endTime}|${data.location || ''}`;
          selectedSchedulesContainer.appendChild(input);
        });
      }

      // Helper function to get day name
      function getDayName(dayNum) {
        const days = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        return days[dayNum] || '';
      }

      document.addEventListener('click', (e)=>{ if (!menu.contains(e.target) && !btn.contains(e.target)) closeMenu(); });
      document.addEventListener('keydown', (e)=>{ if (e.key==='Escape') closeMenu(); });
    })();
  </script>
</body>
</html>
