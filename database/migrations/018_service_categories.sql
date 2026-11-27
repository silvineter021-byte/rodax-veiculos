CREATE TABLE IF NOT EXISTS service_categories (
  slug VARCHAR(80) PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_service_category_name(name),
  INDEX idx_service_category_active(is_active,sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS company_service_categories (
  company_id BIGINT UNSIGNED NOT NULL,
  category_slug VARCHAR(80) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(company_id,category_slug),
  INDEX idx_company_service_category(category_slug,company_id),
  CONSTRAINT fk_company_service_category_company FOREIGN KEY(company_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_company_service_category_category FOREIGN KEY(category_slug) REFERENCES service_categories(slug) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO service_categories(slug,name,description,sort_order) VALUES
('lavagem-higienizacao','Lavagem e Higienização','Lavagem completa, lavagem a seco e higienização veicular para deixar seu carro sempre impecável.',1),
('estetica-automotiva','Estética Automotiva','Mais brilho, proteção e cuidado para o seu veículo com serviços especializados de estética automotiva.',2),
('mecanica-automotiva','Mecânica Automotiva','Revisão, freios, suspensão e tudo o que seu carro precisa para rodar com segurança.',3),
('funilaria-reparos','Funilaria e Reparos','Reparo de lataria, pintura, arranhões e amassados para deixar seu carro como novo.',4),
('acessorios-automotivos','Acessórios Automotivos','Personalize seu veículo com a instalação de acessórios que combinam com o seu estilo.',5)
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),sort_order=VALUES(sort_order),is_active=TRUE;
