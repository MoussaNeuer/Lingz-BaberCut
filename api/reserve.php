<?php
// api/reserve.php — Créer une réservation
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
setSecurityHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Méthode non autorisée.');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Données invalides.');
}

// Validation des champs requis
$clientType  = trim($input['client_type']  ?? '');
$serviceId   = (int)($input['service_id']  ?? 0);
$selectedDay = trim($input['selected_day'] ?? '');
$fullName    = trim($input['full_name']    ?? '');
$phone       = preg_replace('/\s+/', '', trim($input['phone'] ?? ''));

// Validations
if (!in_array($clientType, ['child', 'adult', 'vip'])) {
    jsonResponse(false, 'Type de client invalide.');
}
if ($serviceId <= 0) {
    jsonResponse(false, 'Service invalide.');
}
if (!array_key_exists($selectedDay, AVAILABLE_DAYS)) {
    jsonResponse(false, 'Jour sélectionné invalide.');
}
if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
    jsonResponse(false, 'Nom complet invalide (2 à 150 caractères).');
}
if (!preg_match('/^(\+?221)?[0-9]{8,9}$/', $phone)) {
    jsonResponse(false, 'Numéro de téléphone invalide. Format accepté: 77 XXX XX XX');
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    // 1. Vérifier que le service existe et correspond au bon type
    $stmtSvc = $pdo->prepare("SELECT * FROM services WHERE id = ? AND category = ? AND is_active = 1");
    $stmtSvc->execute([$serviceId, $clientType]);
    $service = $stmtSvc->fetch();

    if (!$service) {
        $pdo->rollBack();
        jsonResponse(false, 'Service introuvable ou inactif.');
    }

    // 2. Vérifier les places disponibles (WITH ROW LOCK pour anti-race-condition)
    $stmtSlot = $pdo->prepare("SELECT * FROM daily_slots WHERE day_date = ? FOR UPDATE");
    $stmtSlot->execute([$selectedDay]);
    $slot = $stmtSlot->fetch();

    if (!$slot) {
        $pdo->rollBack();
        jsonResponse(false, 'Jour non trouvé.');
    }
    if ($slot['is_closed']) {
        $pdo->rollBack();
        jsonResponse(false, 'Ce jour est fermé. Veuillez choisir un autre jour.');
    }
    if ($slot['current_reservations'] >= $slot['max_reservations']) {
        $pdo->rollBack();
        jsonResponse(false, 'Ce jour est complet. Veuillez choisir un autre jour.');
    }

    // 3. Anti double réservation par téléphone + jour
    $stmtCheck = $pdo->prepare(
        "SELECT id FROM reservations WHERE phone = ? AND selected_day = ? AND status NOT IN ('cancelled')"
    );
    $stmtCheck->execute([$phone, $selectedDay]);
    if ($stmtCheck->fetch()) {
        $pdo->rollBack();
        jsonResponse(false, 'Une réservation existe déjà pour ce numéro ce jour-là.');
    }

    // 4. Créer la réservation
    $code        = generateReservationCode($pdo);
    $cancelToken = generateCancelToken();

    $stmtIns = $pdo->prepare(
        "INSERT INTO reservations 
         (reservation_code, full_name, phone, client_type, service_id, service_name, price, selected_day, status, cancel_token)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
    );
    $stmtIns->execute([
        $code,
        $fullName,
        $phone,
        $clientType,
        $service['id'],
        $service['name'],
        $service['price'],
        $selectedDay,
        $cancelToken,
    ]);

    // 5. Incrémenter le compteur du jour
    $stmtUpd = $pdo->prepare(
        "UPDATE daily_slots SET current_reservations = current_reservations + 1 WHERE day_date = ?"
    );
    $stmtUpd->execute([$selectedDay]);

    $pdo->commit();

    jsonResponse(true, 'Réservation créée avec succès.', [
        'reservation_code' => $code,
        'cancel_token'     => $cancelToken,
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    // Log error en production
    error_log('Reserve error: ' . $e->getMessage());
    jsonResponse(false, 'Erreur serveur. Veuillez réessayer.');
}
