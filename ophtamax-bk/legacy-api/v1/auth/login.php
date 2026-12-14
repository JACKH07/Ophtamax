<?php
require_once __DIR__ . '/../_bootstrap.php';
api_platform_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Méthode non autorisée', 405);
}

$body = api_body();
$login = trim((string) ($body['login'] ?? ''));
$password = (string) ($body['password'] ?? '');

if ($login === '' || $password === '') {
    api_error('Identifiant et mot de passe requis', 422);
}

$stmt = $pdo->prepare(
    'SELECT * FROM users WHERE login_user = ? OR LOWER(email) = LOWER(?) LIMIT 1'
);
$stmt->execute([$login, $login]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !api_verify_password($password, $user['pswrd'] ?? '')) {
    api_error('Identifiant ou mot de passe incorrect', 401);
}

$payload = api_user_payload($user);

// L'ancien mot de passe par défaut du Super Admin est public : on le refuse.
if ($payload['id_role'] === 'SUPER_ADMIN' && $password === 'superadmin') {
    api_error('Mot de passe par défaut désactivé : définissez SUPERADMIN_PASSWORD (12 caractères min.) dans le .env du serveur', 403);
}

if ($payload['id_role'] !== 'SUPER_ADMIN') {
    $soc = $pdo->prepare('SELECT actif FROM societes WHERE id = ? LIMIT 1');
    $soc->execute([(string) ($user['id_societe'] ?? '')]);
    $actif = $soc->fetchColumn();
    if ($actif === false || (int) $actif !== 1) {
        api_error('Ce cabinet est désactivé. Contactez le support.', 403);
    }
}

// Migration transparente des anciens hash SHA-1 vers bcrypt
if (api_password_needs_rehash($user['pswrd'] ?? '')) {
    $newHash = api_hash_password($password);
    $pdo->prepare('UPDATE users SET pswrd = ?, password = ?, updated_at = ? WHERE id = ?')
        ->execute([$newHash, $newHash, date('Y-m-d H:i:s'), $user['id']]);
}

$token = api_issue_token($payload['id']);

api_json([
    'token' => $token,
    'user' => $payload,
    'permissions' => api_permissions_for_role($payload['id_role']),
], 200, 'Connexion réussie');
