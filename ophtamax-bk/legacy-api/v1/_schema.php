<?php
/**
 * Schéma applicatif + synchro depuis le dump OpticMax
 * (tables patient, consultation, user, societe, examen, profession, genre).
 */

function api_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
    return (bool) $stmt->fetch();
}

function api_app_schema_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id VARCHAR(64) NOT NULL PRIMARY KEY,
            name VARCHAR(255) NULL,
            email VARCHAR(255) NULL,
            login_user VARCHAR(255) NULL,
            pswrd VARCHAR(255) NULL,
            password VARCHAR(255) NULL,
            nom VARCHAR(255) NULL,
            prenoms VARCHAR(255) NULL,
            id_role VARCHAR(255) NULL,
            fonction VARCHAR(255) NULL,
            id_societe VARCHAR(255) NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS societes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(32) NULL,
            raison_sociale VARCHAR(255) NULL,
            nom VARCHAR(255) NULL,
            slogan VARCHAR(255) NULL,
            sigle VARCHAR(64) NULL,
            adresse VARCHAR(255) NULL,
            ville VARCHAR(100) NULL,
            pays VARCHAR(100) NULL,
            telephone VARCHAR(64) NULL,
            contact VARCHAR(255) NULL,
            email VARCHAR(150) NULL,
            site_web VARCHAR(150) NULL,
            nom_dirigeant VARCHAR(150) NULL,
            logo VARCHAR(255) NULL,
            devise VARCHAR(10) NOT NULL DEFAULT "XOF",
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_patients (
            id VARCHAR(64) NOT NULL PRIMARY KEY,
            nom VARCHAR(255) NOT NULL DEFAULT "",
            prenoms VARCHAR(255) NOT NULL DEFAULT "",
            sexe VARCHAR(32) NOT NULL DEFAULT "",
            datenaissance DATE NULL,
            profession VARCHAR(255) NOT NULL DEFAULT "",
            contact VARCHAR(255) NOT NULL DEFAULT "",
            assurance VARCHAR(255) NOT NULL DEFAULT "",
            antecedents TEXT NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_consultations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            uid VARCHAR(64) NULL,
            idpatients VARCHAR(255) NOT NULL DEFAULT "",
            nom_prenoms_pat VARCHAR(255) NOT NULL DEFAULT "",
            datecons DATETIME NULL,
            diagnostic TEXT NULL,
            cat TEXT NULL,
            ordonnance TEXT NULL,
            prescription TEXT NULL,
            details_json LONGTEXT NULL,
            vl_Sans_corr VARCHAR(255) NOT NULL DEFAULT "",
            vl_avec_corr VARCHAR(255) NOT NULL DEFAULT "",
            vp_Sans_corr VARCHAR(255) NOT NULL DEFAULT "",
            vp_avec_corr VARCHAR(255) NOT NULL DEFAULT "",
            sphere VARCHAR(255) NOT NULL DEFAULT "",
            cylindre VARCHAR(255) NOT NULL DEFAULT "",
            axe0 VARCHAR(255) NOT NULL DEFAULT "",
            pio_mmhg VARCHAR(255) NOT NULL DEFAULT "",
            addition VARCHAR(255) NOT NULL DEFAULT "",
            segment_anterieur TEXT NULL,
            fond_oeil TEXT NULL,
            prochain_rdv DATE NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_ordonnances (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            uid VARCHAR(64) NULL,
            event_at DATETIME NULL,
            payload LONGTEXT NULL,
            patient_name VARCHAR(255) NOT NULL DEFAULT "",
            idpatients VARCHAR(255) NOT NULL DEFAULT "",
            medecin VARCHAR(255) NOT NULL DEFAULT "",
            medicaments TEXT NULL,
            indications TEXT NULL,
            diagnostic TEXT NULL,
            notes TEXT NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_pr_examens (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            uid VARCHAR(64) NULL,
            event_at DATETIME NULL,
            payload LONGTEXT NULL,
            patient_name VARCHAR(255) NOT NULL DEFAULT "",
            idpatients VARCHAR(255) NOT NULL DEFAULT "",
            medecin VARCHAR(255) NOT NULL DEFAULT "",
            examens TEXT NULL,
            indication TEXT NULL,
            bulletin_de VARCHAR(255) NOT NULL DEFAULT "",
            service VARCHAR(255) NOT NULL DEFAULT "",
            notes TEXT NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_pr_lunettes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            uid VARCHAR(64) NULL,
            event_at DATETIME NULL,
            payload LONGTEXT NULL,
            patient_name VARCHAR(255) NOT NULL DEFAULT "",
            idpatients VARCHAR(255) NOT NULL DEFAULT "",
            medecin VARCHAR(255) NOT NULL DEFAULT "",
            type_verre VARCHAR(255) NOT NULL DEFAULT "",
            od_sphere VARCHAR(255) NOT NULL DEFAULT "",
            od_cylindre VARCHAR(255) NOT NULL DEFAULT "",
            od_axe VARCHAR(255) NOT NULL DEFAULT "",
            od_addition VARCHAR(255) NOT NULL DEFAULT "",
            og_sphere VARCHAR(255) NOT NULL DEFAULT "",
            og_cylindre VARCHAR(255) NOT NULL DEFAULT "",
            og_axe VARCHAR(255) NOT NULL DEFAULT "",
            og_addition VARCHAR(255) NOT NULL DEFAULT "",
            correction VARCHAR(255) NOT NULL DEFAULT "",
            note TEXT NULL,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS t_agendas (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            uid VARCHAR(64) NULL,
            kind VARCHAR(32) NOT NULL DEFAULT "rdv",
            event_at DATETIME NULL,
            payload LONGTEXT NULL,
            patient_name VARCHAR(255) NOT NULL DEFAULT "",
            duree_min INT NOT NULL DEFAULT 30,
            notes TEXT NULL,
            medecin_id VARCHAR(255) NOT NULL DEFAULT "",
            idpatients VARCHAR(255) NOT NULL DEFAULT "",
            medecin VARCHAR(255) NOT NULL DEFAULT "",
            date_heure DATETIME NULL,
            motif TEXT NULL,
            statut VARCHAR(64) NOT NULL DEFAULT "planifie",
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    foreach (['t_examens', 't_professions', 't_assurances', 't_sexes'] as $table) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS {$table} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(32) NOT NULL DEFAULT '',
                libelle VARCHAR(255) NOT NULL DEFAULT '',
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    api_legacy_dump_sync($pdo);
}

function api_legacy_dump_sync(PDO $pdo): void
{
    $marker = 'optimaxdb-bkp-2026-12-13';
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS platform_settings (
            cle VARCHAR(100) NOT NULL PRIMARY KEY,
            valeur TEXT NULL,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $stmt = $pdo->prepare('SELECT valeur FROM platform_settings WHERE cle = ? LIMIT 1');
    $stmt->execute(['legacy_dump_sync']);
    if ((string) $stmt->fetchColumn() === $marker) {
        return;
    }

    $now = date('Y-m-d H:i:s');

    if (api_table_exists($pdo, 'patient')) {
        $pdo->exec(
            "INSERT INTO t_patients (id, nom, prenoms, sexe, datenaissance, profession, contact, assurance, antecedents, created_at, updated_at)
             SELECT p.id, p.nom, p.prenom, p.sexe,
                    CASE WHEN CAST(p.date_nais AS CHAR) LIKE '0000%' THEN NULL ELSE p.date_nais END,
                    COALESCE(p.profession, ''), COALESCE(p.contact, ''),
                    COALESCE(p.assurance, ''), COALESCE(p.antecedents, ''),
                    '{$now}', '{$now}'
             FROM patient p
             ON DUPLICATE KEY UPDATE
                nom = VALUES(nom),
                prenoms = VALUES(prenoms),
                sexe = VALUES(sexe),
                datenaissance = VALUES(datenaissance),
                profession = VALUES(profession),
                contact = VALUES(contact),
                assurance = VALUES(assurance),
                antecedents = VALUES(antecedents),
                updated_at = VALUES(updated_at)"
        );
    }

    if (api_table_exists($pdo, 'consultation')) {
        $pdo->exec(
            "INSERT INTO t_consultations
                (uid, idpatients, nom_prenoms_pat, datecons, diagnostic, cat, ordonnance, prescription, created_at, updated_at)
             SELECT c.id, c.id_patient, c.nom_prenoms_pat,
                    CASE WHEN CAST(c.datecons AS CHAR) LIKE '0000%' THEN NULL ELSE c.datecons END,
                    c.diagnostic,
                    c.examen, c.ordonnance, c.prescription, '{$now}', '{$now}'
             FROM consultation c
             WHERE NOT EXISTS (
                SELECT 1 FROM t_consultations t WHERE t.uid = c.id
             )"
        );
    }

    if (api_table_exists($pdo, 'user')) {
        $pdo->exec(
            "INSERT INTO users (id, name, email, login_user, pswrd, password, nom, prenoms, id_role, fonction, created_at, updated_at)
             SELECT u.id,
                    TRIM(CONCAT(COALESCE(u.prenoms,''), ' ', COALESCE(u.nom,''))),
                    u.email, u.login_user, u.pswrd, u.pswrd, u.nom, u.prenoms, u.id_role, u.fonction,
                    '{$now}', '{$now}'
             FROM user u
             ON DUPLICATE KEY UPDATE
                email = VALUES(email),
                login_user = VALUES(login_user),
                pswrd = VALUES(pswrd),
                password = VALUES(password),
                nom = VALUES(nom),
                prenoms = VALUES(prenoms),
                id_role = VALUES(id_role),
                fonction = VALUES(fonction),
                updated_at = VALUES(updated_at)"
        );
    }

    if (api_table_exists($pdo, 'societe')) {
        $legacy = $pdo->query('SELECT * FROM societe')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($legacy as $row) {
            $nom = trim((string) ($row['nom'] ?? ''));
            if ($nom === '') {
                continue;
            }
            $exists = $pdo->prepare('SELECT id FROM societes WHERE nom = ? OR raison_sociale = ? LIMIT 1');
            $exists->execute([$nom, $nom]);
            if ($exists->fetch()) {
                continue;
            }
            $ins = $pdo->prepare(
                'INSERT INTO societes (code, raison_sociale, nom, slogan, adresse, contact, telephone, actif, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
            );
            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $nom) ?: 'SOC', 0, 8));
            $contact = (string) ($row['contact'] ?? '');
            $ins->execute([
                $code,
                $nom,
                $nom,
                (string) ($row['slogan'] ?? ''),
                (string) ($row['adresse'] ?? ''),
                $contact,
                $contact,
                $now,
                $now,
            ]);
        }
    }

    if (api_table_exists($pdo, 'examen')) {
        $pdo->exec(
            "INSERT INTO t_examens (code, libelle, created_at, updated_at)
             SELECT UPPER(LEFT(REPLACE(e.libelle, ' ', ''), 10)), e.libelle, '{$now}', '{$now}'
             FROM examen e
             WHERE e.libelle IS NOT NULL AND e.libelle <> ''
               AND NOT EXISTS (SELECT 1 FROM t_examens t WHERE t.libelle = e.libelle)"
        );
    }

    if (api_table_exists($pdo, 'profession')) {
        $pdo->exec(
            "INSERT INTO t_professions (code, libelle, created_at, updated_at)
             SELECT COALESCE(NULLIF(p.code, ''), UPPER(LEFT(REPLACE(p.libelle, ' ', ''), 10))), p.libelle, '{$now}', '{$now}'
             FROM profession p
             WHERE p.libelle IS NOT NULL AND p.libelle <> ''
               AND NOT EXISTS (SELECT 1 FROM t_professions t WHERE t.libelle = p.libelle)"
        );
    }

    if (api_table_exists($pdo, 'genre')) {
        $pdo->exec(
            "INSERT INTO t_sexes (code, libelle, created_at, updated_at)
             SELECT COALESCE(NULLIF(g.code, ''), UPPER(LEFT(g.libelle, 10))), g.libelle, '{$now}', '{$now}'
             FROM genre g
             WHERE g.libelle IS NOT NULL AND g.libelle <> ''
               AND NOT EXISTS (SELECT 1 FROM t_sexes t WHERE t.libelle = g.libelle)"
        );
    }

    $up = $pdo->prepare(
        'INSERT INTO platform_settings (cle, valeur, updated_at) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), updated_at = VALUES(updated_at)'
    );
    $up->execute(['legacy_dump_sync', $marker, $now]);
}
