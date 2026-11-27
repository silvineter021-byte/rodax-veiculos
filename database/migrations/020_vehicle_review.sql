ALTER TABLE vehicles
  ADD COLUMN moderation_pending BOOLEAN NOT NULL DEFAULT FALSE AFTER status,
  ADD INDEX idx_vehicle_moderation_pending(moderation_pending,status,created_at);
