<?php
session_start();
require_once 'config/database.php';

// Restrict to logged-in admin
if (!is_logged_in() || !is_admin()) {
    header('Location: admin-login.php');
    exit();
}

// Ensure status column exists on studlog_tbl
try {
    $checkCol = $pdo->prepare("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studlog_tbl' AND COLUMN_NAME = 'status'");
    $checkCol->execute();
    $hasStatus = (int)$checkCol->fetchColumn() > 0;
    if (!$hasStatus) {
        $pdo->exec("ALTER TABLE studlog_tbl ADD COLUMN status ENUM('active','disabled') NOT NULL DEFAULT 'active'");
    }
} catch (PDOException $e) {
    error_log('Ensure status column failed: ' . $e->getMessage());
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    try {
        if ($action === 'update_student') {
            $studentId = (int)$_POST['student_id'];
            $name = sanitize_input($_POST['name']);
            $email = sanitize_input($_POST['email']);
            $course = sanitize_input($_POST['course']);
            $level = sanitize_input($_POST['level']);
            $contact = sanitize_input($_POST['contact_number']);
            $studentNumber = sanitize_input($_POST['student_number']);
            $status = sanitize_input($_POST['status']);
            $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';

            if ($newPassword !== '') {
                $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE studlog_tbl SET name = ?, email = ?, course = ?, level = ?, contact_number = ?, student_number = ?, status = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $email, $course, $level, $contact, $studentNumber, $status, $hashed, $studentId]);
            } else {
                $stmt = $pdo->prepare("UPDATE studlog_tbl SET name = ?, email = ?, course = ?, level = ?, contact_number = ?, student_number = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $email, $course, $level, $contact, $studentNumber, $status, $studentId]);
            }

            header('Location: manage_students.php?success=updated');
            exit();
        }

        if ($action === 'toggle_status') {
            $studentId = (int)$_POST['student_id'];
            $current = sanitize_input($_POST['current_status']);
            $newStatus = ($current === 'active') ? 'disabled' : 'active';
            $stmt = $pdo->prepare("UPDATE studlog_tbl SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $studentId]);
            header('Location: manage_students.php?success=status_updated');
            exit();
        }

    } catch (PDOException $e) {
        error_log('Student management error: ' . $e->getMessage());
        header('Location: manage_students.php?error=database_error');
        exit();
    }
}

// Fetch students
try {
  $stmt = $pdo->query("SELECT id, name, email, course, level, contact_number, student_number, COALESCE(status,'active') AS status FROM studlog_tbl ORDER BY id DESC");
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    $students = [];
    error_log('Fetch students failed: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Manage Students - CvSU Unifit</title>
    <link rel="stylesheet" href="styles.css" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet" />
    <style>
      .students-header { display:flex; justify-content:space-between; align-items:center; margin: 1.5rem 0; background:#fff; padding:1rem 1.25rem; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,.08); }
      .students-table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,.08); }
      .students-table th, .students-table td { padding:12px 14px; border-bottom:1px solid #eee; text-align:left; font-size:.95rem; }
      .students-table thead th { background:#f8f9fa; color:#555; font-weight:600; }
      .status-badge.student-active { background:rgba(40,167,69,.12); color:#28a745; border:1px solid rgba(40,167,69,.22); padding:3px 8px; border-radius:999px; font-size:.82rem; }
      .status-badge.student-disabled { background:rgba(108,117,125,.12); color:#6c757d; border:1px solid rgba(108,117,125,.22); padding:3px 8px; border-radius:999px; font-size:.82rem; }
      .students-actions { display:flex; gap:.4rem; flex-wrap:wrap; }
      .page-wrap { padding: 2rem; min-height: calc(100vh - 80px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
      
      /* Modal Styles */
      .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
      }
      
      .modal-content {
        background-color: #fff;
        margin: 2% auto;
        padding: 0;
        border-radius: 15px;
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        animation: modalSlideIn 0.3s ease-out;
      }
      
      @keyframes modalSlideIn {
        from { opacity: 0; transform: translateY(-50px); }
        to { opacity: 1; transform: translateY(0); }
      }
      
      .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem 2rem;
        border-bottom: 1px solid #eee;
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
      }
      
      .modal-header h3 {
        margin: 0;
        color: #2d872d;
        font-size: 1.4rem;
        font-weight: 600;
      }
      
      .close {
        color: #999;
        font-size: 2rem;
        font-weight: bold;
        cursor: pointer;
        border: none;
        background: none;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.3s ease;
      }
      
      .close:hover {
        color: #dc3545;
        background: rgba(220, 53, 69, 0.1);
      }
      
      .form-group {
        margin-bottom: 1.5rem;
        padding: 0 2rem;
      }
      
      .form-group:first-of-type {
        margin-top: 1.5rem;
      }
      
      .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: #333;
        font-size: 0.95rem;
      }
      
      .form-group input,
      .form-group select {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 0.95rem;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
        box-sizing: border-box;
      }
      
      .form-group input:focus,
      .form-group select:focus {
        outline: none;
        border-color: #2d872d;
        box-shadow: 0 0 0 3px rgba(45, 135, 45, 0.1);
      }
      
      .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        padding: 1.5rem 2rem;
        border-top: 1px solid #eee;
        background: #f8f9fa;
        border-radius: 0 0 15px 15px;
      }
      
      .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 8px;
        font-size: 0.95rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
      }
      
      .btn-primary {
        background: linear-gradient(135deg, #2d872d, #18891d);
        color: white;
      }
      
      .btn-primary:hover {
        background: linear-gradient(135deg, #18891d, #0f5f0f);
        transform: translateY(-1px);
      }
      
      .btn-secondary {
        background: #6c757d;
        color: white;
      }
      
      .btn-secondary:hover {
        background: #5a6268;
        transform: translateY(-1px);
      }
      
      @media (max-width: 768px) {
        .modal-content {
          width: 95%;
          margin: 5% auto;
          max-height: 85vh;
        }
        
        .modal-header,
        .form-group,
        .form-actions {
          padding-left: 1.5rem;
          padding-right: 1.5rem;
        }
        
        .form-actions {
          flex-direction: column;
        }
        
        .btn {
          width: 100%;
          justify-content: center;
        }
      }
    </style>
</head>
<body>
    <nav>
        <div class="nav__header">
            <div class="nav__logo">
                            <a href="home.php" class="logo">
                                <img src="assets/logo1.png" alt="CvSU Unifit" class="logo-img">
                            </a>
            </div>
            <div class="nav__menu__btn" id="menu-btn">
                <i class="ri-menu-line"></i>
            </div>
        </div>
        <ul class="nav__links" id="nav-links">
            <li><a href="admin-dashboard.php">Dashboard</a></li>
            <li><a href="manage_products.php">Manage Products</a></li>
            <li><a href="manage_students.php" class="active">Manage Students</a></li>
            <li><a href="manage_orders.php#orders">Manage Orders</a></li>
            <li><a href="logout.php" class="signin-btn">Logout</a></li>
        </ul>
    </nav>

    <div class="page-wrap">
      <?php if ($success): ?>
        <div class="alert alert-success">
          <?php
            switch ($success) {
              case 'updated': echo '<i class="ri-check-line"></i> Student updated successfully!'; break;
              case 'status_updated': echo '<i class="ri-check-line"></i> Student status updated!'; break;
              default: echo 'Action completed successfully!';
            }
          ?>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-error"><i class="ri-error-warning-line"></i> An error occurred. Please try again.</div>
      <?php endif; ?>

      <div class="students-header">
        <h2 style="margin:0; display:flex; align-items:center; gap:.5rem;"><i class="ri-team-line"></i> Manage Students</h2>
        <div style="opacity:.7; font-size:.95rem;">Total: <?php echo count($students); ?></div>
      </div>

      <div style="overflow-x:auto;">
        <table class="students-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Student No.</th>
              <th>Email</th>
              <th>Course</th>
              <th>Level</th>
              <th>Contact</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students)): ?>
              <tr><td colspan="9" style="text-align:center; color:#666;">No students found.</td></tr>
            <?php else: ?>
              <?php foreach ($students as $s): ?>
                <tr>
                  <td><?php echo (int)$s['id']; ?></td>
                  <td><?php echo htmlspecialchars($s['name']); ?></td>
                  <td><?php echo htmlspecialchars($s['student_number']); ?></td>
                  <td><?php echo htmlspecialchars($s['email']); ?></td>
                  <td><?php echo htmlspecialchars($s['course']); ?></td>
                  <td><?php echo htmlspecialchars($s['level']); ?></td>
                  <td><?php echo htmlspecialchars($s['contact_number']); ?></td>
                  <td>
                    <span class="status-badge <?php echo $s['status'] === 'disabled' ? 'student-disabled' : 'student-active'; ?>">
                      <?php echo ucfirst($s['status']); ?>
                    </span>
                  </td>
                  <td class="students-actions">
                    <button class="btn btn-edit"
                      data-id="<?php echo $s['id']; ?>"
                      data-name="<?php echo htmlspecialchars($s['name'], ENT_QUOTES); ?>"
                      data-student_number="<?php echo htmlspecialchars($s['student_number'], ENT_QUOTES); ?>"
                      data-email="<?php echo htmlspecialchars($s['email'], ENT_QUOTES); ?>"
                      data-course="<?php echo htmlspecialchars($s['course'], ENT_QUOTES); ?>"
                      data-level="<?php echo htmlspecialchars($s['level'], ENT_QUOTES); ?>"
                      data-contact_number="<?php echo htmlspecialchars($s['contact_number'], ENT_QUOTES); ?>"
                      data-status="<?php echo htmlspecialchars($s['status'], ENT_QUOTES); ?>"
                      onclick="openEditStudentModal(this)"><i class="ri-edit-line"></i> Edit</button>

                    <form method="POST" onsubmit="return confirm('Are you sure to <?php echo ($s['status']==='active'?'disable':'enable'); ?> this student?');">
                      <input type="hidden" name="action" value="toggle_status" />
                      <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>" />
                      <input type="hidden" name="current_status" value="<?php echo $s['status']; ?>" />
                      <button type="submit" class="btn btn-toggle"><?php echo $s['status']==='active'?'Disable':'Enable'; ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="studentModal" class="modal">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Edit Student</h3>
          <span class="close" onclick="closeStudentModal()">&times;</span>
        </div>
        <form id="studentForm" method="POST">
          <input type="hidden" name="action" value="update_student" />
          <input type="hidden" name="student_id" id="student_id" />

          <div class="form-group">
            <label for="st_name">Name</label>
            <input type="text" id="st_name" name="name" required />
          </div>

          <div class="form-group">
            <label for="st_student_number">Student Number</label>
            <input type="text" id="st_student_number" name="student_number" required />
          </div>

          <div class="form-group">
            <label for="st_email">Email</label>
            <input type="text" id="st_email" name="email" required />
          </div>

          <div class="form-group">
            <label for="st_course">Course</label>
            <input type="text" id="st_course" name="course" required />
          </div>

          <div class="form-group">
            <label for="st_level">Level</label>
            <input type="text" id="st_level" name="level" required />
          </div>

          <div class="form-group">
            <label for="st_contact">Contact Number</label>
            <input type="text" id="st_contact" name="contact_number" />
          </div>

          <div class="form-group">
            <label for="st_status">Status</label>
            <select id="st_status" name="status">
              <option value="active">Active</option>
              <option value="disabled">Disabled</option>
            </select>
          </div>

          <div class="form-group">
            <label for="st_new_password">New Password (optional)</label>
            <input type="text" id="st_new_password" name="new_password" placeholder="Leave blank to keep current" />
          </div>

          <div class="form-actions">
            <button type="button" class="btn btn-secondary" onclick="closeStudentModal()">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function openEditStudentModal(btn) {
        document.getElementById('student_id').value = btn.getAttribute('data-id');
        document.getElementById('st_name').value = btn.getAttribute('data-name');
        document.getElementById('st_student_number').value = btn.getAttribute('data-student_number');
        document.getElementById('st_email').value = btn.getAttribute('data-email');
  document.getElementById('st_course').value = btn.getAttribute('data-course');
        document.getElementById('st_level').value = btn.getAttribute('data-level');
        document.getElementById('st_contact').value = btn.getAttribute('data-contact_number');
        document.getElementById('st_status').value = btn.getAttribute('data-status') || 'active';
        document.getElementById('st_new_password').value = '';
        document.getElementById('studentModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
      }

      function closeStudentModal() {
        document.getElementById('studentModal').style.display = 'none';
        document.body.style.overflow = '';
      }

      window.addEventListener('click', function(e) {
        const m = document.getElementById('studentModal');
        if (e.target === m) closeStudentModal();
      });
      window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          const m = document.getElementById('studentModal');
          if (m.style.display === 'block') closeStudentModal();
        }
      });
    </script>
</body>
</html> 