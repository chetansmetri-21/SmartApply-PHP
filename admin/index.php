<?php
/**
 * SmartApply – Admin Portal Entry Redirect (/admin)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect_to('admin/dashboard.php');
}
redirect_to('admin/login.php');
