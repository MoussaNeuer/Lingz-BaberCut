<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=UTF-8');
setSecurityHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Méthode non autorisée.');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) jsonResponse(false, 'Données invalides.');

$clientType  = trim($input['client_type']  ?? '');
$serviceId   = (int)($input['service_id']  ?? 0);
$selectedDay = trim($input['selected_day'] ?? '');
$fullName    = trim($input['full_name']    ?? '');
$phone       = preg_replace('/\s+/', '', trim($input['phone'] ?? ''));

// Validations
if (!in_array($clientType, ['child', 'adult', 'vip']))     jsonResponse(false, 'Type de client invalide.');
if ($serviceId <= 0)                                      jsonResponse(false, 'Service invalide.');
if (!array_key_exists($selectedDay, AVAILABLE_DAYS))     jsonResponse(false, 'Jour invalide.');
if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) jsonResponse(false, 'Nom invalide (2 à 150 caractères).');
if (!preg_match('/^(\+?221)?[0-9]{8,9}$/', $phone))     jsonResponse(false, 'Numéro de téléphone invalide.');

$pdo = getDB();
try {
    $pdo->beginTransaction();

    // 1. Vérifier le service
    $s = $pdo->prepare("SELECT * FROM services WHERE id=? AND category=? AND is_active=1");
    $s->execute([$serviceId, $clientType]);
    $service = $s->fetch();
    if (!$service) {
        $pdo->rollBack();
        jsonResponse(false, 'Service introuvable.');
    }

    // 2. Vérifier le slot (avec lock)
    $sl = $pdo->prepare("SELECT * FROM daily_slots WHERE day_date=? FOR UPDATE");
    $sl->execute([$selectedDay]);
    $slot = $sl->fetch();
    if (!$slot) {
        $pdo->rollBack();
        jsonResponse(false, 'Jour introuvable.');
    }
    if ($slot['is_closed']) {
        $pdo->rollBack();
        jsonResponse(false, 'Ce jour est fermé.');
    }
    if ($slot['current_reservations'] >= $slot['max_reservations']) {
        $pdo->rollBack();
        jsonResponse(false, 'Ce jour est complet. Choisissez un autre jour.');
    }

    // 3. Anti double réservation
    $chk = $pdo->prepare("SELECT id FROM reservations WHERE phone=? AND selected_day=? AND status NOT IN ('cancelled')");
    $chk->execute([$phone, $selectedDay]);
    if ($chk->fetch()) {
        $pdo->rollBack();
        jsonResponse(false, 'Une réservation existe déjà pour ce numéro ce jour-là.');
    }

    // 4. Créer la réservation
    $code  = generateReservationCode($pdo);
    $token = generateCancelToken();

    // Calculer le numéro de passage du jour (toutes réservations non-annulées)
    $qStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations 
     WHERE selected_day = ? AND status NOT IN ('cancelled')"
    );
    $qStmt->execute([$selectedDay]);
    $queueNumber = (int)$qStmt->fetchColumn() + 1;

    // Générer le ticket_code unique : LBC-YYYYMMDD-NNN
    $datePart   = date('Ymd', strtotime($selectedDay));
    $ticketCode = 'LBC-' . $datePart . '-' . str_pad($queueNumber, 3, '0', STR_PAD_LEFT);

    // Sécurité : si ticket_code déjà pris (rare mais possible), incrémenter
    $chkTicket = $pdo->prepare("SELECT id FROM reservations WHERE ticket_code = ?");
    $chkTicket->execute([$ticketCode]);
    if ($chkTicket->fetch()) {
        $queueNumber++;
        $ticketCode = 'LBC-' . $datePart . '-' . str_pad($queueNumber, 3, '0', STR_PAD_LEFT);
    }

    $pdo->prepare(
        "INSERT INTO reservations 
     (reservation_code, full_name, phone, client_type, service_id, service_name, 
      price, selected_day, status, cancel_token, queue_number, ticket_code)
     VALUES (?,?,?,?,?,?,?,?,'pending',?,?,?)"
    )->execute([
        $code,
        $fullName,
        $phone,
        $clientType,
        $service['id'],
        $service['name'],
        $service['price'],
        $selectedDay,
        $token,
        $queueNumber,
        $ticketCode
    ]);
    // 5. Incrémenter slot
    $pdo->prepare("UPDATE daily_slots SET current_reservations=current_reservations+1 WHERE day_date=?")
        ->execute([$selectedDay]);

    $pdo->commit();
    jsonResponse(true, 'Réservation créée.', [
        'reservation_code' => $code,
        'cancel_token'     => $token,
        'ticket_code'      => $ticketCode,
        'queue_number'     => $queueNumber,
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Reserve error: ' . $e->getMessage());
    jsonResponse(false, 'Erreur serveur. Réessayez.');
}
