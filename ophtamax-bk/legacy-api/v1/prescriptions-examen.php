<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_docs.php';
$user = api_require_cabinet($pdo, ['ADMIN', 'OPHT', 'ASS']);
api_docs_handle($pdo, 'prescription_examen', [
    'user' => $user,
    'write_permission' => 'ordonnance.print',
    'mode' => 'page',
    'defaults' => [
        'patient_id' => '',
        'patient_name' => '',
        'date' => '',
        'examens' => '',
        'indication' => '',
        'bulletin_de' => '',
        'service' => '',
        'medecin' => '',
        'notes' => '',
    ],
]);
