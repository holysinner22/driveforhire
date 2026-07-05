<?php
require_once __DIR__ . '/../config/config.php';
Auth::logout();
flash('You have been logged out.', 'success');
redirect(APP_URL . '/auth/login.php');
