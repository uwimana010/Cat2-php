<?php
require_once __DIR__.'/../include/db.php';
require_once __DIR__.'/../include/auth.php';
require_admin();

$errors = []; $info = null;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $title = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

  if ($title==='' || $author==='' || $category==='') $errors[] = 'All fields required.';
  if (!$errors) {
    if ($id > 0) {
      $stmt = $mysqli->prepare('UPDATE books SET title=?, author=?, category=? WHERE book_id=?');
      $stmt->bind_param('sssi', $title, $author, $category, $id);
      $ok = $stmt->execute(); $stmt->close();
      $info = $ok ? 'Book updated.' : 'Update failed.';
    } else {
      $stmt = $mysqli->prepare('INSERT INTO books (title, author, category) VALUES (?,?,?)');
      $stmt->bind_param('sss', $title, $author, $category);
      $ok = $stmt->execute(); $stmt->close();
      $info = $ok ? 'Book added.' : 'Create failed.';
    }
  }
}

if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $stmt = $mysqli->prepare('DELETE FROM books WHERE book_id=?');
  $stmt->bind_param('i', $id);
  $ok = $stmt->execute(); $stmt->close();
  $info = $ok ? 'Book deleted.' : 'Delete failed.';
}

$books = $mysqli->query('SELECT * FROM books ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);

$edit = null;
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $stmt = $mysqli->prepare('SELECT * FROM books WHERE book_id=?');
  $stmt->bind_param('i', $id);
  $stmt->execute(); $res = $stmt->get_result(); $edit = $res->fetch_assoc(); $stmt->close();
}
?>
<?php require_once __DIR__.'/../include/header.php'; ?>
<?php require_once __DIR__.'/../include/navbar.php'; ?>
<div class="container my-4">
  <h3>Manage Books</h3>
  <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?></div><?php endif; ?>
  <?php if ($info): ?><div class="alert alert-info"><?= htmlspecialchars($info) ?></div><?php endif; ?>

  <div class="row g-4">
    <div class="col-md-5">
      <div class="card"><div class="card-body">
        <h5><?= $edit ? 'Edit Book' : 'Add Book' ?></h5>
        <form method="post" novalidate>
          <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['book_id'] ?>"><?php endif; ?>
          <div class="mb-3"><label class="form-label">Title</label>
            <input class="form-control" name="title" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>"></div>
          <div class="mb-3"><label class="form-label">Author</label>
            <input class="form-control" name="author" required value="<?= htmlspecialchars($edit['author'] ?? '') ?>"></div>
          <div class="mb-3"><label class="form-label">Category</label>
            <input class="form-control" name="category" required value="<?= htmlspecialchars($edit['category'] ?? '') ?>"></div>
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Add' ?></button>
          <?php if ($edit): ?><a class="btn btn-secondary ms-2" href="books.php">Cancel</a><?php endif; ?>
        </form>
      </div></div>
    </div>

    <div class="col-md-7">
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead><tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($books as $b): ?>
            <tr>
              <td><?= (int)$b['book_id'] ?></td>
              <td><?= htmlspecialchars($b['title']) ?></td>
              <td><?= htmlspecialchars($b['author']) ?></td>
              <td><?= htmlspecialchars($b['category']) ?></td>
              <td><span class="badge bg-<?= $b['availability']==='available'?'success':'secondary' ?>"><?= htmlspecialchars($b['availability']) ?></span></td>
              <td>
                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$b['book_id'] ?>">Edit</a>
                <a class="btn btn-sm btn-outline-danger" href="?delete=<?= (int)$b['book_id'] ?>" onclick="return confirm('Delete this book?')">Delete</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/../include/footer.php'; ?>
