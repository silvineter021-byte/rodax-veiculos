USE rodax;

ALTER TABLE vehicles
  ADD COLUMN plate_final_digit TINYINT UNSIGNED NULL AFTER license_plate,
  ADD COLUMN single_owner BOOLEAN NOT NULL DEFAULT FALSE AFTER plate_final_digit,
  ADD COLUMN ipva_paid BOOLEAN NOT NULL DEFAULT FALSE AFTER single_owner,
  ADD COLUMN licensed BOOLEAN NOT NULL DEFAULT FALSE AFTER ipva_paid,
  ADD COLUMN revisions_current BOOLEAN NOT NULL DEFAULT FALSE AFTER licensed,
  ADD COLUMN owner_manual BOOLEAN NOT NULL DEFAULT FALSE AFTER revisions_current,
  ADD COLUMN spare_key BOOLEAN NOT NULL DEFAULT FALSE AFTER owner_manual,
  ADD COLUMN accepts_trade BOOLEAN NOT NULL DEFAULT FALSE AFTER spare_key,
  ADD COLUMN accepts_financing BOOLEAN NOT NULL DEFAULT FALSE AFTER accepts_trade;

UPDATE vehicles
SET body_type=CASE
  WHEN body_type IS NULL OR TRIM(body_type)='' THEN NULL
  WHEN LOWER(TRIM(body_type)) LIKE 'hatch%' THEN 'Hatch'
  WHEN LOWER(TRIM(body_type)) LIKE 'sed%' THEN 'Sedã'
  WHEN LOWER(TRIM(body_type)) LIKE 'suv%' OR LOWER(TRIM(body_type)) LIKE 'crossover%' THEN 'SUV'
  WHEN LOWER(TRIM(body_type)) LIKE 'picape%' OR LOWER(TRIM(body_type)) LIKE 'pickup%' THEN 'Picape'
  WHEN LOWER(TRIM(body_type)) LIKE 'utilit%' OR LOWER(TRIM(body_type)) LIKE 'van%' THEN 'Utilitário'
  WHEN LOWER(TRIM(body_type)) LIKE 'minivan%' OR LOWER(TRIM(body_type)) LIKE 'monovolume%' THEN 'Minivan'
  WHEN LOWER(TRIM(body_type)) LIKE 'esport%' OR LOWER(TRIM(body_type)) LIKE 'cup%' THEN 'Esportivo'
  ELSE 'Outro'
END;

UPDATE vehicles
SET plate_final_digit=CAST(RIGHT(license_plate,1) AS UNSIGNED)
WHERE license_plate IS NOT NULL AND RIGHT(license_plate,1) REGEXP '^[0-9]$';

ALTER TABLE vehicle_photos
  ADD COLUMN thumbnail_path VARCHAR(500) NULL AFTER path,
  ADD COLUMN large_path VARCHAR(500) NULL AFTER thumbnail_path,
  ADD COLUMN width SMALLINT UNSIGNED NULL AFTER large_path,
  ADD COLUMN height SMALLINT UNSIGNED NULL AFTER width,
  ADD COLUMN large_width SMALLINT UNSIGNED NULL AFTER height,
  ADD COLUMN large_height SMALLINT UNSIGNED NULL AFTER large_width;

ALTER TABLE users
  ADD COLUMN terms_accepted_version VARCHAR(30) NULL,
  ADD COLUMN terms_accepted_at DATETIME NULL;
