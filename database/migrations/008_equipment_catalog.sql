USE rodax;

START TRANSACTION;

-- Consolidate equivalent items while preserving existing vehicle selections.
INSERT IGNORE INTO vehicle_equipments(vehicle_id,equipment_id)
SELECT links.vehicle_id,target.id
FROM vehicle_equipments links
JOIN equipment source ON source.id=links.equipment_id
JOIN equipment target ON target.slug='volante-regulagem-altura'
WHERE source.slug='direcao-ajuste';

INSERT IGNORE INTO vehicle_equipments(vehicle_id,equipment_id)
SELECT links.vehicle_id,target.id
FROM vehicle_equipments links
JOIN equipment source ON source.id=links.equipment_id
JOIN equipment target ON target.slug='retrovisores-eletricos'
WHERE source.slug='ajuste-eletrico-retrovisores';

INSERT IGNORE INTO vehicle_equipments(vehicle_id,equipment_id)
SELECT links.vehicle_id,target.id
FROM vehicle_equipments links
JOIN equipment source ON source.id=links.equipment_id
JOIN equipment target ON target.slug='farois-led'
WHERE source.slug='farol-xenon';

DELETE FROM vehicle_equipments
WHERE equipment_id IN (SELECT id FROM equipment WHERE slug IN ('direcao-ajuste','ajuste-eletrico-retrovisores','farol-xenon','encosto-cabeca-traseiro'));
DELETE FROM equipment
WHERE slug IN ('direcao-ajuste','ajuste-eletrico-retrovisores','farol-xenon','encosto-cabeca-traseiro');

UPDATE equipment SET category='Conforto e interior' WHERE slug='piloto-automatico';
UPDATE equipment SET category='Segurança' WHERE slug='sensor-chuva';
UPDATE equipment SET name='Faróis de LED / Xenônio' WHERE slug='farois-led';
UPDATE equipment SET name='Apple CarPlay / Android Auto',slug='apple-carplay-android-auto' WHERE slug='espelhamento-smartphone';

INSERT INTO equipment(category,name,slug) VALUES
('Segurança','ISOFIX','isofix'),
('Segurança','Alerta de ponto cego','alerta-ponto-cego'),
('Segurança','Frenagem automática de emergência','frenagem-automatica-emergencia'),
('Segurança','Assistente de partida em rampa (Hill Holder)','assistente-partida-rampa'),
('Estacionamento','Câmera de ré','camera-re'),
('Estacionamento','Câmera 360°','camera-360'),
('Tecnologia','Central multimídia','central-multimidia'),
('Tecnologia','Carregador por indução','carregador-inducao'),
('Tecnologia','Volante multifuncional','volante-multifuncional'),
('Conforto e interior','Ar-condicionado digital','ar-condicionado-digital'),
('Conforto e interior','Ar-condicionado Dual Zone','ar-condicionado-dual-zone'),
('Conforto e interior','Direção elétrica','direcao-eletrica'),
('Conforto e interior','Direção hidráulica','direcao-hidraulica'),
('Conforto e interior','Apoio de braço central','apoio-braco-central'),
('Conforto e interior','Saída de ar para o banco traseiro','saida-ar-banco-traseiro'),
('Histórico','Revisões em concessionária','revisoes-concessionaria'),
('Histórico','Laudo cautelar aprovado','laudo-cautelar-aprovado'),
('Negociação','Aceita consórcio','aceita-consorcio')
ON DUPLICATE KEY UPDATE name=VALUES(name),category=VALUES(category),is_active=TRUE;

COMMIT;
