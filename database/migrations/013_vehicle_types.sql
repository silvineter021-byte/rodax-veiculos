USE rodax;

ALTER TABLE vehicles
  MODIFY category ENUM('carros','motos','caminhoes','onibus') NOT NULL DEFAULT 'carros',
  ADD COLUMN traction_axles VARCHAR(30) NULL AFTER transmission,
  ADD INDEX idx_vehicle_type_body_status(category,body_type,status),
  ADD INDEX idx_vehicle_type_traction_status(category,traction_axles,status);

CREATE TABLE IF NOT EXISTS body_styles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_type ENUM('carros','motos','caminhoes','onibus') NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_body_style_type_slug(vehicle_type,slug),
  INDEX idx_body_style_type_order(vehicle_type,sort_order)
) ENGINE=InnoDB;

ALTER TABLE equipment ADD COLUMN display_group VARCHAR(100) NULL AFTER category;
CREATE TABLE IF NOT EXISTS equipment_vehicle_types (
  equipment_id BIGINT UNSIGNED NOT NULL,
  vehicle_type ENUM('motos','caminhoes','onibus') NOT NULL,
  PRIMARY KEY(equipment_id,vehicle_type),
  INDEX idx_equipment_type(equipment_id,vehicle_type),
  CONSTRAINT fk_equipment_type_item FOREIGN KEY(equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transmission_options (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL UNIQUE,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
INSERT IGNORE INTO transmission_options(name,sort_order) VALUES('Automatizado',3);
CREATE INDEX idx_vehicle_equipment_equipment_vehicle ON vehicle_equipments(equipment_id,vehicle_id);
