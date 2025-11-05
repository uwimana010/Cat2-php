<?php
require_once __DIR__.'/include/db.php';
require_once __DIR__.'/include/auth.php';

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['category'] ?? '');
$sql = 'SELECT * FROM books WHERE 1';
$params = [];
$types = '';

if ($q !== '') {
  $sql .= ' AND (title LIKE CONCAT("%", ?, "%") OR author LIKE CONCAT("%", ?, "%"))';
  $params[] = $q; $params[] = $q; $types .= 'ss';
}
if ($cat !== '') {
  $sql .= ' AND category = ?';
  $params[] = $cat; $types .= 's';
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $mysqli->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$cats = $mysqli->query('SELECT DISTINCT category FROM books ORDER BY category')->fetch_all(MYSQLI_ASSOC);

$errors = []; $info = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_book_id'])) {
  if (!is_logged_in()) { header('Location: login.php?msg=Please+login+to+borrow'); exit; }
  $book_id = (int)$_POST['borrow_book_id'];

  $stmt = $mysqli->prepare('SELECT availability FROM books WHERE book_id=? LIMIT 1');
  $stmt->bind_param('i', $book_id);
  $stmt->execute(); $res = $stmt->get_result(); $book = $res->fetch_assoc(); $stmt->close();

  if (!$book) {
    $errors[] = 'Book not found.';
  } elseif ($book['availability'] !== 'available') {
    $errors[] = 'Book is not available.';
  } else {
    $uid = (int)$_SESSION['user']['id'];
    $mysqli->begin_transaction();
    try {
      $stmt = $mysqli->prepare('INSERT INTO borrowed_books (student_id, book_id) VALUES (?, ?)');
      $stmt->bind_param('ii', $uid, $book_id);
      $stmt->execute(); $stmt->close();

      $stmt = $mysqli->prepare('UPDATE books SET availability="borrowed" WHERE book_id=?');
      $stmt->bind_param('i', $book_id);
      $stmt->execute(); $stmt->close();

      $mysqli->commit();
      $info = 'Book borrowed successfully.';
    } catch (Throwable $e) {
      $mysqli->rollback();
      $errors[] = 'Failed to borrow the book.';
    }
  }
}
?>
<?php require_once __DIR__.'/include/header.php'; ?>
<?php require_once __DIR__.'/include/navbar.php'; ?>
<div class="container my-4">
  <h3>Books</h3>
  <form class="row g-2 mb-3" method="get">
    <div class="col-md-6">
      <input class="form-control" name="q" placeholder="Search by title or author" value="<?= htmlspecialchars($q) ?>">
    </div>
    <div class="col-md-4">
      <select name="category" class="form-select">
        <option value="">All Categories</option>
        <?php foreach ($cats as $c): $val=$c['category']; ?>
          <option value="<?= htmlspecialchars($val) ?>" <?= $cat===$val?'selected':'' ?>><?= htmlspecialchars($val) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-outline-primary" type="submit">Filter</button>
    </div>
  </form>

  <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div><?php endif; ?>
  <?php if ($info): ?><div class="alert alert-success"><?= htmlspecialchars($info) ?></div><?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered align-middle">
      <thead><tr>
        <th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Action</th>
      </tr></thead>
      <tbody>
      <?php foreach ($books as $b): ?>
        <tr>
          <td><?= (int)$b['book_id'] ?></td>
          <td><?= htmlspecialchars($b['title']) ?></td>
          <td><?= htmlspecialchars($b['author']) ?></td>
          <td><?= htmlspecialchars($b['category']) ?></td>
          <td><span class="badge bg-<?= $b['availability']==='available'?'success':'secondary' ?>"><?= htmlspecialchars($b['availability']) ?></span></td>
          <td>
            <?php if ($b['availability']==='available'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="borrow_book_id" value="<?= (int)$b['book_id'] ?>">
                <button class="btn btn-sm btn-primary" type="submit">Borrow</button>
              </form>
            <?php else: ?>
              <button class="btn btn-sm btn-secondary" disabled>Not available</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__.'/include/footer.php'; ?>
