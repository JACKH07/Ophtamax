<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../_factures.php';
api_require_cabinet($pdo);
api_consultation_ensure($pdo);
api_facture_ensure($pdo);
$tenant = api_tenant();

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM t_consultations WHERE id_societe = ? AND DATE(datecons) = ? AND uid IS NOT NULL AND uid <> ''"
);
$sumStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE id_societe = ? AND statut = 'payee' AND date_fact = ?"
);
$activity = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $countStmt->execute([$tenant, $day]);
    $sumStmt->execute([$tenant, $day]);
    $activity[] = [
        'date' => $day,
        'label' => date('D', strtotime($day)),
        'consultations' => (int) $countStmt->fetchColumn(),
        'recettes' => (float) $sumStmt->fetchColumn(),
    ];
}

$diagRows = api_top_diagnostics($pdo, $tenant);
$sum = max(1, array_sum(array_column($diagRows, 'total')));

api_json([
    'activity_7d' => $activity,
    'diagnostics' => array_map(static fn ($r) => [
        'label' => (string) $r['label'],
        'percent' => (int) round(((int) $r['total'] / $sum) * 100),
    ], $diagRows),
]);
