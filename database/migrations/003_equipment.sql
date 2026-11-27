USE rodax;

CREATE TABLE IF NOT EXISTS equipment (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_equipment_category(category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicle_equipments (
  vehicle_id BIGINT UNSIGNED NOT NULL,
  equipment_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(vehicle_id, equipment_id),
  CONSTRAINT fk_vehicle_equipment_vehicle FOREIGN KEY(vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  CONSTRAINT fk_vehicle_equipment_equipment FOREIGN KEY(equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO equipment (category,name,slug) VALUES
('Segurança','Airbag','airbag'),('Segurança','Alarme','alarme'),('Segurança','Controle de tração','controle-tracao'),('Segurança','Freio ABS','freio-abs'),('Segurança','Controle de estabilidade','controle-estabilidade'),('Segurança','Sensor de pressão dos pneus','sensor-pressao-pneus'),
('Conforto e interior','Ar quente','ar-quente'),('Conforto e interior','Ar-condicionado','ar-condicionado'),('Conforto e interior','Bancos dianteiros com aquecimento','bancos-aquecidos'),('Conforto e interior','Bancos em couro','bancos-couro'),('Conforto e interior','Banco com regulagem de altura','banco-regulagem-altura'),('Conforto e interior','Computador de bordo','computador-bordo'),('Conforto e interior','Volante com regulagem de altura','volante-regulagem-altura'),
('Tecnologia','GPS','gps'),('Tecnologia','Bluetooth','bluetooth'),('Tecnologia','USB','usb'),('Tecnologia','Espelhamento com smartphone','espelhamento-smartphone'),('Tecnologia','Chave inteligente','chave-inteligente'),('Tecnologia','Botão Start','botao-start'),
('Estacionamento','Controle automático de velocidade','piloto-automatico'),('Estacionamento','Sensor de estacionamento','sensor-estacionamento'),('Estacionamento','Sensor de chuva','sensor-chuva'),
('Exterior','Rodas de liga leve','rodas-liga'),('Exterior','Teto solar','teto-solar'),('Exterior','Farol de xenônio','farol-xenon'),('Exterior','Faróis Full LED','farois-led'),
('Documentação','IPVA pago','ipva-pago'),('Documentação','Licenciamento em dia','licenciamento-dia'),('Documentação','Sem multas','sem-multas'),
('Histórico','Único dono','unico-dono'),('Histórico','Sem sinistro','sem-sinistro'),('Histórico','Sem passagem por leilão','sem-leilao'),('Histórico','Manual do proprietário','manual-proprietario'),('Histórico','Chave reserva','chave-reserva'),
('Negociação','Aceita troca','aceita-troca'),('Negociação','Aceita financiamento','aceita-financiamento'),
('Condição','Baixa quilometragem','baixa-quilometragem'),('Condição','Revisado','revisado'),('Condição','Garantia de fábrica','garantia-fabrica')
ON DUPLICATE KEY UPDATE name=VALUES(name), category=VALUES(category), is_active=TRUE;
