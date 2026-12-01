<?php
require_once __DIR__ . '/../_bootstrap.php';
api_require_super_admin($pdo);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    api_json(api_platform_settings_all($pdo));
}

if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
    $body = api_body();
    $allowed = [
        'platform_name',
        'support_email',
        'inscription_ouverte',
        'session_timeout_min',
        'devise_defaut',
        'message_maintenance',
    ];
    $now = date('Y-m-d H:i:s');
    $upsert = $pdo->prepare(
        'INSERT INTO platform_settings (cle, valeur, updated_at) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), updated_at = VALUES(updated_at)'
    );
    foreach ($allowed as $cle) {
        if (!array_key_exists($cle, $body)) {
            continue;
        }
        $valeur = $body[$cle];
        if (is_bool($valeur)) {
            $valeur = $valeur ? '1' : '0';
        }
        $upsert->execute([$cle, (string) $valeur, $now]);
    }
    api_json(api_platform_settings_all($pdo), 200, 'Paramètres enregistrés');
}

api_error('Méthode non autorisée', 405);
