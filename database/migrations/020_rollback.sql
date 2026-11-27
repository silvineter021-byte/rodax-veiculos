ALTER TABLE vehicles
  DROP INDEX idx_vehicle_moderation_pending,
  DROP COLUMN moderation_pending;
