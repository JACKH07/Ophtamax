<?php
require_once __DIR__ . '/../_bootstrap.php';
api_require_super_admin($pdo);
api_consultation_ensure($pdo);

$societesTotal = (int) $pdo->query('SELECT COUNT(*) FROM societes')->fetchColumn();
$societesActives = (int) $pdo->query('SELECT COUNT(*) FROM societes WHERE actif = 1')->fetchColumn();
$usersTotal = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE UPPER(COALESCE(id_role, '')) <> 'SUPER_ADMIN'"
)->fetchColumn();

$patientsTotal = 0;
try {
    $patientsTotal = (int) $pdo->query('SELECT COUNT(*) FROM t_patients')->fetchColumn();
} catch (Throwable $e) {
    $patientsTotal = 0;
}

$consultationsTotal = 0;
$consultationsToday = 0;
try {
    $consultationsTotal = (int) $pdo->query(
        "SELECT COUNT(*) FROM t_consultations WHERE uid IS NOT NULL AND uid <> ''"
    )->fetchColumn();
    $consultationsToday = (int) $pdo->query(
        "SELECT COUNT(*) FROM t_consultations WHERE DATE(datecons) = CURDATE() AND uid IS NOT NULL AND uid <> ''"
    )->fetchColumn();
} catch (Throwable $e) {
    // ignore
}

$recent = $pdo->query(
    'SELECT * FROM societes ORDER BY created_at DESC, id DESC LIMIT 8'
)->fetchAll(PDO::FETCH_ASSOC);

api_json([
    'societes_total' => $societesTotal,
    'societes_actives' => $societesActives,
    'societes_inactives' => max(0, $societesTotal - $societesActives),
    'users_total' => $usersTotal,
    'patients_total' => $patientsTotal,
    'consultations_total' => $consultationsTotal,
    'consultations_today' => $consultationsToday,
    'recent_societes' => array_map('api_map_societe', $recent),
]);
