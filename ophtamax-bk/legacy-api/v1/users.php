<?php
require_once __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = api_route_id();
$actor = api_require_user($pdo);
$actorRole = api_normalize_role($actor['id_role'] ?? null, $actor['fonction'] ?? null);

$cabinetRoles = ['ADMIN', 'SEC', 'OPHT', 'ASS', 'COMPTA'];

if ($method === 'GET' && !$id) {
    if ($actorRole === 'SUPER_ADMIN') {
        $rows = $pdo->query('SELECT * FROM users ORDER BY nom, prenoms')->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $societeId = $actor['id_societe'] ?? null;
        if ($societeId === null || $societeId === '' || (int) $societeId <= 0) {
            api_error('Compte non rattaché à une société', 403);
        }
        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE id_societe = ?
             AND UPPER(COALESCE(id_role, '')) <> 'SUPER_ADMIN'
             ORDER BY nom, prenoms"
        );
        $stmt->execute([$societeId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $data = array_map(static function ($row) {
        $payload = api_user_payload($row);
        $payload['actif'] = true;
        return $payload;
    }, $rows);
    api_json($data);
}

if ($method === 'GET' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $sameCabinet = $row
        && (string) ($actor['id_societe'] ?? '') !== ''
        && (string) ($row['id_societe'] ?? '') === (string) $actor['id_societe'];
    if (!$row || ($actorRole !== 'SUPER_ADMIN' && !$sameCabinet && $row['id'] !== $actor['id'])) {
        api_error('Utilisateur introuvable', 404);
    }
    $payload = api_user_payload($row);
    $payload['actif'] = true;
    api_json($payload);
}

if ($method === 'POST' && !$id) {
    $actor = api_require_permission($pdo, 'users.manage');

    $body = api_body();
    $nom = trim((string) ($body['nom'] ?? ''));
    $prenoms = trim((string) ($body['prenoms'] ?? ''));
    $login = trim((string) ($body['login_user'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    $fonction = trim((string) ($body['fonction'] ?? ''));
    $role = api_normalize_role($body['id_role'] ?? null, $body['fonction'] ?? null);

    if ($nom === '' || $prenoms === '' || $login === '' || $password === '') {
        api_error('Nom, prénoms, identifiant et mot de passe obligatoires', 422);
    }
    if (strlen($password) < 8) {
        api_error('Le mot de passe doit contenir au moins 8 caractères', 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('E-mail invalide', 422);
    }

    $actorRole = api_normalize_role($actor['id_role'] ?? null, $actor['fonction'] ?? null);

    if ($role === 'SUPER_ADMIN' && $actorRole !== 'SUPER_ADMIN') {
        api_error('Création de Super Admin non autorisée', 403);
    }
    if ($actorRole !== 'SUPER_ADMIN' && !in_array($role, $cabinetRoles, true)) {
        api_error('Rôle non autorisé', 422);
    }

    $societeId = null;
    if ($role !== 'SUPER_ADMIN') {
        if ($actorRole === 'SUPER_ADMIN') {
            $rawSoc = $body['id_societe'] ?? null;
            if ($rawSoc === null || $rawSoc === '') {
                api_error('Société obligatoire pour un utilisateur cabinet', 422);
            }
            $societeId = (string) $rawSoc;
            $chk = $pdo->prepare('SELECT id FROM societes WHERE id = ? LIMIT 1');
            $chk->execute([$societeId]);
            if (!$chk->fetch()) {
                api_error('Société introuvable', 422);
            }
        } else {
            $societeId = $actor['id_societe'] ?? null;
            if ($societeId === null || $societeId === '' || (int) $societeId <= 0) {
                api_error('Compte non rattaché à une société', 403);
            }
            $societeId = (string) $societeId;
        }
    }

    $dup = $pdo->prepare(
        'SELECT id FROM users WHERE login_user = ? OR (email <> \'\' AND LOWER(email) = LOWER(?)) LIMIT 1'
    );
    $dup->execute([$login, $email !== '' ? $email : $login]);
    if ($dup->fetch()) {
        api_error('Identifiant ou e-mail déjà utilisé', 422);
    }

    $now = date('Y-m-d H:i:s');
    $userId = api_new_id();
    $hash = api_hash_password($password);
    $fullName = trim($prenoms . ' ' . $nom);
    if ($fonction === '') {
        $fonction = $role;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (id, name, email, login_user, pswrd, password, nom, prenoms, id_role, fonction, id_societe, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        $fullName !== '' ? $fullName : $login,
        $email !== '' ? $email : ($login . '@local.ophtamax'),
        $login,
        $hash,
        $hash,
        $nom,
        $prenoms,
        $role,
        $fonction,
        $role === 'SUPER_ADMIN' ? null : $societeId,
        $now,
        $now,
    ]);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $payload = api_user_payload($stmt->fetch(PDO::FETCH_ASSOC) ?: []);
    $payload['actif'] = true;
    api_json($payload, 201, 'Utilisateur créé');
}

if ($method === 'DELETE' && $id) {
    api_require_permission($pdo, 'users.manage');
    if ($id === (string) ($actor['id'] ?? '')) {
        api_error('Vous ne pouvez pas supprimer votre propre compte', 422);
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$target) {
        api_error('Utilisateur introuvable', 404);
    }
    $targetRole = api_normalize_role($target['id_role'] ?? null, $target['fonction'] ?? null);
    if ($targetRole === 'SUPER_ADMIN' && $actorRole !== 'SUPER_ADMIN') {
        api_error('Suppression non autorisée', 403);
    }
    if ($actorRole === 'ADMIN') {
        $actorSoc = (string) ($actor['id_societe'] ?? '');
        $targetSoc = (string) ($target['id_societe'] ?? '');
        if ($actorSoc === '' || $actorSoc !== $targetSoc) {
            api_error('Suppression non autorisée', 403);
        }
    }
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    api_json(null, 200, 'Utilisateur supprimé');
}

api_error('Méthode non autorisée', 405);