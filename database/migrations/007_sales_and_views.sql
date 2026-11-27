USE rodax;

ALTER TABLE vehicles
  ADD COLUMN data_venda DATE NULL AFTER status,
  ADD COLUMN valor_venda DECIMAL(12,2) NULL AFTER data_venda;

CREATE TABLE IF NOT EXISTS vehicle_views (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  viewer_key CHAR(64) NOT NULL,
  viewed_at DATETIME NOT NULL,
  hit_count INT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_vehicle_viewer (vehicle_id, viewer_key),
  INDEX idx_vehicle_viewed (vehicle_id, viewed_at),
  CONSTRAINT fk_view_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
