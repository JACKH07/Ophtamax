<?php

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_factures.php';
$user = api_require_cabinet($pdo, ['ADMIN', 'SEC', 'COMPTA', 'ASS']);
api_facture_ensure($pdo);
$tenant = api_tenant();

$method = $_SERVER['REQUEST_METHOD'];
$id = api_route_id();

if ($method !== 'GET') {
    api_require_cabinet_permission($user, 'facturation.write');
}

if ($method === 'GET' && !$id) {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int) ($_GET['per_page'] ?? 10)));
    $offset = ($page - 1) * $perPage;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM t_factures WHERE id_societe = ?');
    $stmt->execute([$tenant]);
    $total = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(montantfact), 0) FROM t_factures WHERE id_societe = ? AND statut = 'impayee'");
    $stmt->execute([$tenant]);
    $impayes = (float) $stmt->fetchColumn();
    $stmt = $pdo->prepare(
        api_facture_select_sql() . " WHERE f.id_societe = ? ORDER BY f.date_fact DESC, f.id DESC LIMIT {$perPage} OFFSET {$offset}"
    );
    $stmt->execute([$tenant]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    api_json(array_map(static fn ($row) => api_map_facture($pdo, $row), $rows), 200, null, [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'impayes' => $impayes,
    ]);
}

if ($method === 'GET' && $id) {
    $stmt = $pdo->prepare(api_facture_select_sql() . ' WHERE f.id = ? AND f.id_societe = ? LIMIT 1');
    $stmt->execute([$id, $tenant]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        api_error('Facture introuvable', 404);
    }
    api_json(api_map_facture($pdo, $row));
}

if ($method === 'POST' && !$id) {
    $body = api_body();
    $patientId = trim((string) ($body['patient_id'] ?? ''));
    $date = substr((string) ($body['date'] ?? ''), 0, 10);
    $statut = (string) ($body['statut'] ?? 'impayee');
    $mode = (string) ($body['mode_paiement'] ?? '');
    $lignes = $body['lignes'] ?? [];

    if ($patientId === '' || $date === '' || !is_array($lignes) || $lignes === []) {
        api_error('Patient, date et au moins une ligne sont requis', 422);
    }
    if (!in_array($statut, ['payee', 'partielle', 'impayee'], true)) {
        api_error('Statut invalide', 422);
    }

    $patient = $pdo->prepare('SELECT id FROM t_patients WHERE id = ? AND id_societe = ? LIMIT 1');
    $patient->execute([$patientId, $tenant]);
    if (!$patient->fetch()) {
        api_error('Patient introuvable', 422);
    }

    $total = 0.0;
    $clean = [];
    foreach ($lignes as $ligne) {
        $libelle = trim((string) ($ligne['libelle'] ?? ''));
        $qte = (float) ($ligne['quantite'] ?? 0);
        $prix = (float) ($ligne['prix_unitaire'] ?? 0);
        if ($libelle === '' || $qte < 1) {
            api_error('Chaque ligne doit avoir un libellé et une quantité', 422);
        }
        if ($qte != floor($qte) || $prix < 0) {
            api_error('Quantité entière et prix unitaire positif obligatoires', 422);
        }
        $clean[] = [$libelle, $qte, $prix];
        $total += $qte * $prix;
    }

    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare(
            'INSERT INTO t_factures (id_societe, idpatients, date_fact, modepaiement, montantfact, statut, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $insert->execute([$tenant, $patientId, $date, $mode, $total, $statut]);
        $factureId = (string) $pdo->lastInsertId();

        $line = $pdo->prepare(
            'INSERT INTO t_det_factures (idfacture, lignelibelle, quantite, prixunitaire, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(), NOW())'
        );
        foreach ($clean as [$libelle, $qte, $prix]) {
            $line->execute([$factureId, $libelle, (string) $qte, $prix]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[ophtamax] facture: ' . $e->getMessage());
        api_error('Impossible d\'enregistrer la facture', 500);
    }

    $stmt = $pdo->prepare(api_facture_select_sql() . ' WHERE f.id = ? AND f.id_societe = ? LIMIT 1');
    $stmt->execute([$factureId, $tenant]);
    api_json(api_map_facture($pdo, $stmt->fetch(PDO::FETCH_ASSOC)), 201, 'Facture créée');
}

if ($method === 'DELETE' && $id) {
    $exists = $pdo->prepare('SELECT id FROM t_factures WHERE id = ? AND id_societe = ? LIMIT 1');
    $exists->execute([$id, $tenant]);
    if (!$exists->fetch()) {
        api_error('Facture introuvable', 404);
    }
    $pdo->beginTransaction();
    try {
        $det = $pdo->prepare('DELETE FROM t_det_factures WHERE idfacture = ?');
        $det->execute([$id]);
        $del = $pdo->prepare('DELETE FROM t_factures WHERE id = ? AND id_societe = ?');
        $del->execute([$id, $tenant]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[ophtamax] facture: ' . $e->getMessage());
        api_error('Impossible de supprimer la facture', 500);
    }
    api_json(null, 200, 'Facture supprimée');
}

if ($method === 'PATCH' && $id) {
    $body = api_body();
    $statut = (string) ($body['statut'] ?? '');
    if (!in_array($statut, ['payee', 'partielle', 'impayee'], true)) {
        api_error('Statut invalide', 422);
    }
    $mode = isset($body['mode_paiement']) ? trim((string) $body['mode_paiement']) : null;

    $exists = $pdo->prepare('SELECT id FROM t_factures WHERE id = ? AND id_societe = ? LIMIT 1');
    $exists->execute([$id, $tenant]);
    if (!$exists->fetch()) {
        api_error('Facture introuvable', 404);
    }

    $upd = $pdo->prepare(
        'UPDATE t_factures SET statut = ?, modepaiement = COALESCE(?, modepaiement), updated_at = NOW()
         WHERE id = ? AND id_societe = ?'
    );
    $upd->execute([$statut, $mode !== '' ? $mode : null, $id, $tenant]);

    $stmt = $pdo->prepare(api_facture_select_sql() . ' WHERE f.id = ? AND f.id_societe = ? LIMIT 1');
    $stmt->execute([$id, $tenant]);
    api_json(api_map_facture($pdo, $stmt->fetch(PDO::FETCH_ASSOC)), 200, 'État de la facture mis à jour');
}

api_error('Méthode non autorisée', 405);
