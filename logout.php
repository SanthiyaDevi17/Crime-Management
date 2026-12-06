<?php
/**
 * Logout Handler
 * Crime Management System
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

logout_user();
set_flash('info', 'You have been successfully logged out.');
header('Location: login.php');
exit;
