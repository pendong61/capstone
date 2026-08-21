<?php
require_once __DIR__ . '/../includes/bootstrap.php';

auth_logout($pdo);
session_start();
set_flash('success', 'You have been signed out successfully.');
redirect('index.php');
