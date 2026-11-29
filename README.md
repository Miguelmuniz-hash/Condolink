# CondoLink – como rodar (XAMPP)

1. Copie a pasta `condolink` para `htdocs` e inicie Apache + MySQL.
<<<<<<< HEAD
2. No phpMyAdmin, com o banco `condolink` selecionado (dump original `database/condolink.sql` já importado), rode **`database/migracao_v2.sql`** (uma única vez) e, em seguida, **`database/migracao_v3.sql`** (perfil: foto, telefone e unidade; só adiciona colunas opcionais, não mexe nos registros existentes).
3. Copie `includes/config.local.example.php` para `includes/config.local.php` e preencha:
   - `SMTP_USER` e `SMTP_PASS` (Gmail com senha de app) para o envio dos e-mails de redefinição de senha;
=======
2. No phpMyAdmin, com o banco `condolink` selecionado (dump original `database/condolink.sql` já importado), rode **`database/migracao_v2.sql`** (uma única vez).
3. Copie `includes/config.local.example.php` para `includes/config.local.php` e preencha:
   - `RESEND_API_KEY` e `MAIL_FROM` (remetente de um domínio verificado no Resend; `onboarding@resend.dev` só entrega para o e-mail dono da conta Resend);
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
   - `APP_URL` (ex.: `http://localhost/condolink`) para o link do e-mail apontar para o lugar certo;
   - `APP_DEBUG=1` grava o link de redefinição no log do PHP quando não há chave (xampp/apache/logs/error.log).
4. Cadastre-se pelo site e torne-se admin: `UPDATE usuarios SET tipo='Admin' WHERE email='seu@email.com';`
5. Pagamento: `PAGAMENTO_SIMULADO=1` (padrão) aprova na hora e **não cobra nada**. Para cobrar de verdade, implemente `processar_pagamento()` em `includes/gateway.php`.

## O que mudou
- Páginas protegidas (`painel`, `confirmar_email`, `pagamento`, `admin*`) exigem login (`require_login()`); `admin*` exige perfil Admin (`require_admin()`).
- Cadastro faz login automático e leva ao `painel.php`; exige aceite de Privacidade e Cookies (gravado no banco com data).
- `areas.php` foi removida e substituída por `faq.php` (accordion). `img/areas/` ficou sem uso e pode ser apagada.
- Novo `css/app.css` (tokens, menu hambúrguer, componentes e responsividade); `style.css` não foi alterado.
<<<<<<< HEAD

## Atualização: perfil, contato e conteúdo
- **Perfil (`perfil.php`)**: editar nome, e-mail (pede a senha atual), telefone e unidade; foto de perfil (JPG/PNG/WebP até 2 MB, recortada em quadrado, salva em `uploads/perfil/`); troca de senha; **exclusão de conta** com modal (senha + digitar EXCLUIR). A exclusão apaga o usuário e tudo que depende dele (cliente, assinaturas, transações, reservas, comunicados, tokens) numa transação.
- Se `migracao_v3.sql` ainda não foi rodada, o perfil continua funcionando só com nome, e-mail e senha e mostra um aviso.
- A pasta `uploads/` tem `.htaccess` que bloqueia execução de scripts. Em Nginx, bloqueie PHP nessa pasta na configuração do servidor.
- **Favicon**: gerado a partir da logo quadrada (`img/favicon.ico`, `favicon-32.png`, `favicon.png`, `apple-touch-icon.png`). O caminho é calculado pela pasta real do projeto, então funciona em qualquer página e não depende do `APP_URL`. Para trocar a logo, substitua esses arquivos.
- **Contatos**: WhatsApp (`https://wa.me/5512992081058`) e Instagram ficam em `includes/config.php` (`WHATSAPP_NUMERO`, `INSTAGRAM_URL`) e são usados no rodapé, no painel, no DPO e no FAQ.
- `areas.php` voltou ao menu e ao rodapé (a consulta ao banco estava quebrada por usar `$pdo`, que não existia).
- Menu hambúrguer agora vale até 1024 px (tablets), pois o menu logado ficou mais largo.

## Atualização: áreas de lazer e pagamento demo
- **Áreas de lazer**: todos os cards usam proporção 16:9 com `object-fit: cover`. As imagens vêm de `img/areas/`; para usar foto real, salve com o nome da chave (`churrasqueira.jpg`, `academia.jpg`, `quadra.jpg`, `playground.jpg`, `coworking.jpg`, `jogos.jpg`, `pet.jpg`, `padrao.jpg`): `.jpg/.jpeg/.webp/.png` têm prioridade sobre os `.svg` ilustrativos.
- **Cartão em modo demonstração** (`js/pagamento.js`, `MODO_DEMO = true`): valida só o formato (nome, 13 a 16 dígitos, validade MM/AA, CVV de 3 a 4 dígitos) e aceita dados fictícios. Há um botão "Preencher com dados de teste". Os dados do cartão continuam sem `name` e nunca são enviados ao servidor. Com `PAGAMENTO_SIMULADO=1` o servidor aprova e ativa a assinatura, igual ao PIX. Para voltar à validação rígida, use `MODO_DEMO = false`.
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
