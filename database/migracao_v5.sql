-- CondoLink: migração v5 (painel administrativo: síndicos, condomínios e administrador de teste).
-- Rode no phpMyAdmin (aba SQL, banco `condolink` selecionado) DEPOIS da migracao_v2, v3 e v4.
-- É incremental e segura: não apaga nem altera dados existentes (exceto a conta de teste abaixo)
-- e pode ser executada mais de uma vez (MariaDB/XAMPP). Se o seu servidor for MySQL 8 (não MariaDB),
-- apague o trecho "IF NOT EXISTS" do ALTER TABLE e rode uma única vez.

SET NAMES utf8mb4;

-- 1) Síndico responsável por cada condomínio (opcional; NULL = ainda sem síndico).
--    Sem chave estrangeira de propósito: se o síndico for excluído, o condomínio continua válido.
ALTER TABLE `condominios`
  ADD COLUMN IF NOT EXISTS `id_sindico` int(11) NULL COMMENT 'usuarios.id do síndico responsável',
  ADD INDEX IF NOT EXISTS `idx_condominios_sindico` (`id_sindico`);

-- 2) Administrador de teste (login: admin@condolink.com / senha: Admin@2026).
--    Se o e-mail já existir, a conta é promovida a Admin, reativada e volta a ter essa senha.
--    TROQUE A SENHA depois dos testes (perfil.php) ou apague esta conta.
INSERT INTO `usuarios` (`id_unid`, `nome`, `email`, `senha_hash`, `tipo`, `sts`)
VALUES (NULL, 'Administrador CondoLink', 'admin@condolink.com',
        '$2y$12$7duEVCG51zIGdf5MHrcwVuMpwQr3dV.sdObpZzXUvns35HgnwoR3S', 'Admin', 'Ativo')
ON DUPLICATE KEY UPDATE `tipo` = 'Admin', `sts` = 'Ativo', `senha_hash` = VALUES(`senha_hash`);

-- Alternativa: promover um usuário que você já cadastrou pelo site (troque o e-mail):
-- UPDATE `usuarios` SET `tipo` = 'Admin', `sts` = 'Ativo' WHERE `email` = 'seu@email.com';
