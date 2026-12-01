<?php
require_once __DIR__ . '/_bootstrap.php';
api_require_super_admin($pdo);

$method = $_SERVER['REQUEST_METHOD'];
$id = api_route_id();

if ($method === 'GET' && !$id) {
    $q = trim((string) ($_GET['q'] ?? ''));
    $where = ['1=1'];
    $params = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(code LIKE ? OR raison_sociale LIKE ? OR nom LIKE ? OR ville LIKE ? OR email LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $sqlWhere = implode(' AND ', $where);
    $stmt = $pdo->prepare("SELECT * FROM societes WHERE {$sqlWhere} ORDER BY id DESC");
    $stmt->execute($params);
    api_json(array_map('api_map_societe', $stmt->fetchAll(PDO::FETCH_ASSOC)));
}

if ($method === 'GET' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        api_error('Société introuvable', 404);
    }
    api_json(api_map_societe($row));
}

if ($method === 'POST' && !$id) {
    $body = api_body();
    $code = strtoupper(trim((string) ($body['code'] ?? '')));
    $raison = trim((string) ($body['raison_sociale'] ?? $body['nom'] ?? ''));
    $nom = trim((string) ($body['nom'] ?? $raison));
    if ($code === '' || $raison === '') {
        api_error('Code et raison sociale obligatoires', 422);
    }
    $check = $pdo->prepare('SELECT id FROM societes WHERE code = ? LIMIT 1');
    $check->execute([$code]);
    if ($check->fetch()) {
        api_error('Ce code société existe déjà', 422);
    }
    $now = date('Y-m-d H:i:s');
    $actif = !empty($body['actif']) || !isset($body['actif']) ? 1 : 0;
    $stmt = $pdo->prepare(
        'INSERT INTO societes
            (code, raison_sociale, nom, slogan, sigle, adresse, ville, pays, telephone, contact, email, site_web, nom_dirigeant, devise, actif, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $code,
        $raison,
        $nom,
        (string) ($body['slogan'] ?? ''),
        (string) ($body['sigle'] ?? ''),
        (string) ($body['adresse'] ?? ''),
        (string) ($body['ville'] ?? ''),
        (string) ($body['pays'] ?? ''),
        (string) ($body['telephone'] ?? ''),
        (string) ($body['contact'] ?? $body['telephone'] ?? ''),
        (string) ($body['email'] ?? ''),
        (string) ($body['site_web'] ?? ''),
        (string) ($body['nom_dirigeant'] ?? ''),
        (string) ($body['devise'] ?? 'XOF'),
        $actif,
        $now,
        $now,
    ]);
    $newId = (string) $pdo->lastInsertId();
    $stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ?');
    $stmt->execute([$newId]);
    api_json(api_map_societe($stmt->fetch(PDO::FETCH_ASSOC) ?: []), 201, 'Société créée');
}

if (($method === 'PUT' || $method === 'PATCH') && $id) {
    $stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        api_error('Société introuvable', 404);
    }
    $body = api_body();
    $raison = trim((string) ($body['raison_sociale'] ?? $row['raison_sociale']));
    $nom = trim((string) ($body['nom'] ?? $row['nom'] ?? $raison));
    $actif = array_key_exists('actif', $body)
        ? (!empty($body['actif']) ? 1 : 0)
        : (int) ($row['actif'] ?? 1);
    $now = date('Y-m-d H:i:s');
    $upd = $pdo->prepare(
        'UPDATE societes SET
            raison_sociale=?, nom=?, slogan=?, sigle=?, adresse=?, ville=?, pays=?,
            telephone=?, contact=?, email=?, site_web=?, nom_dirigeant=?, devise=?, actif=?, updated_at=?
         WHERE id=?'
    );
    $upd->execute([
        $raison,
        $nom,
        (string) ($body['slogan'] ?? $row['slogan'] ?? ''),
        (string) ($body['sigle'] ?? $row['sigle'] ?? ''),
        (string) ($body['adresse'] ?? $row['adresse'] ?? ''),
        (string) ($body['ville'] ?? $row['ville'] ?? ''),
        (string) ($body['pays'] ?? $row['pays'] ?? ''),
        (string) ($body['telephone'] ?? $row['telephone'] ?? ''),
        (string) ($body['contact'] ?? $row['contact'] ?? ''),
        (string) ($body['email'] ?? $row['email'] ?? ''),
        (string) ($body['site_web'] ?? $row['site_web'] ?? ''),
        (string) ($body['nom_dirigeant'] ?? $row['nom_dirigeant'] ?? ''),
        (string) ($body['devise'] ?? $row['devise'] ?? 'XOF'),
        $actif,
        $now,
        $id,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ?');
    $stmt->execute([$id]);
    api_json(api_map_societe($stmt->fetch(PDO::FETCH_ASSOC) ?: []), 200, 'Société mise à jour');
}

api_error('Méthode non autorisée', 405);
