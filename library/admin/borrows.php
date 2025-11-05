<?php
require_once __DIR__.'/../include/db.php';
require_once __DIR__.'/../include/auth.php';
require_admin();

$errors = []; $info = null;

// Mark returned by admin
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['return_id'])) {
  $borrow_id = (int)$_POST['return_id'];
  // get book and current status
  $stmt = $mysqli->prepare('SELECT book_id, return_date FROM borrowed_books WHERE id=? LIMIT 1');
  $stmt->bind_param('i', $borrow_id);
  $stmt->execute(); $res = $stmt->get_result(); $row = $res->fetch_assoc(); $stmt->close();
  if (!$row) {
    $errors[] = 'Record not found.';
  } elseif (!is_null($row['return_date'])) {
    $errors[] = 'Already returned.';
  } else {
    $book_id = (int)$row['book_id'];
    $mysqli->begin_transaction();
    try {
      $stmt = $mysqli->prepare('UPDATE borrowed_books SET return_date=NOW() WHERE id=?');
      $stmt->bind_param('i', $borrow_id);
      $stmt->execute(); $stmt->close();

      $stmt = $mysqli->prepare('UPDATE books SET availability="available" WHERE book_id=?');
      $stmt->bind_param('i', $book_id);
      $stmt->execute(); $stmt->close();

      $mysqli->commit();
      $info = 'Marked as returned.';
    } catch (Throwable $e) {
      $mysqli->rollback();
      $errors[] = 'Operation failed.';
    }
  }
}

// Filters
$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? 'all'); // all, active, returned

$sql = "SELECT bb.id, u.username, u.student_id, b.title, b.author, bb.borrow_date, bb.return_date
        FROM borrowed_books bb
        JOIN users u ON u.id = bb.student_id
        JOIN books b ON b.book_id = bb.book_id
        WHERE 1";
$params = []; $types = '';

if ($q !== '') {
  $sql .= " AND (u.username LIKE CONCAT('%', ?, '%') OR u.student_id LIKE CONCAT('%', ?, '%') OR b.title LIKE CONCAT('%', ?, '%'))";
  $params[] = $q; $params[] = $q; $params[] = $q; $types .= 'sss';
}
if ($status === 'active') {
  $sql .= ' AND bb.return_date IS NULL';
} elseif ($status === 'returned') {
  $sql .= ' AND bb.return_date IS NOT NULL';
}
$sql .= ' ORDER BY bb.borrow_date DESC';

$stmt = $mysqli->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<?php require_once __DIR__.'/../include/header.php'; ?>
<?php require_once __DIR__.'/../include/navbar.php'; ?>
<div class="container my-4">
  <h3>Manage Borrows</h3>

  <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div><?php endif; ?>
  <?php if ($info): ?><div class="alert alert-success"><?= htmlspecialchars($info) ?></div><?php endif; ?>

  <form class="row g-2 mb-3" method="get">
    <div class="col-md-6">
      <input class="form-control" name="q" placeholder="Search by user, student id, or book title" value="<?= htmlspecialchars($q) ?>">
    </div>
    <div class="col-md-3">
      <select class="form-select" name="status">
        <option value="all" <?= $status==='all'?'selected':'' ?>>All</option>
        <option value="active" <?= $status==='active'?'selected':'' ?>>Active (not returned)</option>
        <option value="returned" <?= $status==='returned'?'selected':'' ?>>Returned</option>
      </select>
    </div>
    <div class="col-md-3 d-grid">
      <button class="btn btn-outline-primary" type="submit">Filter</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead><tr>
        <th>#</th><th>User</th><th>Student ID</th><th>Title</th><th>Author</th><th>Borrowed</th><th>Returned</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['username']) ?></td>
          <td><?= htmlspecialchars($r['student_id']) ?></td>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= htmlspecialchars($r['author']) ?></td>
          <td><?= htmlspecialchars($r['borrow_date']) ?></td>
          <td><?= $r['return_date'] ? htmlspecialchars($r['return_date']) : '-' ?></td>
          <td>
            <?php if (!$r['return_date']): ?>
              <form method="post" onsubmit="return confirm('Mark as returned?')">
                <input type="hidden" name="return_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-success" type="submit">Mark returned</button>
              </form>
            <?php else: ?>
              <button class="btn btn-sm btn-secondary" disabled>Returned</button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__.'/../include/footer.php'; ?>
