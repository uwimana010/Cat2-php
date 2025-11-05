<?php
require_once __DIR__.'/include/db.php';
require_once __DIR__.'/include/auth.php';

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $role = ($_POST['role'] ?? 'student') === 'admin' ? 'admin' : 'student';

    if ($username === '' || $email === '' || $student_id === '' || $password === '') $errors[] = 'All fields are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    // No admin code required; admins can be created from this form directly.

    if (!$errors) {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE username=? OR email=? LIMIT 1');
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = 'Username or email already exists.';
        $stmt->close();
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO users (username,email,password_hash,student_id,role) VALUES (?,?,?,?, ?)');
        $stmt->bind_param('sssss', $username, $email, $hash, $student_id, $role);
        if ($stmt->execute()) {
            $success = 'Registration successful. You can now login.';
        } else {
            $errors[] = 'Registration failed.';
        }
        $stmt->close();
    }
}
?>
<?php require_once __DIR__.'/include/header.php'; ?>
<?php require_once __DIR__.'/include/navbar.php'; ?>
<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card">
        <div class="card-body">
          <h4 class="mb-3">Register</h4>
          <?php if ($errors): ?>
            <div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div>
          <?php elseif ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input name="username" class="form-control" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Student ID</label>
              <input name="student_id" class="form-control" required value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="confirm" class="form-control" required minlength="6">
            </div>
            <div class="mb-3">
              <label class="form-label">Role</label>
              <select name="role" class="form-select">
                <option value="student" <?= (($_POST['role'] ?? 'student')==='student')?'selected':'' ?>>Student</option>
                <option value="admin" <?= (($_POST['role'] ?? '')==='admin')?'selected':'' ?>>Admin</option>
              </select>
            </div>
            
            <button class="btn btn-primary" type="submit">Create account</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/include/footer.php'; ?>
