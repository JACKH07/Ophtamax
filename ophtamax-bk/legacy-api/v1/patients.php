<?php
require_once __DIR__ . '/_bootstrap.php';
$user = api_require_cabinet($pdo);
api_consultation_ensure($pdo);
$tenant = api_tenant();

$method = $_SERVER['REQUEST_METHOD'];
$id = api_route_id();
$action = api_route_action();

if ($id && $action === 'consultations' && $method === 'GET') {
    $stmt = $pdo->prepare(
        "SELECT * FROM t_consultations WHERE idpatients = ? AND id_societe = ? AND uid IS NOT NULL AND uid <> '' ORDER BY datecons DESC"
    );
    $stmt->execute([$id, $tenant]);
    api_json(array_map('api_map_consultation', $stmt->fetchAll(PDO::FETCH_ASSOC)));
}

if ($method === 'GET' && !$id) {
    $search = trim((string) ($_GET['search'] ?? ''));
    $assurance = trim((string) ($_GET['assurance'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = min(200, max(1, (int) ($_GET['per_page'] ?? 10)));
    $offset = ($page - 1) * $perPage;

    $where = ['id_societe = ?'];
    $params = [$tenant];
    if ($search !== '') {
        $where[] = '(nom LIKE ? OR prenoms LIKE ? OR contact LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($assurance !== '') {
        $where[] = 'assurance = ?';
        $params[] = $assurance;
    }
    $sqlWhere = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM t_patients WHERE {$sqlWhere}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT p.*, (
        SELECT MAX(c.datecons) FROM t_consultations c WHERE c.idpatients = p.id AND c.id_societe = p.id_societe
      ) AS derniere_visite
      FROM t_patients p
      WHERE {$sqlWhere}
      ORDER BY UPPER(TRIM(p.nom)) ASC, UPPER(TRIM(p.prenoms)) ASC
      LIMIT {$perPage} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    api_json(array_map('api_map_patient', $stmt->fetchAll(PDO::FETCH_ASSOC)), 200, 'ok', [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
    ]);
}

if ($method === 'GET' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM t_patients WHERE id = ? AND id_societe = ? LIMIT 1');
    $stmt->execute([$id, $tenant]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        api_error('Patient introuvable', 404);
    }
    api_json(api_map_patient($row));
}

if ($method === 'POST' && !$id) {
    api_require_cabinet_permission($user, 'patients.create');
    $body = api_body();
    foreach (['nom', 'prenom', 'sexe', 'date_nais', 'contact'] as $field) {
        if (!isset($body[$field]) || trim((string) $body[$field]) === '') {
            api_error("Champ requis: {$field}", 422);
        }
    }
    $newId = api_new_id();
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare(
        'INSERT INTO t_patients (id, id_societe, nom, prenoms, sexe, datenaissance, profession, contact, assurance, antecedents, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $newId,
        $tenant,
        trim((string) $body['nom']),
        trim((string) $body['prenom']),
        strtoupper(substr((string) $body['sexe'], 0, 1)),
        (string) $body['date_nais'],
        (string) ($body['profession'] ?? ''),
        (string) $body['contact'],
        (string) ($body['assurance'] ?? ''),
        (string) ($body['antecedents'] ?? ''),
        $now,
        $now,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM t_patients WHERE id = ? AND id_societe = ?');
    $stmt->execute([$newId, $tenant]);
    api_json(api_map_patient($stmt->fetch(PDO::FETCH_ASSOC)), 201, 'Patient créé');
}

if ($method === 'PUT' && $id) {
    api_require_cabinet_permission($user, 'patients.edit');
    $body = api_body();
    $stmt = $pdo->prepare('SELECT id FROM t_patients WHERE id = ? AND id_societe = ? LIMIT 1');
    $stmt->execute([$id, $tenant]);
    if (!$stmt->fetch()) {
        api_error('Patient introuvable', 404);
    }
    $now = date('Y-m-d H:i:s');
    $upd = $pdo->prepare(
        'UPDATE t_patients SET nom=?, prenoms=?, sexe=?, datenaissance=?, profession=?, contact=?, assurance=?, antecedents=?, updated_at=? WHERE id=? AND id_societe=?'
    );
    $upd->execute([
        trim((string) ($body['nom'] ?? '')),
        trim((string) ($body['prenom'] ?? '')),
        strtoupper(substr((string) ($body['sexe'] ?? 'M'), 0, 1)),
        (string) ($body['date_nais'] ?? ''),
        (string) ($body['profession'] ?? ''),
        (string) ($body['contact'] ?? ''),
        (string) ($body['assurance'] ?? ''),
        (string) ($body['antecedents'] ?? ''),
        $now,
        $id,
        $tenant,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM t_patients WHERE id = ? AND id_societe = ?');
    $stmt->execute([$id, $tenant]);
    api_json(api_map_patient($stmt->fetch(PDO::FETCH_ASSOC)), 200, 'Patient mis à jour');
}

if ($method === 'DELETE' && $id) {
    api_require_cabinet_permission($user, 'patients.delete');
    $stmt = $pdo->prepare('DELETE FROM t_patients WHERE id = ? AND id_societe = ?');
    $stmt->execute([$id, $tenant]);
    if ($stmt->rowCount() === 0) {
        api_error('Patient introuvable', 404);
    }
    api_json(null, 200, 'Patient supprimé');
}

api_error('Méthode non autorisée', 405);
