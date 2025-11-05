<?php require_once __DIR__.'/include/header.php'; ?>
<?php require_once __DIR__.'/include/navbar.php'; ?>
<main class="container my-4">
  <div class="row g-4">
    <div class="col-md-8">
      <div class="card card-hover">
        <div class="card-body">
          <h3 class="card-title">Welcome to <?= htmlspecialchars(APP_NAME) ?></h3>
          <p>Register, login, borrow books, and view available stock online.</p>
          <a class="btn btn-primary me-2" href="register.php">Register</a>
          <a class="btn btn-outline-primary" href="books.php">Browse Books</a>
        </div>
      </div>
      <div id="contact" class="card mt-4">
        <div class="card-body">
          <h4>Contact Us</h4>
          <p>Email: info@rpkarongi.ac.rw</p>
          <p>Address: RP Karongi, Rwanda</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-hover">
        <div class="card-body">
          <h5>Quick Links</h5>
          <ul class="list-unstyled">
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php">Create an account</a></li>
            <li><a href="books.php">Available books</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__.'/include/footer.php'; ?>
