<?php
require_once __DIR__ . '/../_bootstrap.php';
api_require_super_admin($pdo);
api_consultation_ensure($pdo);

$safeCount = static function (PDO $pdo, string $sql): int {
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
};

$safeSum = static function (PDO $pdo, string $sql): float {
    try {
        return (float) $pdo->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0.0;
    }
};

$series = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $label = date('d/m', strtotime($day));
    $consultations = 0;
    $ca = 0.0;
    try {
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM t_consultations WHERE DATE(datecons) = ? AND uid IS NOT NULL AND uid <> ''"
        );
        $st->execute([$day]);
        $consultations = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        // ignore
    }
    try {
        $st = $pdo->prepare(
            "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE statut = 'payee' AND date_fact = ?"
        );
        $st->execute([$day]);
        $ca = (float) $st->fetchColumn();
    } catch (Throwable $e) {
        // ignore
    }
    $series[] = [
        'date' => $day,
        'label' => $label,
        'consultations' => $consultations,
        'ca' => $ca,
    ];
}

api_json([
    'societes_total' => $safeCount($pdo, 'SELECT COUNT(*) FROM societes'),
    'societes_actives' => $safeCount($pdo, 'SELECT COUNT(*) FROM societes WHERE actif = 1'),
    'users_total' => $safeCount(
        $pdo,
        "SELECT COUNT(*) FROM users WHERE UPPER(COALESCE(id_role, '')) <> 'SUPER_ADMIN'"
    ),
    'patients_total' => $safeCount($pdo, 'SELECT COUNT(*) FROM t_patients'),
    'consultations_total' => $safeCount(
        $pdo,
        "SELECT COUNT(*) FROM t_consultations WHERE uid IS NOT NULL AND uid <> ''"
    ),
    'consultations_today' => $safeCount(
        $pdo,
        "SELECT COUNT(*) FROM t_consultations WHERE DATE(datecons) = CURDATE() AND uid IS NOT NULL AND uid <> ''"
    ),
    'rdv_today' => $safeCount(
        $pdo,
        "SELECT COUNT(*) FROM t_agendas WHERE kind = 'rdv' AND DATE(event_at) = CURDATE()"
    ),
    'file_attente_today' => $safeCount(
        $pdo,
        "SELECT COUNT(*) FROM t_agendas WHERE kind = 'file' AND DATE(event_at) = CURDATE()"
    ),
    'ordonnances_total' => $safeCount($pdo, 'SELECT COUNT(*) FROM t_ordonnances'),
    'factures_total' => $safeCount($pdo, 'SELECT COUNT(*) FROM t_factures'),
    'ca_paye' => $safeSum(
        $pdo,
        "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE statut = 'payee'"
    ),
    'ca_impaye' => $safeSum(
        $pdo,
        "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE statut = 'impayee'"
    ),
    'series_7j' => $series,
]);
