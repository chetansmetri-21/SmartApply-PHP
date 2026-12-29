<?php
/**
 * SmartApply – Student Session Logout (/logout)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

logout_student_session();
set_flash('You have been logged out safely.', 'info');
redirect_to('login.php');
