# CondoLink – como rodar (XAMPP)

1. Copie a pasta `condolink` para `htdocs` e inicie Apache + MySQL.
2. No phpMyAdmin, com o banco `condolink` selecionado (dump original `database/condolink.sql` já importado), rode **`database/migracao_v2.sql`** (uma única vez) e, em seguida, **`database/migracao_v3.sql`** (perfil: foto, telefone e unidade; só adiciona colunas opcionais, não mexe nos registros existentes). Depois rode **`database/migracao_v4.sql`** (reservas das áreas de lazer: adiciona colunas em `reservas` e `areas_comuns` e, se ainda não houver áreas cadastradas, cria 1 condomínio e as 8 áreas de exemplo; pode ser executada mais de uma vez).
3. Copie `includes/config.local.example.php` para `includes/config.local.php` e preencha:
   - `SMTP_USER` e `SMTP_PASS` (Gmail com senha de app) para o envio dos e-mails de redefinição de senha;
   - `APP_URL` (ex.: `http://localhost/condolink`) para o link do e-mail apontar para o lugar certo;
   - `APP_DEBUG=1` grava o link de redefinição no log do PHP quando não há chave (xampp/apache/logs/error.log).
4. Cadastre-se pelo site e torne-se admin: `UPDATE usuarios SET tipo='Admin' WHERE email='seu@email.com';`
5. Pagamento: `PAGAMENTO_SIMULADO=1` (padrão) aprova na hora e **não cobra nada**. Para cobrar de verdade, implemente `processar_pagamento()` em `includes/gateway.php`.

## O que mudou
- Páginas protegidas (`painel`, `confirmar_email`, `pagamento`, `admin*`) exigem login (`require_login()`); `admin*` exige perfil Admin (`require_admin()`).
- Cadastro faz login automático e leva ao `painel.php`; exige aceite de Privacidade e Cookies (gravado no banco com data).
- `areas.php` foi removida e substituída por `faq.php` (accordion). `img/areas/` ficou sem uso e pode ser apagada.
- Novo `css/app.css` (tokens, menu hambúrguer, componentes e responsividade); `style.css` não foi alterado.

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

## Atualização: reservas das áreas de lazer
- **Fluxo**: `areas.php` (botão *Reservar espaço* em cada card) → `reservar.php` (área, data, turno e observações) → `pagamento_reserva.php` (Cartão ou PIX, mesmo checkout demonstrativo dos planos) → reserva **confirmada** → aparece em *Minhas reservas* no `painel.php`, onde pode ser cancelada (`cancelar_reserva.php`).
- **Banco**: rode `database/migracao_v4.sql` (uma vez ou mais; é idempotente). Sem ela, o site continua funcionando e `reservar.php` mostra um aviso com o que fazer.
- **Turnos** (editáveis em `reserva_turnos()`, `includes/reservas.php`): Manhã 08–12h, Tarde 13–17h, Noite 18–22h. Não é possível reservar data/turno que já passou, nem mais de 180 dias à frente, nem um horário que já esteja `pendente` ou `confirmada` na mesma área (a checagem roda dentro de uma transação com a área travada, então dois pedidos simultâneos não duplicam o horário).
- **Taxa por área**: coluna `areas_comuns.taxa_reserva` (R$ 0 = reserva gratuita, confirmada na hora). Para mudar um valor: `UPDATE areas_comuns SET taxa_reserva = 50 WHERE nome = 'Piscina';`. O PIX mantém o desconto `DESCONTO_PIX`.
- **Pendente x confirmada**: a reserva nasce *pendente* e segura o horário por 30 minutos (`RESERVA_EXPIRA_MIN`) enquanto o morador paga; se ele não tentar pagar nesse prazo, o horário é liberado sozinho. Com `PAGAMENTO_SIMULADO=1` o pagamento é aprovado na hora e nada é cobrado.
- **Cancelamento**: só reservas pendentes/confirmadas que ainda não começaram; o horário volta a ficar livre. Novos arquivos: `includes/reservas.php`, `reservar.php`, `pagamento_reserva.php`, `cancelar_reserva.php`, `css/reservas.css`, `js/reservar.js`. Alterados: `areas.php` e `painel.php`.

## Atualização: planos do condomínio e pagamento da assinatura
- **Regra de negócio**: o plano é contratado pelo condomínio (síndico/administradora); os moradores se cadastram e reservam as áreas sem assinar nada. A taxa de reserva (`pagamento_reserva.php`) é separada da assinatura (`pagamento.php`).
- **Preços e recursos em um só lugar**: `planos_padrao()` em `includes/planos.php` (Essencial R$ 99, Premium R$ 199, Pro R$ 399). `listar_planos()` grava essas informações na tabela `planos` automaticamente quando mudam; não é preciso rodar SQL novo. Para mudar um preço, edite só esse arquivo.
- **Ciclo anual**: `DESCONTO_ANUAL` agora é 15% (em `includes/config.php`); o Pix mantém 10%.
- **Checkout da assinatura**: Cartão (dados fictícios) ou Pix (código copia e cola fictício) aprovam na hora com `PAGAMENTO_SIMULADO=1` e ativam a assinatura.
