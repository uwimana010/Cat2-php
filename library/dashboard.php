<?php
require_once __DIR__.'/include/db.php';
require_once __DIR__.'/include/auth.php';
require_login();

$uid = (int)$_SESSION['user']['id'];
$errors = []; $info = null;

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['return_id'])) {
  $borrow_id = (int)$_POST['return_id'];
  $stmt = $mysqli->prepare('SELECT book_id, return_date FROM borrowed_books WHERE id=? AND student_id=? LIMIT 1');
  $stmt->bind_param('ii', $borrow_id, $uid);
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
      $info = 'Book returned.';
    } catch (Throwable $e) {
      $mysqli->rollback();
      $errors[] = 'Failed to return.';
    }
  }
}

$stmt = $mysqli->prepare('
  SELECT bb.id, b.title, b.author, b.category, bb.borrow_date, bb.return_date
  FROM borrowed_books bb
  JOIN books b ON b.book_id = bb.book_id
  WHERE bb.student_id = ?
  ORDER BY bb.borrow_date DESC
');
$stmt->bind_param('i', $uid);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<?php require_once __DIR__.'/include/header.php'; ?>
<?php require_once __DIR__.'/include/navbar.php'; ?>
<div class="container my-4">
  <h3>My Borrowed Books</h3>

  <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div><?php endif; ?>
  <?php if ($info): ?><div class="alert alert-success"><?= htmlspecialchars($info) ?></div><?php endif; ?>

  <div class="table-responsive">
    <table class="table table-striped">
      <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Borrowed</th><th>Returned</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= htmlspecialchars($r['author']) ?></td>
          <td><?= htmlspecialchars($r['category']) ?></td>
          <td><?= htmlspecialchars($r['borrow_date']) ?></td>
          <td><?= $r['return_date'] ? htmlspecialchars($r['return_date']) : '-' ?></td>
          <td>
            <?php if (!$r['return_date']): ?>
            <form method="post">
              <input type="hidden" name="return_id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-success" type="submit">Return</button>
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
<?php require_once __DIR__.'/include/footer.php'; ?>
