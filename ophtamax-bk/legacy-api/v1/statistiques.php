<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_factures.php';
api_require_cabinet($pdo, ['ADMIN', 'OPHT', 'COMPTA', 'ASS']);
api_consultation_ensure($pdo);
api_facture_ensure($pdo);
$tenant = api_tenant();

$monthStart = date('Y-m-01');

$ca = $pdo->prepare(
    "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE id_societe = ? AND statut = 'payee' AND date_fact >= ?"
);
$ca->execute([$tenant, $monthStart]);
$caMois = (float) $ca->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM t_consultations WHERE id_societe = ? AND DATE(datecons) >= ? AND uid IS NOT NULL AND uid <> ''"
);
$stmt->execute([$tenant, $monthStart]);
$consultationsMois = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT idpatients) FROM t_consultations WHERE id_societe = ? AND DATE(datecons) >= ? AND uid IS NOT NULL AND uid <> ''"
);
$stmt->execute([$tenant, $monthStart]);
$nouveaux = (int) $stmt->fetchColumn();

$diagRows = api_top_diagnostics($pdo, $tenant, $monthStart);
$sum = max(1, array_sum(array_column($diagRows, 'total')));

$parMois = [];
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM t_consultations WHERE id_societe = ? AND DATE(datecons) BETWEEN ? AND ? AND uid IS NOT NULL AND uid <> ''"
);
for ($i = 5; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("-{$i} months"));
    $end = date('Y-m-t', strtotime("-{$i} months"));
    $stmt->execute([$tenant, $start, $end]);
    $parMois[] = ['mois' => date('M', strtotime($start)), 'value' => (int) $stmt->fetchColumn()];
}

api_json([
    'consultations_mois' => $consultationsMois,
    'consultations_evolution' => 0,
    'ca_mois' => $caMois,
    'ca_evolution' => 0,
    'nouveaux_patients' => $nouveaux,
    'taux_occupation' => 0,
    'top_diagnostics' => array_map(static fn ($r) => [
        'label' => (string) $r['label'],
        'percent' => (int) round(((int) $r['total'] / $sum) * 100),
    ], $diagRows),
    'consultations_par_mois' => $parMois,
]);
