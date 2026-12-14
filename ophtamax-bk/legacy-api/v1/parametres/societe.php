<?php
require_once __DIR__ . '/../_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];

function api_societe_map(?array $row): array
{
    $row = $row ?: [];
    return [
        'nom' => (string) ($row['nom'] ?? $row['raison_sociale'] ?? "Centre d'Ophtalmologie"),
        'adresse' => (string) ($row['adresse'] ?? ''),
        'contact' => (string) ($row['contact'] ?? $row['telephone'] ?? ''),
        'slogan' => (string) ($row['slogan'] ?? 'Ophtamax'),
    ];
}

$user = api_require_user($pdo);
$role = api_normalize_role($user['id_role'] ?? null, $user['fonction'] ?? null);

if ($method === 'GET') {
    // Le Super Admin n'a pas de cabinet : en-tête générique
    if ($role === 'SUPER_ADMIN') {
        api_json(api_societe_map([]));
    }
    api_require_cabinet($pdo);
    $stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ? LIMIT 1');
    $stmt->execute([api_tenant()]);
    api_json(api_societe_map($stmt->fetch(PDO::FETCH_ASSOC) ?: []));
}

if ($method === 'PUT') {
    api_require_cabinet($pdo, null, 'settings.manage');
    $body = api_body();
    $nom = trim((string) ($body['nom'] ?? ''));
    $adresse = (string) ($body['adresse'] ?? '');
    $contact = (string) ($body['contact'] ?? '');
    $slogan = (string) ($body['slogan'] ?? '');
    if ($nom === '') {
        api_error('Le nom du cabinet est obligatoire', 422);
    }
    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare(
        'UPDATE societes SET nom=?, raison_sociale=?, adresse=?, contact=?, telephone=?, slogan=?, updated_at=? WHERE id=?'
    );
    $stmt->execute([$nom, $nom, $adresse, $contact, $contact, $slogan, $now, api_tenant()]);

    api_json([
        'nom' => $nom,
        'adresse' => $adresse,
        'contact' => $contact,
        'slogan' => $slogan,
    ], 200, 'Société mise à jour');
}

api_error('Méthode non autorisée', 405);
