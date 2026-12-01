-- CondoLink: migração v4 (reservas das áreas de lazer + pagamento da reserva).
-- Rode no phpMyAdmin (aba SQL, banco `condolink` selecionado) DEPOIS da migracao_v2.sql e da migracao_v3.sql.
-- É incremental e segura: só adiciona colunas e, se ainda não houver nada cadastrado, cria um condomínio
-- e as 8 áreas de lazer de exemplo. Pode ser executada mais de uma vez (MariaDB/XAMPP).
-- Se o seu servidor for MySQL 8 (não MariaDB), apague os trechos "IF NOT EXISTS" dos ALTER TABLE e rode uma única vez.

SET NAMES utf8mb4;

-- 1) Áreas: valor cobrado por reserva (0 = reserva gratuita, confirmada sem pagamento)
ALTER TABLE `areas_comuns`
  ADD COLUMN IF NOT EXISTS `taxa_reserva` decimal(10,2) NOT NULL DEFAULT 30.00 COMMENT 'valor da taxa por reserva; 0 = gratuita';

-- 2) Reservas: observações, valores, dados do pagamento e datas de controle
ALTER TABLE `reservas`
  ADD COLUMN IF NOT EXISTS `observacoes`      varchar(255) NULL,
  ADD COLUMN IF NOT EXISTS `valor_base`       decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'taxa da área no momento da reserva',
  ADD COLUMN IF NOT EXISTS `valor_total`      decimal(10,2) NULL COMMENT 'valor pago (com desconto PIX, se houver)',
  ADD COLUMN IF NOT EXISTS `metodo_pagamento` enum('cartao','pix') NULL,
  ADD COLUMN IF NOT EXISTS `pagamento_ref`    varchar(100) NULL COMMENT 'referência da transação no gateway',
  ADD COLUMN IF NOT EXISTS `criado_em`        timestamp NOT NULL DEFAULT current_timestamp(),
  ADD COLUMN IF NOT EXISTS `cancelada_em`     datetime NULL COMMENT 'preenchida só quando o próprio morador cancela',
  ADD INDEX IF NOT EXISTS `idx_reservas_area_data` (`id_areas`, `data_reserva`);

-- 3) Dados de exemplo (só se as tabelas estiverem vazias): 1 condomínio e as áreas exibidas em areas.php
INSERT INTO `condominios` (`nome_cond`, `endereco`)
SELECT 'Condomínio CondoLink', 'Endereço de demonstração'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `condominios`);

INSERT INTO `areas_comuns` (`id_cond`, `nome`, `capacidade`, `regras`, `status_areas`, `taxa_reserva`)
SELECT c.`id_cond`, t.`nome`, t.`capacidade`, t.`regras`, t.`status_areas`, t.`taxa_reserva`
FROM (SELECT MIN(`id_cond`) AS `id_cond` FROM `condominios`) c
CROSS JOIN (
  SELECT 'Piscina' AS `nome`, 40 AS `capacidade`,
         'Uso de traje de banho obrigatório. Menores de 12 anos acompanhados de um responsável.' AS `regras`,
         'Ativo' AS `status_areas`, 25.00 AS `taxa_reserva`
  UNION ALL SELECT 'Salão de Festas', 60,
         'Reserva com antecedência mínima de 7 dias. Encerramento até as 23h.', 'Ativo', 150.00
  UNION ALL SELECT 'Churrasqueira', 20,
         'Limpeza ao final do uso. Reserva por turno (tarde ou noite).', 'Ativo', 60.00
  UNION ALL SELECT 'Academia', 15,
         'Uso de toalha e calçado fechado. Funcionamento das 6h às 22h.', 'Ativo', 10.00
  UNION ALL SELECT 'Quadra Poliesportiva', 24,
         'Reserva de até 2 horas por morador. Proibido o uso de calçado de sola preta.', 'Manutenção', 30.00
  UNION ALL SELECT 'Playground', 20,
         'Crianças menores de 8 anos sempre acompanhadas. Funcionamento das 8h às 20h.', 'Ativo', 15.00
  UNION ALL SELECT 'Coworking', 12,
         'Silêncio nas chamadas de vídeo com fone. Reserva por período de até 4 horas.', 'Ativo', 20.00
  UNION ALL SELECT 'Pet Place', 10,
         'Animais sempre com guia e vacinas em dia. Recolha os dejetos do seu pet.', 'Ativo', 10.00
) t
WHERE c.`id_cond` IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `areas_comuns`);
