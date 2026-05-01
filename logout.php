<?php
require_once __DIR__ . '/includes/functions.php';
session_start_secure();

if (is_logged_in()) {
    log_activity('logout', 'Cierre de sesión');
    session_destroy();
}

header('Location: index.php');
exit;
