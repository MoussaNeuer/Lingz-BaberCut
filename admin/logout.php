<?php
require_once __DIR__ . '/../config/app.php';
session_name(SESSION_NAME);
session_start();
session_destroy();
// Chemin relatif depuis admin/
header('Location: login.php');
exit;
