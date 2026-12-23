<?php
require __DIR__ . '/includes/bootstrap.php';
require_post_csrf();
auth_logout();
session_start();
flash_set('success', 'Anda sudah keluar.');
redirect('login.php');
