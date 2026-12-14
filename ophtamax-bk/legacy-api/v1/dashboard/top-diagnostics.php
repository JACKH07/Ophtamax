<?php
require_once __DIR__ . '/../_bootstrap.php';
api_require_cabinet($pdo);
api_consultation_ensure($pdo);

$rows = api_top_diagnostics($pdo, api_tenant());

$sum = max(1, array_sum(array_column($rows, 'total')));
api_json(array_map(static function ($row) use ($sum) {
    return [
        'label' => (string) $row['label'],
        'percent' => (int) round(((int) $row['total'] / $sum) * 100),
    ];
}, $rows));
