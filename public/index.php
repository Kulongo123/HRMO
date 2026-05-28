<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
if (Auth::check()) {
    redirect(APP_URL . '/dashboard.php');
} else {
    redirect(APP_URL . '/login.php');
}
