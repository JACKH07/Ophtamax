<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../_docs.php';
require_once __DIR__ . '/../_factures.php';
api_require_cabinet($pdo);
api_consultation_ensure($pdo);
api_docs_ensure($pdo);
api_facture_ensure($pdo);
$tenant = api_tenant();

$today = date('Y-m-d');
$weekAgo = date('Y-m-d', strtotime('-7 days'));

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM t_consultations
     WHERE id_societe = ? AND DATE(datecons) = ? AND uid IS NOT NULL AND uid <> ''"
);
$stmt->execute([$tenant, $today]);
$consultationsToday = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM t_patients WHERE id_societe = ?');
$stmt->execute([$tenant]);
$patientsTotal = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT idpatients) FROM t_consultations
     WHERE id_societe = ? AND DATE(datecons) >= ? AND uid IS NOT NULL AND uid <> ''"
);
$stmt->execute([$tenant, $weekAgo]);
$newFromConsult = (int) $stmt->fetchColumn();

$planned = $pdo->prepare(
    "SELECT COUNT(*) FROM t_agendas
     WHERE id_societe = ? AND kind = 'rdv' AND DATE(event_at) = ?
       AND statut IN ('planifie', 'en_attente')"
);
$planned->execute([$tenant, $today]);

$waiting = $pdo->prepare(
    "SELECT COUNT(*) FROM t_agendas
     WHERE id_societe = ? AND kind = 'file' AND DATE(event_at) = ?
       AND statut = 'en_attente'"
);
$waiting->execute([$tenant, $today]);

$sum = $pdo->prepare(
    "SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE id_societe = ? AND statut = 'payee' AND date_fact = ?"
);
$sum->execute([$tenant, $today]);
$revenue = (float) $sum->fetchColumn();

api_json([
    'consultations_today' => $consultationsToday,
    'consultations_planned' => (int) $planned->fetchColumn(),
    'patients_waiting' => (int) $waiting->fetchColumn(),
    'average_wait_minutes' => 0,
    'revenue_today' => $revenue,
    'revenue_status' => $revenue > 0 ? 'encaissé' : 'aucune recette',
    'new_patients_week' => $newFromConsult,
    'new_patients_trend_percent' => 0,
    'patients_total' => $patientsTotal,
]);
