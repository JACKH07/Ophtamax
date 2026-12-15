#!/usr/bin/env bash
# Transfère patient -> t_patients et consultation -> t_consultations
# depuis optimaxdb-bkp.sql. Ajoute seulement les lignes absentes (relançable).
# Même correspondance de colonnes que api_legacy_dump_sync() dans _schema.php.
#
# Usage : ./transfert-patients-consultations.sh NOM_DE_LA_BASE [options mysql, ex. -h 127.0.0.1 -u root -p]
set -euo pipefail
export LC_ALL=C
DUMP="$(cd "$(dirname "$0")/.." && pwd)/optimaxdb-bkp.sql"
[[ $# -ge 1 ]] || { echo "Usage : $0 NOM_DE_LA_BASE [options mysql]" >&2; exit 1; }
[[ -f "$DUMP" ]] || { echo "Dump introuvable : $DUMP" >&2; exit 1; }
DB="$1"; shift

# Extrait une table du dump et la charge sous le nom import_<table>,
# pour ne jamais toucher à une table patient/consultation existante.
extract() {
  sed -n "/^DROP TABLE IF EXISTS \`$1\`;/,/^UNLOCK TABLES;/p" "$DUMP" | sed -E \
    -e "s/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO|LOCK TABLES) \`$1\`/\1 \`import_$1\`/" \
    -e "s/^(\/\*![0-9]+ ALTER TABLE) \`$1\`/\1 \`import_$1\`/" \
    -e '/^INSERT INTO/!s/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g'
}

{
  echo "SET NAMES utf8mb4; SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO';"
  extract patient
  extract consultation
  cat <<'SQL'
SET SESSION sql_mode='STRICT_ALL_TABLES';
START TRANSACTION;

INSERT INTO t_patients
  (id, nom, prenoms, sexe, datenaissance, profession, contact, assurance, antecedents, created_at, updated_at)
SELECT p.id, p.nom, p.prenom, p.sexe,
       CASE WHEN CAST(p.date_nais AS CHAR) LIKE '0000%' THEN NULL ELSE p.date_nais END,
       p.profession, p.contact, p.assurance, p.antecedents, NOW(), NOW()
FROM import_patient p
LEFT JOIN t_patients t ON t.id = p.id
WHERE t.id IS NULL;
SELECT ROW_COUNT() AS patients_ajoutes;

INSERT INTO t_consultations
  (uid, idpatients, nom_prenoms_pat, datecons, diagnostic, cat, ordonnance, prescription, created_at, updated_at)
SELECT c.id, c.id_patient, c.nom_prenoms_pat,
       CASE WHEN CAST(c.datecons AS CHAR) LIKE '0000%' THEN NULL ELSE c.datecons END,
       c.diagnostic, c.examen, c.ordonnance, c.prescription, NOW(), NOW()
FROM import_consultation c
LEFT JOIN t_consultations t ON t.uid = c.id
WHERE t.uid IS NULL;
SELECT ROW_COUNT() AS consultations_ajoutees;

COMMIT;
DROP TABLE import_patient, import_consultation;
SELECT (SELECT COUNT(*) FROM t_patients) AS total_t_patients,
       (SELECT COUNT(*) FROM t_consultations) AS total_t_consultations;
SQL
} | mysql "$@" --default-character-set=utf8mb4 "$DB"
