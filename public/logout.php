<?php
require_once __DIR__ . '/../includes/auth.php';

// Logout wajib melalui POST dengan token CSRF yang valid
verify_csrf_or_abort();

logout_petugas();
start_app_session();
set_flash('success', 'Anda telah keluar dari sistem.');
redirect('login.php');
