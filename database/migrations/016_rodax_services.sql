-- RODAX Services: base sem gateway externo e sem dados sensíveis de cartão.
CREATE TABLE IF NOT EXISTS service_listings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  category VARCHAR(80) NOT NULL,
  base_price_cents INT UNSIGNED NULL,
  status ENUM('active','paused','deleted') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_service_listing_public(status,category,created_at),
  INDEX idx_service_listing_company(company_id,status),
  CONSTRAINT fk_service_listing_company FOREIGN KEY(company_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS service_proposals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  service_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  amount_cents INT UNSIGNED NOT NULL,
  deadline_days SMALLINT UNSIGNED NOT NULL,
  status ENUM('draft','sent','accepted','declined','expired','cancelled') NOT NULL DEFAULT 'draft',
  valid_until DATETIME NULL,
  accepted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_proposal_client(client_id,status,created_at),
  INDEX idx_proposal_company(company_id,status,created_at),
  CONSTRAINT fk_proposal_service FOREIGN KEY(service_id) REFERENCES service_listings(id) ON DELETE CASCADE,
  CONSTRAINT fk_proposal_client FOREIGN KEY(client_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_proposal_company FOREIGN KEY(company_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS service_orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  proposal_id BIGINT UNSIGNED NOT NULL UNIQUE,
  service_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  total_cents INT UNSIGNED NOT NULL,
  commission_rate_bps SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
  commission_cents INT UNSIGNED NOT NULL,
  company_amount_cents INT UNSIGNED NOT NULL,
  status ENUM('awaiting_payment','paid','in_progress','completed','cancelled','refunded','disputed') NOT NULL DEFAULT 'awaiting_payment',
  paid_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_order_client(client_id,status,created_at),
  INDEX idx_order_company(company_id,status,created_at),
  CONSTRAINT fk_order_proposal FOREIGN KEY(proposal_id) REFERENCES service_proposals(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_service FOREIGN KEY(service_id) REFERENCES service_listings(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_client FOREIGN KEY(client_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_company FOREIGN KEY(company_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  idempotency_key CHAR(64) NOT NULL UNIQUE,
  provider VARCHAR(40) NOT NULL DEFAULT 'simulated',
  provider_reference VARCHAR(80) NOT NULL UNIQUE,
  method ENUM('card','pix') NOT NULL,
  card_type ENUM('credit','debit') NULL,
  card_brand VARCHAR(24) NULL,
  card_last4 CHAR(4) NULL,
  installments TINYINT UNSIGNED NULL,
  status ENUM('pending','approved','declined','expired','refunded') NOT NULL DEFAULT 'pending',
  amount_cents INT UNSIGNED NOT NULL,
  commission_cents INT UNSIGNED NOT NULL,
  company_amount_cents INT UNSIGNED NOT NULL,
  pix_expires_at DATETIME NULL,
  approved_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_payment_order(order_id,created_at),
  INDEX idx_payment_status(status,created_at),
  CONSTRAINT fk_payment_order FOREIGN KEY(order_id) REFERENCES service_orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refunds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id BIGINT UNSIGNED NOT NULL,
  requested_by BIGINT UNSIGNED NOT NULL,
  amount_cents INT UNSIGNED NOT NULL,
  reason VARCHAR(600) NOT NULL,
  status ENUM('requested','approved','declined','processed') NOT NULL DEFAULT 'requested',
  provider_reference VARCHAR(80) NULL UNIQUE,
  processed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_refund_payment(payment_id,status),
  CONSTRAINT fk_refund_payment FOREIGN KEY(payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refund_user FOREIGN KEY(requested_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(32) NULL,
  new_status VARCHAR(32) NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  note VARCHAR(600) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_order_history(order_id,created_at),
  CONSTRAINT fk_order_history_order FOREIGN KEY(order_id) REFERENCES service_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_history_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
