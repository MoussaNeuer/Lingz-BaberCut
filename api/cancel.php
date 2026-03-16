<?php
// api/cancel.php — Annuler une réservation
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
setSecurityHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Méthode non autorisée.');
}

$input = json_decode(file_get_contents('php://input'), true);
$code  = trim($input['code']  ?? '');
$token = trim($input['token'] ?? '');

if (!$code || !$token) {
    jsonResponse(false, 'Paramètres manquants.');
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM reservations WHERE reservation_code = ? AND cancel_token = ? FOR UPDATE");
    $stmt->execute([$code, $token]);
    $res  = $stmt->fetch();

    if (!$res) {
        $pdo->rollBack();
        jsonResponse(false, 'Réservation introuvable ou token invalide.');
    }

    if ($res['status'] === 'cancelled') {
        $pdo->rollBack();
        jsonResponse(false, 'Cette réservation est déjà annulée.');
    }

    if ($res['status'] === 'done') {
        $pdo->rollBack();
        jsonResponse(false, 'Cette réservation est terminée et ne peut plus être annulée.');
    }

    // Annuler
    $stmtUpd = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
    $stmtUpd->execute([$res['id']]);

    // Décrémenter le slot
    $stmtSlot = $pdo->prepare(
        "UPDATE daily_slots SET current_reservations = GREATEST(current_reservations - 1, 0) WHERE day_date = ?"
    );
    $stmtSlot->execute([$res['selected_day']]);

    $pdo->commit();
    jsonResponse(true, 'Réservation annulée avec succès.');

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Cancel error: ' . $e->getMessage());
    jsonResponse(false, 'Erreur serveur.');
}
