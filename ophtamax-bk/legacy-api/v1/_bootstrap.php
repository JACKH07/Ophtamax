<?php
/**
 * Bootstrap API REST Ophtamax v1 — auth connectée à la BDD existante.
 */

if (!defined('OPHTAMAX_EMBEDDED')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

require_once __DIR__ . '/_cnx.php';
require_once __DIR__ . '/_schema.php';

if (!defined('API_TOKEN_TTL')) {
    define('API_TOKEN_TTL', 86400);
}

function api_respond(array $payload, int $status = 200): void
{
    if (defined('OPHTAMAX_EMBEDDED') && OPHTAMAX_EMBEDDED && class_exists(\App\Support\ApiExitException::class)) {
        throw new \App\Support\ApiExitException($payload, $status);
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_json($data, int $status = 200, ?string $message = null, ?array $meta = null): void
{
    $payload = ['data' => $data];
    if ($message !== null) {
        $payload['message'] = $message;
    }
    if ($meta !== null) {
        $payload['meta'] = $meta;
    }
    api_respond($payload, $status);
}

function api_error(string $message, int $status = 400): void
{
    api_respond(['message' => $message, 'data' => null], $status);
}

function api_body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST ?: [];
    }
    $json = json_decode($raw, true);
    return is_array($json) ? $json : [];
}

function api_normalize_role(?string $idRole, ?string $fonction): string
{
    $candidates = [strtoupper(trim((string) $idRole)), strtoupper(trim((string) $fonction))];
    $map = [
        'SUPER_ADMIN' => 'SUPER_ADMIN',
        'SUPERADMIN' => 'SUPER_ADMIN',
        'SUPER ADMIN' => 'SUPER_ADMIN',
        'ADMIN' => 'ADMIN',
        'ADMINISTRATEUR' => 'ADMIN',
        'SEC' => 'SEC',
        'SECRETAIRE' => 'SEC',
        'SECRETARIAT' => 'SEC',
        'OPHT' => 'OPHT',
        'OPHTALMOLOGISTE' => 'OPHT',
        'ASS' => 'ASS',
        'ASSISTANTE' => 'ASS',
        'ASSISTANT' => 'ASS',
        'ORTHOPTISTE' => 'ASS',
        'COMPTA' => 'COMPTA',
        'COMPTABLE' => 'COMPTA',
    ];
    foreach ($candidates as $c) {
        if (isset($map[$c])) {
            return $map[$c];
        }
    }
    foreach ($candidates as $c) {
        if (str_contains($c, 'SUPER')) return 'SUPER_ADMIN';
        if (str_contains($c, 'ADMIN')) return 'ADMIN';
        if (str_contains($c, 'OPHT')) return 'OPHT';
        if (str_contains($c, 'SEC')) return 'SEC';
        if (str_contains($c, 'ASS') || str_contains($c, 'ORTH')) return 'ASS';
        if (str_contains($c, 'COMPT')) return 'COMPTA';
    }
    return 'ASS';
}

function api_permissions_for_role(string $role): array
{
    $all = [
        'SUPER_ADMIN' => [
            'platform.manage', 'societes.manage', 'users.manage', 'settings.manage',
            'patients.create', 'patients.edit', 'patients.delete',
            'consultations.write', 'ordonnance.print',
            'facturation.write', 'caisse.access',
        ],
        'ADMIN' => [
            'patients.create', 'patients.edit', 'patients.delete',
            'consultations.write', 'ordonnance.print',
            'facturation.write', 'caisse.access',
            'settings.manage', 'users.manage',
        ],
        'SEC' => ['patients.create', 'patients.edit', 'caisse.access'],
        'OPHT' => ['consultations.write', 'ordonnance.print'],
        'ASS' => [
            'patients.create', 'patients.edit',
            'consultations.write', 'ordonnance.print',
            'facturation.write', 'caisse.access',
        ],
        'COMPTA' => ['facturation.write', 'caisse.access'],
    ];
    return $all[$role] ?? [];
}

function api_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (!api_table_exists($pdo, $table)) {
        return false;
    }
    $stmt = $pdo->query("SHOW COLUMNS FROM {$table} LIKE " . $pdo->quote($column));
    return (bool) $stmt->fetch();
}

function api_platform_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    api_app_schema_ensure($pdo);

    if (!api_column_exists($pdo, 'users', 'id_societe')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN id_societe VARCHAR(255) NULL DEFAULT NULL');
    }
    if (!api_column_exists($pdo, 'societes', 'actif')) {
        $pdo->exec('ALTER TABLE societes ADD COLUMN actif TINYINT(1) NOT NULL DEFAULT 1');
    }
    if (!api_column_exists($pdo, 'societes', 'nom')) {
        $pdo->exec('ALTER TABLE societes ADD COLUMN nom VARCHAR(255) NULL');
    }
    if (!api_column_exists($pdo, 'societes', 'slogan')) {
        $pdo->exec('ALTER TABLE societes ADD COLUMN slogan VARCHAR(255) NULL');
    }
    if (!api_column_exists($pdo, 'societes', 'contact')) {
        $pdo->exec('ALTER TABLE societes ADD COLUMN contact VARCHAR(255) NULL');
    }

    $societeId = $pdo->query('SELECT id FROM societes ORDER BY id ASC LIMIT 1')->fetchColumn();
    if (!$societeId) {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            'INSERT INTO societes (code, raison_sociale, nom, slogan, adresse, telephone, contact, devise, actif, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
        );
        $stmt->execute([
            'KAHY01',
            'KAHYDARA',
            'KAHYDARA',
            'Centre d\'Ophtalmologie',
            '',
            '',
            '',
            'XOF',
            $now,
            $now,
        ]);
        $societeId = $pdo->lastInsertId();
    }

    // Lier les comptes cabinet existants à la première société
    $pdo->prepare(
        "UPDATE users SET id_societe = ? WHERE (id_societe IS NULL OR id_societe = 0)
         AND UPPER(COALESCE(id_role, '')) <> 'SUPER_ADMIN'
         AND LOWER(COALESCE(login_user, '')) <> 'superadmin'"
    )->execute([$societeId]);

    // Les hash bcrypt font 60 caractères : élargir les colonnes héritées si besoin
    foreach (['pswrd', 'password'] as $pwdCol) {
        $colInfo = $pdo->query('SHOW COLUMNS FROM users LIKE ' . $pdo->quote($pwdCol))->fetch(PDO::FETCH_ASSOC);
        if ($colInfo && preg_match('/^(var)?char\((\d+)\)/i', (string) $colInfo['Type'], $m) && (int) $m[2] < 255) {
            $pdo->exec("ALTER TABLE users MODIFY {$pwdCol} VARCHAR(255) NULL");
        }
    }

    api_tenant_ensure($pdo, $societeId);

    // Super Admin : accès initial superadmin / superadmin, sans configuration requise.
    // Si SUPERADMIN_PASSWORD (12 caractères min.) est défini, il remplace ce mot de passe.
    $superPassword = (string) ($_ENV['SUPERADMIN_PASSWORD'] ?? getenv('SUPERADMIN_PASSWORD') ?: '');
    $superRow = $pdo->query(
        "SELECT id, pswrd FROM users WHERE UPPER(COALESCE(id_role, '')) = 'SUPER_ADMIN' OR LOWER(login_user) = 'superadmin' LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);
    if ($superRow && strlen($superPassword) >= 12 && api_verify_password('superadmin', $superRow['pswrd'] ?? '')) {
        $newHash = api_hash_password($superPassword);
        $pdo->prepare('UPDATE users SET pswrd = ?, password = ? WHERE id = ?')
            ->execute([$newHash, $newHash, $superRow['id']]);
    }
    if (!$superRow) {
        $now = date('Y-m-d H:i:s');
        $id = api_new_id();
        $hash = api_hash_password(strlen($superPassword) >= 12 ? $superPassword : 'superadmin');
        $stmt = $pdo->prepare(
            'INSERT INTO users (id, name, email, login_user, pswrd, password, nom, prenoms, id_role, fonction, id_societe, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)'
        );
        $stmt->execute([
            $id,
            'Super Admin',
            'superadmin@ophtamax.local',
            'superadmin',
            $hash,
            $hash,
            'Super',
            'Admin',
            'SUPER_ADMIN',
            'Super Administrateur',
            $now,
            $now,
        ]);
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS platform_settings (
            cle VARCHAR(100) NOT NULL PRIMARY KEY,
            valeur TEXT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $defaults = [
        'platform_name' => 'Ophtamax',
        'support_email' => 'support@ophtamax.local',
        'inscription_ouverte' => '0',
        'session_timeout_min' => '30',
        'devise_defaut' => 'XOF',
        'message_maintenance' => '',
    ];
    $nowSettings = date('Y-m-d H:i:s');
    $ins = $pdo->prepare(
        'INSERT IGNORE INTO platform_settings (cle, valeur, updated_at) VALUES (?, ?, ?)'
    );
    foreach ($defaults as $cle => $valeur) {
        $ins->execute([$cle, $valeur, $nowSettings]);
    }
}

function api_platform_settings_all(PDO $pdo): array
{
    api_platform_ensure($pdo);
    $rows = $pdo->query('SELECT cle, valeur FROM platform_settings')->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $row) {
        $out[(string) $row['cle']] = (string) ($row['valeur'] ?? '');
    }
    return $out;
}

function api_user_payload(array $row): array
{
    $role = api_normalize_role($row['id_role'] ?? null, $row['fonction'] ?? null);
    $societeId = $row['id_societe'] ?? null;
    return [
        'id' => (string) ($row['id'] ?? ''),
        'nom' => (string) ($row['nom'] ?? ''),
        'prenoms' => (string) ($row['prenoms'] ?? ''),
        'login_user' => (string) ($row['login_user'] ?? ''),
        'email' => (string) ($row['email'] ?? ''),
        'id_role' => $role,
        'fonction' => (string) ($row['fonction'] ?? $row['id_role'] ?? ''),
        'id_societe' => $societeId !== null && $societeId !== '' ? (string) $societeId : null,
    ];
}

function api_require_super_admin(PDO $pdo): array
{
    $user = api_require_user($pdo);
    $role = api_normalize_role($user['id_role'] ?? null, $user['fonction'] ?? null);
    if ($role !== 'SUPER_ADMIN') {
        api_error('Accès réservé au Super Administrateur', 403);
    }
    return $user;
}

function api_map_societe(array $row): array
{
    return [
        'id' => (string) ($row['id'] ?? ''),
        'code' => (string) ($row['code'] ?? ''),
        'raison_sociale' => (string) ($row['raison_sociale'] ?? ''),
        'nom' => (string) ($row['nom'] ?? $row['raison_sociale'] ?? ''),
        'slogan' => (string) ($row['slogan'] ?? ''),
        'sigle' => (string) ($row['sigle'] ?? ''),
        'adresse' => (string) ($row['adresse'] ?? ''),
        'ville' => (string) ($row['ville'] ?? ''),
        'pays' => (string) ($row['pays'] ?? ''),
        'telephone' => (string) ($row['telephone'] ?? ''),
        'contact' => (string) ($row['contact'] ?? $row['telephone'] ?? ''),
        'email' => (string) ($row['email'] ?? ''),
        'site_web' => (string) ($row['site_web'] ?? ''),
        'nom_dirigeant' => (string) ($row['nom_dirigeant'] ?? ''),
        'devise' => (string) ($row['devise'] ?? 'XOF'),
        'actif' => (int) ($row['actif'] ?? 1) === 1,
        'created_at' => (string) ($row['created_at'] ?? ''),
        'updated_at' => (string) ($row['updated_at'] ?? ''),
    ];
}

/**
 * Secret de signature des tokens : API_TOKEN_SECRET (.env), sinon APP_KEY Laravel,
 * sinon une clé aléatoire propre à cette installation (storage/api_token.key).
 */
function api_token_secret(): string
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }
    $candidates = [
        $_ENV['API_TOKEN_SECRET'] ?? getenv('API_TOKEN_SECRET') ?: null,
    ];
    if (function_exists('config')) {
        try {
            $candidates[] = config('app.key');
        } catch (Throwable $e) {
            // hors Laravel
        }
    }
    $candidates[] = $_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: null;
    foreach ($candidates as $value) {
        $value = trim((string) $value);
        if (strlen($value) >= 32) {
            return $secret = $value;
        }
    }

    // storage/*.key est ignoré par git : chaque installation a sa propre clé
    $file = dirname(__DIR__, 2) . '/storage/api_token.key';
    if (!is_file($file)) {
        $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.key';
        if (@file_put_contents($tmp, bin2hex(random_bytes(32))) !== false) {
            @chmod($tmp, 0600);
            @link($tmp, $file) || is_file($file) || @copy($tmp, $file);
            @unlink($tmp);
        }
    }
    $value = is_file($file) ? trim((string) @file_get_contents($file)) : '';
    if (strlen($value) >= 32) {
        return $secret = $value;
    }
    api_error('Configuration serveur incomplète : définissez APP_KEY dans le .env ou rendez le dossier storage accessible en écriture', 500);
    return '';
}

function api_hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Vérifie un mot de passe ; accepte encore les anciens hash SHA-1 (comptes OpticMax).
 */
function api_verify_password(string $password, ?string $hash): bool
{
    $hash = (string) $hash;
    if ($hash === '') {
        return false;
    }
    if (preg_match('/^[0-9a-f]{40}$/i', $hash)) {
        return hash_equals(strtolower($hash), sha1($password));
    }
    return password_verify($password, $hash);
}

function api_password_needs_rehash(?string $hash): bool
{
    $hash = (string) $hash;
    return preg_match('/^[0-9a-f]{40}$/i', $hash) === 1 || password_needs_rehash($hash, PASSWORD_BCRYPT);
}

function api_issue_token(string $userId): string
{
    $exp = time() + API_TOKEN_TTL;
    $payload = $userId . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, api_token_secret());
    return rtrim(strtr(base64_encode($payload . '|' . $sig), '+/', '-_'), '=');
}

function api_parse_token(?string $token): ?array
{
    if (!$token) {
        return null;
    }
    $raw = base64_decode(strtr($token, '-_', '+/'));
    if ($raw === false) {
        return null;
    }
    $parts = explode('|', $raw);
    if (count($parts) !== 3) {
        return null;
    }
    [$userId, $exp, $sig] = $parts;
    if (!ctype_digit((string) $exp) || (int) $exp < time()) {
        return null;
    }
    $expected = hash_hmac('sha256', $userId . '|' . $exp, api_token_secret());
    if (!hash_equals($expected, $sig)) {
        return null;
    }
    return ['user_id' => $userId, 'exp' => (int) $exp];
}

function api_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';
    if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
        return $m[1];
    }
    return null;
}

function api_require_user(PDO $pdo): array
{
    api_platform_ensure($pdo);
    $parsed = api_parse_token(api_bearer_token());
    if (!$parsed) {
        api_error('Non authentifié', 401);
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$parsed['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        api_error('Session invalide', 401);
    }
    return $user;
}

function api_require_permission(PDO $pdo, string $permission): array
{
    $user = api_require_user($pdo);
    $role = api_normalize_role($user['id_role'] ?? null, $user['fonction'] ?? null);
    if (!in_array($permission, api_permissions_for_role($role), true)) {
        api_error('Accès refusé', 403);
    }
    return $user;
}

/**
 * Tables métier cloisonnées par cabinet (colonne id_societe).
 */
function api_tenant_tables(): array
{
    return ['t_patients', 't_consultations', 't_factures', 't_ordonnances', 't_pr_examens', 't_pr_lunettes', 't_agendas'];
}

/**
 * Ajoute id_societe (+ index) à une table métier si elle existe.
 */
function api_tenant_column_ensure(PDO $pdo, string $table): void
{
    if (!in_array($table, api_tenant_tables(), true) || !api_table_exists($pdo, $table)) {
        return;
    }
    if (!api_column_exists($pdo, $table, 'id_societe')) {
        $pdo->exec("ALTER TABLE {$table} ADD COLUMN id_societe VARCHAR(255) NULL DEFAULT NULL");
        try {
            $pdo->exec("CREATE INDEX {$table}_id_societe_index ON {$table} (id_societe)");
        } catch (Throwable $e) {
            // index déjà présent
        }
    }
}

/**
 * Colonnes id_societe sur les tables métier + rattachement des lignes historiques.
 */
function api_tenant_ensure(PDO $pdo, $defaultSocieteId): void
{
    foreach (api_tenant_tables() as $table) {
        api_tenant_column_ensure($pdo, $table);
    }
    api_tenant_backfill($pdo, $defaultSocieteId);
}

/**
 * Les données importées du dump OpticMax (ou d'anciennes versions) n'ont pas de
 * cabinet : elles appartiennent au cabinet d'origine (première société).
 * Toutes les écritures de l'API renseignent id_societe, donc seules ces lignes-là
 * sont concernées. À rappeler après chaque import/migration de données.
 */
function api_tenant_backfill(PDO $pdo, $defaultSocieteId = null): void
{
    if (!$defaultSocieteId) {
        $defaultSocieteId = $pdo->query('SELECT id FROM societes ORDER BY id ASC LIMIT 1')->fetchColumn();
    }
    if (!$defaultSocieteId) {
        return;
    }
    foreach (api_tenant_tables() as $table) {
        if (api_column_exists($pdo, $table, 'id_societe')) {
            $pdo->prepare("UPDATE {$table} SET id_societe = ? WHERE id_societe IS NULL OR id_societe = ''")
                ->execute([(string) $defaultSocieteId]);
        }
    }
}

/**
 * Exige un utilisateur rattaché à un cabinet actif, avec éventuellement un rôle
 * parmi $roles et/ou une permission. Mémorise le cabinet courant (api_tenant()).
 */
function api_require_cabinet(PDO $pdo, ?array $roles = null, ?string $permission = null): array
{
    $user = api_require_user($pdo);
    $role = api_normalize_role($user['id_role'] ?? null, $user['fonction'] ?? null);
    if ($role === 'SUPER_ADMIN') {
        api_error('Données cabinet non accessibles au Super Administrateur', 403);
    }
    $societeId = trim((string) ($user['id_societe'] ?? ''));
    if ($societeId === '' || $societeId === '0') {
        api_error('Compte non rattaché à une société', 403);
    }
    $stmt = $pdo->prepare('SELECT actif FROM societes WHERE id = ? LIMIT 1');
    $stmt->execute([$societeId]);
    $actif = $stmt->fetchColumn();
    if ($actif === false || (int) $actif !== 1) {
        api_error('Cabinet désactivé ou introuvable', 403);
    }
    if ($roles !== null && !in_array($role, $roles, true)) {
        api_error('Accès refusé', 403);
    }
    if ($permission !== null && !in_array($permission, api_permissions_for_role($role), true)) {
        api_error('Accès refusé', 403);
    }
    $GLOBALS['_API_SOCIETE'] = $societeId;
    $user['_role'] = $role;

    return $user;
}

/**
 * Exige une permission pour la requête courante (après api_require_cabinet).
 */
function api_require_cabinet_permission(array $user, string $permission): void
{
    $role = (string) ($user['_role'] ?? api_normalize_role($user['id_role'] ?? null, $user['fonction'] ?? null));
    if (!in_array($permission, api_permissions_for_role($role), true)) {
        api_error('Accès refusé', 403);
    }
}

/**
 * Identifiant du cabinet de l'utilisateur courant (défini par api_require_cabinet).
 */
function api_tenant(): string
{
    $societeId = (string) ($GLOBALS['_API_SOCIETE'] ?? '');
    if ($societeId === '') {
        api_error('Contexte cabinet manquant', 500);
    }

    return $societeId;
}

function api_route_id(): ?string
{
    return $GLOBALS['_API_ID'] ?? null;
}

function api_route_action(): ?string
{
    return $GLOBALS['_API_ACTION'] ?? null;
}

function api_empty_oeil(): array
{
    return [
        'vl_sans' => '', 'vl_avec' => '', 'vp_sans' => '', 'vp_avec' => '',
        'sphere' => '', 'cylindre' => '', 'axe' => '', 'addition' => '',
        'pio' => '', 'segment_anterieur' => '', 'fond_oeil' => '',
    ];
}

function api_consultation_has_column(PDO $pdo, string $column): bool
{
    return api_column_exists($pdo, 't_consultations', $column);
}

function api_consultation_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    api_app_schema_ensure($pdo);

    if (!api_consultation_has_column($pdo, 'uid')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN uid VARCHAR(64) NULL');
    }
    if (!api_consultation_has_column($pdo, 'nom_prenoms_pat')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN nom_prenoms_pat VARCHAR(255) NOT NULL DEFAULT ""');
    }
    if (!api_consultation_has_column($pdo, 'datecons')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN datecons DATETIME NULL');
    }
    if (!api_consultation_has_column($pdo, 'ordonnance')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN ordonnance TEXT NULL');
    }
    if (!api_consultation_has_column($pdo, 'prescription')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN prescription TEXT NULL');
    }
    if (!api_consultation_has_column($pdo, 'details_json')) {
        $pdo->exec('ALTER TABLE t_consultations ADD COLUMN details_json LONGTEXT NULL');
    }

    try {
        $pdo->exec(
            'ALTER TABLE t_consultations
                MODIFY idpatients VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY vl_Sans_corr VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY vl_avec_corr VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY vp_Sans_corr VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY vp_avec_corr VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY sphere VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY cylindre VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY axe0 VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY pio_mmhg VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY addition VARCHAR(255) NOT NULL DEFAULT "",
                MODIFY segment_anterieur TEXT NULL,
                MODIFY fond_oeil TEXT NULL,
                MODIFY diagnostic TEXT NULL,
                MODIFY prochain_rdv DATE NULL,
                MODIFY cat TEXT NULL'
        );
    } catch (Throwable $e) {
        // schéma déjà compatible
    }

    try {
        $pdo->exec('CREATE UNIQUE INDEX t_consultations_uid_unique ON t_consultations (uid)');
    } catch (Throwable $e) {
        // already exists
    }

    api_consultation_migrate_legacy($pdo);
    api_tenant_column_ensure($pdo, 't_consultations');
    api_tenant_backfill($pdo);
}

function api_consultation_migrate_legacy(PDO $pdo): void
{
    $legacyExists = (bool) $pdo->query("SHOW TABLES LIKE 'consultation'")->fetch();
    if (!$legacyExists) {
        return;
    }
    $already = (int) $pdo->query("SELECT COUNT(*) FROM t_consultations WHERE uid IS NOT NULL AND uid <> ''")->fetchColumn();
    if ($already > 0) {
        return;
    }
    $legacyCount = (int) $pdo->query('SELECT COUNT(*) FROM consultation')->fetchColumn();
    if ($legacyCount === 0) {
        return;
    }

    $rows = $pdo->query('SELECT * FROM consultation')->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare(
        'INSERT INTO t_consultations
            (uid, idpatients, nom_prenoms_pat, datecons, diagnostic, cat, ordonnance, prescription, details_json,
             vl_Sans_corr, vl_avec_corr, vp_Sans_corr, vp_avec_corr, sphere, cylindre, axe0, pio_mmhg, addition,
             segment_anterieur, fond_oeil, prochain_rdv, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $now = date('Y-m-d H:i:s');
    foreach ($rows as $row) {
        $details = [];
        if (!empty($row['details_json'])) {
            $decoded = json_decode((string) $row['details_json'], true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        }
        $od = is_array($details['examen_od'] ?? null) ? $details['examen_od'] : [];
        $rdvDate = substr((string) ($details['prochain_rdv_date'] ?? ''), 0, 10);
        $stmt->execute([
            (string) $row['id'],
            (string) ($row['id_patient'] ?? ''),
            (string) ($row['nom_prenoms_pat'] ?? ''),
            $row['datecons'] ?? $now,
            (string) ($row['diagnostic'] ?? ''),
            (string) ($row['examen'] ?? ''),
            (string) ($row['ordonnance'] ?? ''),
            (string) ($row['prescription'] ?? ''),
            $row['details_json'] ?? null,
            (string) ($od['vl_sans'] ?? ''),
            (string) ($od['vl_avec'] ?? ''),
            (string) ($od['vp_sans'] ?? ''),
            (string) ($od['vp_avec'] ?? ''),
            (string) ($od['sphere'] ?? ''),
            (string) ($od['cylindre'] ?? ''),
            (string) ($od['axe'] ?? ''),
            (string) ($od['pio'] ?? ''),
            (string) ($od['addition'] ?? ''),
            (string) ($od['segment_anterieur'] ?? ''),
            (string) ($od['fond_oeil'] ?? ''),
            $rdvDate !== '' ? $rdvDate : null,
            $now,
            $now,
        ]);
    }
}

function api_consultation_details_json(array $body): string
{
    $statut = (string) ($body['statut'] ?? 'terminee');
    if (!in_array($statut, ['brouillon', 'terminee'], true)) {
        $statut = 'terminee';
    }
    $od = is_array($body['examen_od'] ?? null) ? $body['examen_od'] : [];
    $og = is_array($body['examen_og'] ?? null) ? $body['examen_og'] : [];

    return json_encode([
        'examen_od' => array_merge(api_empty_oeil(), $od),
        'examen_og' => array_merge(api_empty_oeil(), $og),
        'prochain_rdv_date' => substr((string) ($body['prochain_rdv_date'] ?? ''), 0, 10),
        'prochain_rdv_delai' => (string) ($body['prochain_rdv_delai'] ?? ''),
        'statut' => $statut,
    ], JSON_UNESCAPED_UNICODE);
}

function api_patient_label(PDO $pdo, string $id): string
{
    $stmt = $pdo->prepare('SELECT nom, prenoms FROM t_patients WHERE id = ? AND id_societe = ? LIMIT 1');
    $stmt->execute([$id, api_tenant()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return '';
    }

    return trim(((string) ($row['nom'] ?? '')) . ' ' . ((string) ($row['prenoms'] ?? $row['prenom'] ?? '')));
}

function api_user_label(PDO $pdo, string $id): string
{
    $stmt = $pdo->prepare('SELECT nom, prenoms, fonction, login_user FROM users WHERE id = ? AND id_societe = ? LIMIT 1');
    $stmt->execute([$id, api_tenant()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return '';
    }
    $name = trim(((string) ($row['nom'] ?? '')) . ' ' . ((string) ($row['prenoms'] ?? '')));

    return $name !== '' ? $name : (string) ($row['fonction'] ?: $row['login_user']);
}

function api_map_patient(array $row): array
{
    $sexe = strtoupper(substr((string) ($row['sexe'] ?? 'M'), 0, 1));
    if ($sexe !== 'F') {
        $sexe = 'M';
    }

    return [
        'id' => (string) $row['id'],
        'nom' => (string) ($row['nom'] ?? ''),
        'prenom' => (string) ($row['prenoms'] ?? $row['prenom'] ?? ''),
        'sexe' => $sexe,
        'date_nais' => (string) ($row['datenaissance'] ?? $row['date_nais'] ?? ''),
        'profession' => (string) ($row['profession'] ?? ''),
        'contact' => (string) ($row['contact'] ?? ''),
        'assurance' => (string) ($row['assurance'] ?? ''),
        'antecedents' => (string) ($row['antecedents'] ?? ''),
        'derniere_visite' => $row['derniere_visite'] ?? null,
    ];
}

function api_map_consultation(array $row): array
{
    $details = [];
    if (!empty($row['details_json'])) {
        $decoded = json_decode((string) $row['details_json'], true);
        if (is_array($decoded)) {
            $details = $decoded;
        }
    }
    $statut = (string) ($details['statut'] ?? 'terminee');
    if (!in_array($statut, ['brouillon', 'terminee'], true)) {
        $statut = 'terminee';
    }
    $od = is_array($details['examen_od'] ?? null) ? $details['examen_od'] : [];
    $og = is_array($details['examen_og'] ?? null) ? $details['examen_og'] : [];

    // Colonnes plates OD (table t_consultations) si JSON absent
    if ($od === [] && (isset($row['vl_Sans_corr']) || isset($row['sphere']))) {
        $od = [
            'vl_sans' => (string) ($row['vl_Sans_corr'] ?? ''),
            'vl_avec' => (string) ($row['vl_avec_corr'] ?? ''),
            'vp_sans' => (string) ($row['vp_Sans_corr'] ?? ''),
            'vp_avec' => (string) ($row['vp_avec_corr'] ?? ''),
            'sphere' => (string) ($row['sphere'] ?? ''),
            'cylindre' => (string) ($row['cylindre'] ?? ''),
            'axe' => (string) ($row['axe0'] ?? ''),
            'addition' => (string) ($row['addition'] ?? ''),
            'pio' => (string) ($row['pio_mmhg'] ?? ''),
            'segment_anterieur' => (string) ($row['segment_anterieur'] ?? ''),
            'fond_oeil' => (string) ($row['fond_oeil'] ?? ''),
        ];
    }

    $id = (string) ($row['uid'] ?? $row['id'] ?? '');
    $patientId = (string) ($row['idpatients'] ?? $row['id_patient'] ?? '');
    $cat = (string) ($row['cat'] ?? $row['examen'] ?? '');
    $rdvDate = substr((string) ($details['prochain_rdv_date'] ?? $row['prochain_rdv'] ?? ''), 0, 10);

    return [
        'id' => $id,
        'id_patient' => $patientId,
        'patient_name' => (string) ($row['nom_prenoms_pat'] ?? ''),
        'dossier_numero' => $patientId !== '' ? 'D-' . substr($patientId, 0, 8) : '',
        'datecons' => (string) ($row['datecons'] ?? ''),
        'diagnostic' => (string) ($row['diagnostic'] ?? ''),
        'examen_od' => array_merge(api_empty_oeil(), $od),
        'examen_og' => array_merge(api_empty_oeil(), $og),
        'ordonnance' => (string) ($row['ordonnance'] ?? ''),
        'prescription' => (string) ($row['prescription'] ?? ''),
        'conduite_a_tenir' => $cat,
        'prochain_rdv_date' => $rdvDate,
        'prochain_rdv_delai' => (string) ($details['prochain_rdv_delai'] ?? ''),
        'statut' => $statut,
    ];
}

function api_consultation_eye_columns(array $body): array
{
    $od = is_array($body['examen_od'] ?? null) ? $body['examen_od'] : [];

    return [
        (string) ($od['vl_sans'] ?? ''),
        (string) ($od['vl_avec'] ?? ''),
        (string) ($od['vp_sans'] ?? ''),
        (string) ($od['vp_avec'] ?? ''),
        (string) ($od['sphere'] ?? ''),
        (string) ($od['cylindre'] ?? ''),
        (string) ($od['axe'] ?? ''),
        (string) ($od['pio'] ?? ''),
        (string) ($od['addition'] ?? ''),
        (string) ($od['segment_anterieur'] ?? ''),
        (string) ($od['fond_oeil'] ?? ''),
    ];
}

function api_new_id(): string
{
    return bin2hex(random_bytes(20));
}

/**
 * 5 diagnostics les plus fréquents du cabinet (optionnellement depuis une date).
 */
function api_top_diagnostics(PDO $pdo, string $societeId, ?string $since = null): array
{
    $sql = "SELECT LEFT(diagnostic, 40) AS label, COUNT(*) AS total
            FROM t_consultations
            WHERE id_societe = ? AND diagnostic IS NOT NULL AND diagnostic != '' AND uid IS NOT NULL AND uid <> ''";
    $params = [$societeId];
    if ($since !== null) {
        $sql .= ' AND DATE(datecons) >= ?';
        $params[] = $since;
    }
    $sql .= ' GROUP BY LEFT(diagnostic, 40) ORDER BY total DESC LIMIT 5';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
