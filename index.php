<?php
/**
 * Vybare ERP - Entry Point
 */
session_start();
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('modules/dashboard/index.php');
} else {
    redirect('modules/auth/login.php');
}
