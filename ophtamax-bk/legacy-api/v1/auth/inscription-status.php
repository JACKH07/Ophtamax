<?php
require_once __DIR__ . '/../_bootstrap.php';
api_platform_ensure($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_error('Méthode non autorisée', 405);
}

$settings = api_platform_settings_all($pdo);
api_json([
    'ouverte' => ((string) ($settings['inscription_ouverte'] ?? '0')) === '1',
    'platform_name' => (string) ($settings['platform_name'] ?? 'Ophtamax'),
]);
