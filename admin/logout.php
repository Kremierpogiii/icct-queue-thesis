<?php
require_once __DIR__ . '/../lib.php';
start_session();
unset($_SESSION['admin_id'], $_SESSION['admin_username']);
redirect(login_url('admin'));

