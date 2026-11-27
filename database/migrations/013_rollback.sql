USE rodax;

DROP TABLE IF EXISTS equipment_vehicle_types;
DROP TABLE IF EXISTS body_styles;
DROP TABLE IF EXISTS transmission_options;
ALTER TABLE equipment DROP COLUMN display_group;
ALTER TABLE vehicles
  DROP INDEX idx_vehicle_type_body_status,
  DROP INDEX idx_vehicle_type_traction_status,
  DROP COLUMN traction_axles,
  MODIFY category ENUM('carros','motos','caminhoes') NOT NULL DEFAULT 'carros';
DROP INDEX idx_vehicle_equipment_equipment_vehicle ON vehicle_equipments;
