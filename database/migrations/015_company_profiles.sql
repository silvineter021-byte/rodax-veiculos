CREATE TABLE IF NOT EXISTS company_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  display_name VARCHAR(180) NOT NULL,
  description VARCHAR(600) NULL,
  logo_path VARCHAR(500) NULL,
  cover_path VARCHAR(500) NULL,
  phone VARCHAR(11) NULL,
  whatsapp VARCHAR(11) NULL,
  website VARCHAR(500) NULL,
  instagram VARCHAR(120) NULL,
  state_code CHAR(2) NOT NULL,
  city VARCHAR(100) NOT NULL,
  neighborhood VARCHAR(100) NULL,
  street VARCHAR(180) NULL,
  street_number VARCHAR(20) NULL,
  show_address BOOLEAN NOT NULL DEFAULT FALSE,
  opening_hours_json JSON NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_company_profile_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_company_profile_location(state_code,city)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS company_profile_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  path VARCHAR(500) NOT NULL,
  thumbnail_path VARCHAR(500) NULL,
  large_path VARCHAR(500) NULL,
  alt_text VARCHAR(180) NOT NULL,
  caption VARCHAR(240) NULL,
  position TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_company_profile_image_position(user_id,position),
  INDEX idx_company_profile_image_user_position(user_id,position),
  CONSTRAINT fk_company_profile_image_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
