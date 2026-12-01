-- CondoLink: migração v3 (perfil do usuário).
-- Rode no phpMyAdmin (aba SQL, banco `condolink` selecionado) DEPOIS da migracao_v2.sql.
-- É incremental e segura: só adiciona colunas OPCIONAIS (NULL) em `usuarios`, então todos os
-- registros existentes continuam válidos. Pode ser executada mais de uma vez (MariaDB/XAMPP).
-- Se o seu servidor for MySQL 8 (não MariaDB), apague o trecho "IF NOT EXISTS" e rode uma única vez.

SET NAMES utf8mb4;

ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `foto_perfil`    varchar(255) NULL COMMENT 'nome do arquivo em uploads/perfil/',
  ADD COLUMN IF NOT EXISTS `telefone`       varchar(15)  NULL COMMENT 'somente dígitos, com DDD',
  ADD COLUMN IF NOT EXISTS `unidade_bloco`  varchar(20)  NULL COMMENT 'informado pelo morador quando não há id_unid vinculado',
  ADD COLUMN IF NOT EXISTS `unidade_numero` varchar(20)  NULL COMMENT 'apartamento/casa informado pelo morador';

-- Exclusão de conta: nenhuma alteração de estrutura é necessária. As tabelas filhas
-- (clientes, assinaturas, transacoes, reservas, comunicados, password_resets) já usam
-- ON DELETE CASCADE e o código ainda apaga cada uma explicitamente, dentro de uma transação.
