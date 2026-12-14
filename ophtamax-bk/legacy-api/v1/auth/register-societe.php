<?php
require_once __DIR__ . '/../_bootstrap.php';
api_platform_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Méthode non autorisée', 405);
}

$settings = api_platform_settings_all($pdo);
if (((string) ($settings['inscription_ouverte'] ?? '0')) !== '1') {
    api_error('Les inscriptions sont temporairement fermées', 403);
}

$body = api_body();

$code = strtoupper(trim((string) ($body['code'] ?? '')));
$raison = trim((string) ($body['raison_sociale'] ?? $body['nom'] ?? ''));
$nom = trim((string) ($body['nom'] ?? $raison));
$adresse = trim((string) ($body['adresse'] ?? ''));
$ville = trim((string) ($body['ville'] ?? ''));
$pays = trim((string) ($body['pays'] ?? ''));
$telephone = trim((string) ($body['telephone'] ?? ''));
$emailSociete = trim((string) ($body['email'] ?? ''));
$slogan = trim((string) ($body['slogan'] ?? ''));
$nomDirigeant = trim((string) ($body['nom_dirigeant'] ?? ''));
$devise = trim((string) ($body['devise'] ?? $settings['devise_defaut'] ?? 'XOF'));
if ($devise === '') {
    $devise = 'XOF';
}

$adminNom = trim((string) ($body['admin_nom'] ?? ''));
$adminPrenoms = trim((string) ($body['admin_prenoms'] ?? ''));
$adminLogin = trim((string) ($body['admin_login'] ?? ''));
$adminEmail = trim((string) ($body['admin_email'] ?? $emailSociete));
$adminPassword = (string) ($body['admin_password'] ?? '');

if ($code === '' || $raison === '') {
    api_error('Code et raison sociale obligatoires', 422);
}
if (!preg_match('/^[A-Z0-9_-]{3,20}$/', $code)) {
    api_error('Code société invalide (3-20 caractères, A-Z / 0-9 / _ / -)', 422);
}
if ($adminNom === '' || $adminPrenoms === '' || $adminLogin === '' || $adminPassword === '') {
    api_error('Compte administrateur incomplet (nom, prénoms, identifiant, mot de passe)', 422);
}
if (strlen($adminPassword) < 8) {
    api_error('Le mot de passe doit contenir au moins 8 caractères', 422);
}
if ($adminEmail !== '' && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    api_error('E-mail administrateur invalide', 422);
}

$checkCode = $pdo->prepare('SELECT id FROM societes WHERE code = ? LIMIT 1');
$checkCode->execute([$code]);
if ($checkCode->fetch()) {
    api_error('Ce code société existe déjà', 422);
}

$checkLogin = $pdo->prepare(
    'SELECT id FROM users WHERE login_user = ? OR LOWER(email) = LOWER(?) LIMIT 1'
);
$checkLogin->execute([$adminLogin, $adminEmail !== '' ? $adminEmail : $adminLogin]);
if ($checkLogin->fetch()) {
    api_error('Identifiant ou e-mail déjà utilisé', 422);
}

$now = date('Y-m-d H:i:s');
$hash = api_hash_password($adminPassword);
$userId = api_new_id();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO societes
            (code, raison_sociale, nom, slogan, sigle, adresse, ville, pays, telephone, contact, email, site_web, nom_dirigeant, devise, actif, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
    );
    $stmt->execute([
        $code,
        $raison,
        $nom,
        $slogan,
        '',
        $adresse,
        $ville,
        $pays,
        $telephone,
        $telephone,
        $emailSociete,
        '',
        $nomDirigeant,
        $devise,
        $now,
        $now,
    ]);
    $societeId = (string) $pdo->lastInsertId();

    $fullName = trim($adminPrenoms . ' ' . $adminNom);
    $stmt = $pdo->prepare(
        'INSERT INTO users (id, name, email, login_user, pswrd, password, nom, prenoms, id_role, fonction, id_societe, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId,
        $fullName !== '' ? $fullName : $adminLogin,
        $adminEmail !== '' ? $adminEmail : ($adminLogin . '@' . strtolower($code) . '.local'),
        $adminLogin,
        $hash,
        $hash,
        $adminNom,
        $adminPrenoms,
        'ADMIN',
        'Administrateur',
        $societeId,
        $now,
        $now,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[ophtamax] inscription: ' . $e->getMessage());
    api_error('Inscription impossible, réessayez plus tard', 500);
}

$stmt = $pdo->prepare('SELECT * FROM societes WHERE id = ?');
$stmt->execute([$societeId]);
$societe = api_map_societe($stmt->fetch(PDO::FETCH_ASSOC) ?: []);

api_json([
    'societe' => $societe,
    'admin_login' => $adminLogin,
], 201, 'Cabinet inscrit avec succès. Vous pouvez vous connecter.');
