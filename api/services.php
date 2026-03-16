<?php
// api/services.php — Lister les services par type
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
setSecurityHeaders();

$type = trim($_GET['type'] ?? '');

if (!in_array($type, ['child', 'adult', 'vip'])) {
    jsonResponse(false, 'Type invalide.');
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT id, name, price, description FROM services WHERE category = ? AND is_active = 1 ORDER BY sort_order");
$stmt->execute([$type]);
$services = $stmt->fetchAll();

jsonResponse(true, 'OK', ['services' => $services]);
