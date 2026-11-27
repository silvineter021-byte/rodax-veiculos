USE rodax;

ALTER TABLE vehicles
  ADD COLUMN fipe_reference_month VARCHAR(80) NULL AFTER fipe_price,
  ADD COLUMN cep CHAR(8) NULL AFTER state_code,
  ADD COLUMN license_plate CHAR(7) NULL AFTER cep;

UPDATE vehicles
SET color=CASE
  WHEN color IS NULL OR TRIM(color)='' THEN 'Outra'
  WHEN LOWER(TRIM(color)) IN ('amarelo','amarela') THEN 'Amarela'
  WHEN LOWER(TRIM(color)) LIKE 'azul%' THEN 'Azul'
  WHEN LOWER(TRIM(color)) LIKE 'bege%' THEN 'Bege'
  WHEN LOWER(TRIM(color)) IN ('branco','branca') THEN 'Branca'
  WHEN LOWER(TRIM(color)) LIKE 'cinza%' OR LOWER(TRIM(color))='grafite' THEN 'Cinza'
  WHEN LOWER(TRIM(color)) IN ('dourado','dourada','ouro') THEN 'Dourada'
  WHEN LOWER(TRIM(color)) LIKE 'grená%' OR LOWER(TRIM(color)) LIKE 'grena%' OR LOWER(TRIM(color))='vinho' THEN 'Grená'
  WHEN LOWER(TRIM(color)) LIKE 'laranja%' THEN 'Laranja'
  WHEN LOWER(TRIM(color)) LIKE 'marrom%' THEN 'Marrom'
  WHEN LOWER(TRIM(color)) LIKE 'prata%' OR LOWER(TRIM(color))='silver' THEN 'Prata'
  WHEN LOWER(TRIM(color)) IN ('preto','preta') THEN 'Preta'
  WHEN LOWER(TRIM(color)) LIKE 'rosa%' THEN 'Rosa'
  WHEN LOWER(TRIM(color)) IN ('roxo','roxa','violeta') THEN 'Roxa'
  WHEN LOWER(TRIM(color)) LIKE 'verde%' THEN 'Verde'
  WHEN LOWER(TRIM(color)) IN ('vermelho','vermelha') THEN 'Vermelha'
  WHEN LOWER(TRIM(color)) IN ('fantasia','customizada','personalizada') THEN 'Fantasia'
  WHEN LOWER(TRIM(color)) IN ('outra','outro') THEN 'Outra'
  ELSE 'Outra'
END;

ALTER TABLE vehicles MODIFY color VARCHAR(50) NOT NULL;
