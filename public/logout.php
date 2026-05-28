<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
Auth::logout();
redirect(APP_URL . '/login.php');
