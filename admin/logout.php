<?php
/**
 * SmartApply – Admin Session Logout (/admin/logout)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

logout_admin_session();
set_flash('Administrator logged out successfully.', 'info');
redirect_to('admin/login.php');
