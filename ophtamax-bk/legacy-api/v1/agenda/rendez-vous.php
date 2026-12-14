<?php
require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../_docs.php';
$user = api_require_cabinet($pdo, ['ADMIN', 'SEC', 'OPHT', 'ASS']);
api_docs_handle($pdo, 'rdv', [
    'user' => $user,
    'mode' => 'range',
    'defaults' => [
        'patient_id' => '',
        'patient_name' => '',
        'date_heure' => '',
        'duree_min' => 30,
        'medecin_id' => '',
        'medecin' => '',
        'motif' => '',
        'notes' => '',
        'statut' => 'planifie',
    ],
]);
