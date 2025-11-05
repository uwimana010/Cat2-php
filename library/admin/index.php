<?php
require_once __DIR__.'/../include/db.php';
require_once __DIR__.'/../include/auth.php';
require_admin();

// Fetch metrics
$total_users = (int)$mysqli->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_books = (int)$mysqli->query("SELECT COUNT(*) c FROM books")->fetch_assoc()['c'];
$available_books = (int)$mysqli->query("SELECT COUNT(*) c FROM books WHERE availability='available'")->fetch_assoc()['c'];
$borrowed_books = (int)$mysqli->query("SELECT COUNT(*) c FROM books WHERE availability='borrowed'")->fetch_assoc()['c'];
$active_borrows = (int)$mysqli->query("SELECT COUNT(*) c FROM borrowed_books WHERE return_date IS NULL")->fetch_assoc()['c'];

$recent = $mysqli->query("SELECT bb.id, b.title, u.username, bb.borrow_date, bb.return_date
  FROM borrowed_books bb
  JOIN books b ON b.book_id = bb.book_id
  JOIN users u ON u.id = bb.student_id
  ORDER BY bb.borrow_date DESC
  LIMIT 10")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__.'/../include/header.php'; ?>
<?php require_once __DIR__.'/../include/navbar.php'; ?>
<div class="container my-4 admin-dashboard-container">
  <div class="d-flex align-items-center justify-content-between">
    <h3 class="mb-0">Admin Dashboard</h3>
    <a class="btn btn-outline-danger" href="../logout.php">Logout</a>
  </div>
  <div class="row g-3 mt-2">
    <div class="col-md-3">
      <div class="card card-hover"><div class="card-body">
        <div class="text-muted">Students</div>
        <div class="fs-3 fw-bold"><?= $total_users ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card card-hover"><div class="card-body">
        <div class="text-muted">Books</div>
        <div class="fs-3 fw-bold"><?= $total_books ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card card-hover"><div class="card-body">
        <div class="text-muted">Available</div>
        <div class="fs-3 fw-bold text-success"><?= $available_books ?></div>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card card-hover"><div class="card-body">
        <div class="text-muted">Borrowed</div>
        <div class="fs-3 fw-bold text-primary"><?= $borrowed_books ?></div>
      </div></div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <a class="btn btn-primary" href="books.php">Manage Books</a>
    <a class="btn btn-outline-primary" href="borrows.php">Manage Borrows</a>
  </div>

  <div class="card mt-4">
    <div class="card-body">
      <h5 class="card-title">Recent Borrows</h5>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead><tr><th>#</th><th>Title</th><th>Student</th><th>Borrowed</th><th>Returned</th></tr></thead>
          <tbody>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><?= htmlspecialchars($r['title']) ?></td>
              <td><?= htmlspecialchars($r['username']) ?></td>
              <td><?= htmlspecialchars($r['borrow_date']) ?></td>
              <td><?= $r['return_date'] ? htmlspecialchars($r['return_date']) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/../include/footer.php'; ?>
