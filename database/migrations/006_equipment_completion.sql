USE rodax;
INSERT INTO equipment(category,name,slug) VALUES
('Segurança','Blindado','blindado'),
('Conforto e interior','Encosto de cabeça traseiro','encosto-cabeca-traseiro'),
('Conforto e interior','Direção com ajuste','direcao-ajuste'),
('Vidros, travas e retrovisores','Desembaçador traseiro','desembacador-traseiro'),
('Vidros, travas e retrovisores','Limpador traseiro','limpador-traseiro'),
('Vidros, travas e retrovisores','Retrovisores elétricos','retrovisores-eletricos'),
('Vidros, travas e retrovisores','Ajuste elétrico dos retrovisores','ajuste-eletrico-retrovisores'),
('Vidros, travas e retrovisores','Retrovisor fotocrômico','retrovisor-fotocromico'),
('Vidros, travas e retrovisores','Travas elétricas','travas-eletricas'),
('Vidros, travas e retrovisores','Vidros elétricos','vidros-eletricos')
ON DUPLICATE KEY UPDATE name=VALUES(name),category=VALUES(category);
