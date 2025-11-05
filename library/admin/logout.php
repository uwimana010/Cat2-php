<?php
require_once __DIR__.'/../include/auth.php';
session_destroy();
header('Location: /library/index.php?msg=Logged+out');
exit;
