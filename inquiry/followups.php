<?php
/**
 * Follow-Ups — Redirect to Inquiry page
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

header('Location: ' . app_url('inquiry/index.php'));
exit;
