<?php
include '../base.php';

// Clear remember me cookie
setcookie('remember_token', '', time() - 3600, '/');

// Perform normal logout
temp('info', 'Logout successfully');
logout();
redirect('/');