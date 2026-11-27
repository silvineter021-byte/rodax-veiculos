USE rodax;

ALTER TABLE users
  ADD COLUMN is_admin BOOLEAN NOT NULL DEFAULT FALSE AFTER is_active;

CREATE TABLE moderation_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id BIGINT UNSIGNED NULL,
  reporter_id BIGINT UNSIGNED NULL,
  reason VARCHAR(40) NOT NULL,
  details TEXT NOT NULL,
  status ENUM('pending','reviewing','resolved','dismissed') NOT NULL DEFAULT 'pending',
  resolution_note TEXT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_report_status_created(status,created_at),
  INDEX idx_report_vehicle_status(vehicle_id,status),
  INDEX idx_reporter_created(reporter_id,created_at),
  CONSTRAINT fk_report_vehicle FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  CONSTRAINT fk_report_reporter FOREIGN KEY(reporter_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_report_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE moderation_actions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id BIGINT UNSIGNED NULL,
  target_user_id BIGINT UNSIGNED NULL,
  vehicle_id BIGINT UNSIGNED NULL,
  report_id BIGINT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_moderation_actor(actor_id,created_at),
  INDEX idx_moderation_target(target_user_id,created_at),
  INDEX idx_moderation_vehicle(vehicle_id,created_at),
  CONSTRAINT fk_moderation_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_moderation_target FOREIGN KEY(target_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_moderation_vehicle FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  CONSTRAINT fk_moderation_report FOREIGN KEY(report_id) REFERENCES moderation_reports(id) ON DELETE SET NULL
) ENGINE=InnoDB;
