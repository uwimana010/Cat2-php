<?php
require_once __DIR__.'/include/db.php';
require_once __DIR__.'/include/auth.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = trim($_POST['username_or_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username_or_email === '' || $password === '') $errors[] = 'All fields are required.';
    if (!$errors) {
        $stmt = $mysqli->prepare('SELECT id, username, email, password_hash, role FROM users WHERE username=? OR email=? LIMIT 1');
        $stmt->bind_param('ss', $username_or_email, $username_or_email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            if ($user['role'] === 'admin') {
                header('Location: admin/index.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $errors[] = 'Wrong username/email or password.';
        }
    }
}
?>
<?php require_once __DIR__.'/include/header.php'; ?>
<?php require_once __DIR__.'/include/navbar.php'; ?>
<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card">
        <div class="card-body">
          <h4 class="mb-3">Login</h4>
          <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div><?php endif; ?>
          <form method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Username or Email</label>
              <input name="username_or_email" class="form-control" required value="<?= htmlspecialchars($_POST['username_or_email'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-primary" type="submit">Login</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/include/footer.php'; ?>
