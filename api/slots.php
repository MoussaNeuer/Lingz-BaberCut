<?php
// api/slots.php — Disponibilités journalières
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
setSecurityHeaders();

$pdo  = getDB();
$stmt = $pdo->query("SELECT day_date, day_label, max_reservations, current_reservations, is_closed FROM daily_slots ORDER BY day_date");
$slots = $stmt->fetchAll();

jsonResponse(true, 'OK', ['slots' => $slots]);
