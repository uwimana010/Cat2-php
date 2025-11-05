<?php
require_once __DIR__.'/include/auth.php';
session_destroy();
header('Location: index.php?msg=Logged+out');
