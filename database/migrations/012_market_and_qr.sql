USE rodax;

ALTER TABLE vehicles
  ADD INDEX idx_market_fipe (status, fipe_code, year_model, seller_id),
  ADD INDEX idx_market_name (status, make, model, year_model, seller_id);

ALTER TABLE vehicle_views
  ADD COLUMN origin VARCHAR(20) NULL DEFAULT NULL AFTER viewed_at,
  ADD COLUMN qr_hit_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER hit_count;
