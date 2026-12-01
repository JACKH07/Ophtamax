<?php
require_once __DIR__ . '/../_bootstrap.php';
api_require_super_admin($pdo);
api_consultation_ensure($pdo);

$events = [];

$push = static function (array &$events, string $type, string $label, string $at, ?string $ref = null): void {
    if ($at === '') {
        return;
    }
    $events[] = [
        'type' => $type,
        'label' => $label,
        'at' => $at,
        'ref' => $ref,
    ];
};

try {
    $rows = $pdo->query(
        "SELECT uid, datecons, created_at FROM t_consultations
         WHERE uid IS NOT NULL AND uid <> ''
         ORDER BY COALESCE(created_at, datecons) DESC LIMIT 15"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $at = (string) ($row['created_at'] ?? $row['datecons'] ?? '');
        $push($events, 'consultation', 'Consultation enregistrée', $at, (string) ($row['uid'] ?? ''));
    }
} catch (Throwable $e) {
    // ignore
}

try {
    $rows = $pdo->query(
        "SELECT id, nom, prenoms, created_at FROM t_patients ORDER BY created_at DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $name = trim(($row['prenoms'] ?? '') . ' ' . ($row['nom'] ?? ''));
        $push(
            $events,
            'patient',
            'Nouveau patient' . ($name !== '' ? " : {$name}" : ''),
            (string) ($row['created_at'] ?? ''),
            (string) ($row['id'] ?? '')
        );
    }
} catch (Throwable $e) {
    // ignore
}

try {
    $rows = $pdo->query(
        "SELECT uid, kind, event_at, created_at, statut FROM t_agendas
         ORDER BY COALESCE(created_at, event_at) DESC LIMIT 15"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $kind = (string) ($row['kind'] ?? 'rdv');
        $label = $kind === 'file' ? 'File d’attente' : 'Rendez-vous';
        $statut = trim((string) ($row['statut'] ?? ''));
        if ($statut !== '') {
            $label .= " ({$statut})";
        }
        $at = (string) ($row['created_at'] ?? $row['event_at'] ?? '');
        $push($events, $kind === 'file' ? 'file' : 'rdv', $label, $at, (string) ($row['uid'] ?? ''));
    }
} catch (Throwable $e) {
    // ignore
}

try {
    $rows = $pdo->query(
        "SELECT id, montantfact, statut, date_fact, created_at FROM t_factures
         ORDER BY COALESCE(created_at, date_fact) DESC LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $montant = number_format((float) ($row['montantfact'] ?? 0), 0, ',', ' ');
        $statut = (string) ($row['statut'] ?? '');
        $push(
            $events,
            'facture',
            "Facture {$montant} XOF" . ($statut !== '' ? " — {$statut}" : ''),
            (string) ($row['created_at'] ?? $row['date_fact'] ?? ''),
            (string) ($row['id'] ?? '')
        );
    }
} catch (Throwable $e) {
    // ignore
}

try {
    $rows = $pdo->query(
        'SELECT id, code, raison_sociale, nom, created_at FROM societes ORDER BY created_at DESC LIMIT 8'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $name = (string) ($row['raison_sociale'] ?? $row['nom'] ?? $row['code'] ?? '');
        $push(
            $events,
            'societe',
            'Société' . ($name !== '' ? " : {$name}" : ''),
            (string) ($row['created_at'] ?? ''),
            (string) ($row['id'] ?? '')
        );
    }
} catch (Throwable $e) {
    // ignore
}

usort($events, static function (array $a, array $b): int {
    return strcmp($b['at'], $a['at']);
});

api_json(array_slice($events, 0, 40));
