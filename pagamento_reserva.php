<?php
// Pagamento (simulado) da taxa de reserva de uma área de lazer.
// Reaproveita o gateway, o visual e o js/pagamento.js do checkout dos planos (Cartão ou PIX).
require_once __DIR__ . '/includes/reservas.php';
require_once __DIR__ . '/includes/gateway.php';
$usuario = require_login();

if (!reservas_migrado()) {
    flash_set('erro', 'O módulo de reservas ainda não foi ativado no banco de dados (database/migracao_v4.sql).');
    redirect('painel.php');
}
reservas_expirar();

$idReserva = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$reserva = $idReserva > 0 ? reserva_buscar($idReserva, (int) $usuario['id']) : null;

if (!$reserva) {
    flash_set('erro', 'Reserva não encontrada.');
    redirect('painel.php');
}
if ($reserva['status_reserva'] === 'confirmada') {
    flash_set('info', 'Esta reserva já está confirmada.');
    redirect('painel.php');
}
if ($reserva['status_reserva'] !== 'pendente') {
    flash_set('erro', 'Esta reserva foi cancelada ou expirou. Faça uma nova reserva.');
    redirect('reservar.php?area=' . (int) $reserva['id_areas']);
}
if (!empty($reserva['metodo_pagamento'])) {
    flash_set('info', 'O pagamento desta reserva está aguardando confirmação.');
    redirect('painel.php');
}
if ((float) $reserva['valor_base'] <= 0) {
    flash_set('info', 'Esta reserva não tem taxa a pagar.');
    redirect('painel.php');
}

$erro   = '';
$metodo = in_array($_POST['metodo'] ?? 'cartao', ['cartao', 'pix'], true) ? ($_POST['metodo'] ?? 'cartao') : 'cartao';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $v   = reserva_valores((float) $reserva['valor_base'], $metodo);
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Trava a reserva: um duplo clique não gera dois pagamentos
            $trava = $pdo->prepare('SELECT status_reserva, metodo_pagamento FROM reservas WHERE id_reservas = ? AND id_usuarios = ? FOR UPDATE');
            $trava->execute([$idReserva, (int) $usuario['id']]);
            $atual = $trava->fetch();
            if (!$atual || $atual['status_reserva'] !== 'pendente' || $atual['metodo_pagamento'] !== null) {
                $pdo->rollBack();
                flash_set('erro', 'Esta reserva não está mais disponível para pagamento.');
                redirect('painel.php');
            }

            $cenario   = (PAGAMENTO_SIMULADO === '1' && is_string($_POST['cenario_sim'] ?? null)) ? $_POST['cenario_sim'] : 'aprovada';
            $resultado = processar_pagamento($metodo, $v['total'], $idReserva, $cenario);

            if ($resultado['status'] === 'aprovada') {
                $pdo->prepare("UPDATE reservas SET status_reserva = 'confirmada', metodo_pagamento = ?, pagamento_ref = ?, valor_total = ? WHERE id_reservas = ?")
                    ->execute([$metodo, $resultado['referencia'], $v['total'] / 100, $idReserva]);
            } elseif ($resultado['status'] === 'pendente') {
                // Segue pendente (segurando o horário) até o pagamento ser confirmado
                $pdo->prepare('UPDATE reservas SET metodo_pagamento = ?, pagamento_ref = ?, valor_total = ? WHERE id_reservas = ?')
                    ->execute([$metodo, $resultado['referencia'], $v['total'] / 100, $idReserva]);
            }
            $pdo->commit();

            if ($resultado['status'] === 'aprovada') {
                flash_set('sucesso', 'Pagamento aprovado! Reserva confirmada: ' . $reserva['area_nome'] . ' em '
                    . reserva_data_br($reserva['data_reserva']) . ', ' . reserva_faixa($reserva['horario_inicio'], $reserva['horario_final']) . '.');
                redirect('painel.php');
            } elseif ($resultado['status'] === 'pendente') {
                flash_set('info', 'Recebemos seu pedido. A reserva será confirmada assim que o pagamento for aprovado.');
                redirect('painel.php');
            }
            $erro = 'O pagamento foi recusado. Confira os dados ou tente outro método.';
        } catch (Throwable $falha) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('pagamento_reserva: ' . $falha->getMessage());
            $erro = 'Não foi possível processar o pagamento agora. Tente novamente.';
        }
    }
}

$vCartao = reserva_valores((float) $reserva['valor_base'], 'cartao');
$vPix    = reserva_valores((float) $reserva['valor_base'], 'pix');
$base    = $vCartao['base'];   // centavos

$titulo = 'Pagamento da reserva';
$cssExtra = ['reservas.css'];
require __DIR__ . '/includes/header.php';
$check = 'https://www.image2url.com/r2/default/images/1789341600421-2ab05415-cdd6-4e92-a1e8-d4e193e1e8d6.png';
?>

<section class="checkout" data-mensal="<?= $base ?>" data-anual="<?= $base ?>" data-pix="<?= (float) DESCONTO_PIX ?>">
    <header class="checkout-topo">
        <h1>Pagamento da Reserva</h1>
        <p>Conclua o pagamento para confirmar <strong><?= e($reserva['area_nome']) ?></strong>.</p>
        <p class="checkout-contexto">Esta é a taxa de uso do espaço, paga pelo morador. A assinatura da plataforma é contratada pelo condomínio e não é cobrada aqui.</p>
    </header>

<?php if (PAGAMENTO_SIMULADO === '1'): ?>
    <div class="alerta alerta-info">Ambiente de demonstração: nenhuma cobrança real é feita e nenhum dado de cartão é enviado ao servidor.</div>
<?php endif; ?>
<?php if ($erro): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>

    <form class="checkout-grid" action="pagamento_reserva.php?id=<?= (int) $idReserva ?>" method="POST" id="form-pagamento" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $idReserva ?>">
        <input type="hidden" name="metodo" id="metodo" value="<?= e($metodo) ?>">

        <div class="checkout-card">
            <div class="checkout-abas" role="tablist">
                <button type="button" role="tab" class="aba <?= $metodo === 'cartao' ? 'ativa' : '' ?>" data-metodo="cartao" aria-selected="<?= $metodo === 'cartao' ? 'true' : 'false' ?>">Cartão</button>
                <button type="button" role="tab" class="aba <?= $metodo === 'pix' ? 'ativa' : '' ?>" data-metodo="pix" aria-selected="<?= $metodo === 'pix' ? 'true' : 'false' ?>">PIX <small>-<?= e((int) DESCONTO_PIX) ?>%</small></button>
            </div>

            <div id="area_cartao" class="<?= $metodo === 'cartao' ? '' : 'oculto' ?>">
                <h2 class="checkout-titulo">Pagamento via Cartão</h2>
<?php if (PAGAMENTO_SIMULADO === '1'): ?>
                <p class="dica-demo">Demonstração: use qualquer número de 13 a 16 dígitos, nome, validade e CVV fictícios. <button type="button" class="btn-demo" id="cc-preencher">Preencher com dados de teste</button></p>
<?php endif; ?>
                <div class="grid-campos">
                    <div class="campo-ck campo-largo">
                        <label for="cc-nome">Nome no cartão</label>
                        <input type="text" id="cc-nome" placeholder="Como impresso no cartão" autocomplete="cc-name">
                    </div>
                    <div class="campo-ck campo-largo">
                        <label for="cc-numero">Número do cartão</label>
                        <input type="text" id="cc-numero" placeholder="0000 0000 0000 0000" inputmode="numeric" maxlength="19" autocomplete="cc-number">
                    </div>
                    <div class="campo-ck">
                        <label for="cc-validade">Validade (MM/AA)</label>
                        <input type="text" id="cc-validade" placeholder="MM/AA" inputmode="numeric" maxlength="5" autocomplete="cc-exp">
                    </div>
                    <div class="campo-ck">
                        <label for="cc-cvv">CVV</label>
                        <input type="password" id="cc-cvv" placeholder="123" inputmode="numeric" maxlength="4" autocomplete="cc-csc">
                    </div>
                </div>
                <p class="erro-cartao campo-erro" id="erro-cartao" hidden></p>
            </div>

            <div id="area_PIX" class="<?= $metodo === 'pix' ? '' : 'oculto' ?>">
                <h2 class="checkout-titulo">Pagamento via PIX</h2>
                <div class="qr_code">
                    <img src="https://www.image2url.com/r2/default/images/1789408915246-0bf0a8e3-be44-4b6a-a05a-274ca83733e6.png" alt="QR Code PIX de exemplo">
                    <p>Abra o aplicativo do seu banco, escolha pagar com PIX e aponte a câmera para o código.</p>
                </div>
            </div>

            <button type="submit" class="btn-finalizar">Finalizar Pagamento</button>
            <p class="seguro">Pagamento seguro e criptografado</p>
            <p class="seguro">Seu horário fica reservado por <?= (int) RESERVA_EXPIRA_MIN ?> minutos para você concluir o pagamento.</p>
        </div>

        <aside class="checkout-card checkout-resumo">
            <h2 class="checkout-titulo">Resumo da reserva</h2>
            <p class="resumo-plano"><?= e($reserva['area_nome']) ?></p>
            <p class="resumo-ciclo">Taxa de reserva</p>
            <p id="resumo-ciclo" hidden></p>
            <ul class="resumo-itens">
                <li><img src="<?= e($check) ?>" alt=""><?= e(reserva_data_br($reserva['data_reserva'])) ?></li>
                <li><img src="<?= e($check) ?>" alt=""><?php $nomeTurno = reserva_nome_turno($reserva['horario_inicio']); ?><?= e(($nomeTurno !== '' ? $nomeTurno . ': ' : '') . reserva_faixa($reserva['horario_inicio'], $reserva['horario_final'])) ?></li>
<?php if (!empty($reserva['observacoes'])): ?>
                <li><img src="<?= e($check) ?>" alt=""><?= e($reserva['observacoes']) ?></li>
<?php endif; ?>
            </ul>
            <dl class="resumo-linhas">
                <div><dt>Subtotal</dt><dd id="r-subtotal"><?= e(moeda($vCartao['base'] / 100)) ?></dd></div>
                <div id="linha-pix" <?= $metodo === 'pix' ? '' : 'hidden' ?>><dt>Desconto PIX (<?= e((int) DESCONTO_PIX) ?>%)</dt><dd id="r-desconto">-<?= e(moeda($vPix['desc_pix'] / 100)) ?></dd></div>
                <div class="resumo-total"><dt>Total a pagar</dt><dd id="r-total"><?= e(moeda(($metodo === 'pix' ? $vPix['total'] : $vCartao['total']) / 100)) ?></dd></div>
            </dl>
        </aside>
    </form>
</section>

<?php
$jsExtra = ['js/pagamento.js'];
require __DIR__ . '/includes/footer.php';
