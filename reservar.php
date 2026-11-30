<?php
// Tela de reserva de uma área de lazer: o morador escolhe área, data, turno e observações.
// Áreas com taxa seguem para pagamento_reserva.php; áreas gratuitas são confirmadas na hora.
require_once __DIR__ . '/includes/reservas.php';
$usuario = require_login();

$migrado = reservas_migrado();
$areas   = [];
$ocupacao = [];
$erroCarga = '';

if ($migrado) {
    try {
        reservas_expirar();
        $areas = reserva_areas();
        $ocupacao = reserva_ocupacao();
    } catch (Throwable $falha) {
        error_log('reservar: ' . $falha->getMessage());
        $erroCarga = 'Não foi possível carregar as áreas agora. Tente novamente em instantes.';
    }
}

$turnos = reserva_turnos();
$agora  = reserva_agora();
$hoje   = $agora->format('Y-m-d');
$limite = $agora->modify('+' . RESERVA_DIAS_MAX . ' days')->format('Y-m-d');

// Valores do formulário (área pode vir pré-selecionada pelo card em areas.php)
$areaSel = (int) ($_POST['area'] ?? $_GET['area'] ?? 0);
$data    = $_SERVER['REQUEST_METHOD'] === 'POST' ? trim((string) ($_POST['data'] ?? '')) : '';
$turno   = $_SERVER['REQUEST_METHOD'] === 'POST' ? trim((string) ($_POST['turno'] ?? '')) : '';
$obs     = $_SERVER['REQUEST_METHOD'] === 'POST' ? trim((string) ($_POST['observacoes'] ?? '')) : '';
$obs     = mb_substr($obs, 0, RESERVA_OBS_MAX, 'UTF-8');
$erros   = [];

if (isset($areas[$areaSel]) && $areas[$areaSel]['status_areas'] !== 'Ativo' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $erros['area'] = 'A área "' . $areas[$areaSel]['nome'] . '" está em manutenção e não recebe reservas no momento.';
    $areaSel = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } elseif (!$migrado || $erroCarga !== '') {
        $erros['geral'] = $erroCarga !== '' ? $erroCarga : 'O módulo de reservas ainda não foi ativado no banco de dados.';
    } else {
        $area = $areas[$areaSel] ?? null;
        $problema = reserva_validar($area, $data, $turno);
        if ($problema) {
            $erros[$problema[0]] = $problema[1];
        } else {
            [$idReserva, $msgErro, $statusCriado] = reserva_criar((int) $usuario['id'], $area, $data, $turno, $obs);
            if ($idReserva === null) {
                $erros['geral'] = $msgErro;
            } elseif ($statusCriado === 'confirmada') {
                flash_set('sucesso', 'Reserva confirmada! ' . $area['nome'] . ' em ' . reserva_data_br($data)
                    . ', ' . reserva_faixa($turnos[$turno]['inicio'], $turnos[$turno]['fim']) . '.');
                redirect('painel.php');
            } else {
                redirect('pagamento_reserva.php?id=' . $idReserva);
            }
        }
    }
}

// Dados para o JavaScript (disponibilidade, valores e regras de cada área)
$dadosJs = [
    'hoje'     => $hoje,
    'agora'    => $agora->format('H:i'),
    'pix'      => (float) DESCONTO_PIX,
    'turnos'   => array_map(fn($t) => [
        'nome' => $t['nome'], 'inicio' => reserva_hora_curta($t['inicio']), 'fim' => reserva_hora_curta($t['fim']),
    ], $turnos),
    'ocupacao' => (object) $ocupacao,
    'areas'    => (object) array_map(fn($a) => [
        'nome'       => $a['nome'],
        'capacidade' => (int) $a['capacidade'],
        'regras'     => $a['regras'],
        'taxa'       => (float) $a['taxa_reserva'],
        'ativa'      => $a['status_areas'] === 'Ativo',
    ], $areas),
];

$areaAtual = $areas[$areaSel] ?? null;
$taxaAtual = $areaAtual ? (float) $areaAtual['taxa_reserva'] : null;

$titulo = 'Reservar espaço';
$cssExtra = ['reservas.css'];
require __DIR__ . '/includes/header.php';
?>

<section class="checkout reserva-pagina">
    <header class="checkout-topo">
        <h1>Reservar espaço</h1>
        <p>Escolha a área, a data e o turno. O horário fica garantido para você assim que a reserva for confirmada.</p>
    </header>

<?php if (!$migrado): ?>
    <div class="alerta alerta-erro" role="alert">O módulo de reservas ainda não foi ativado no banco de dados. Rode <code>database/migracao_v4.sql</code> no phpMyAdmin e recarregue esta página.</div>
<?php elseif ($erroCarga !== ''): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erroCarga) ?></div>
<?php elseif (!$areas): ?>
    <div class="alerta alerta-info">Nenhuma área de lazer está cadastrada ainda. Se acabou de instalar o projeto, rode <code>database/migracao_v4.sql</code> no phpMyAdmin.</div>
<?php else: ?>
<?php if (!empty($erros['geral'])): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
<?php endif; ?>

    <form class="checkout-grid" action="reservar.php" method="POST" id="form-reserva" novalidate>
        <?= csrf_field() ?>

        <div class="checkout-card">
            <h2 class="checkout-titulo">Dados da reserva</h2>

            <div class="reserva-campos">
                <div class="campo-ck">
                    <label for="area">Área de lazer</label>
                    <select id="area" name="area">
                        <option value="">Selecione uma área</option>
<?php foreach ($areas as $idArea => $a):
    $ativa = $a['status_areas'] === 'Ativo';
?>
                        <option value="<?= (int) $idArea ?>"<?= $areaSel === $idArea ? ' selected' : '' ?><?= $ativa ? '' : ' disabled' ?>><?= e($a['nome']) ?><?= $ativa ? '' : ' (em manutenção)' ?></option>
<?php endforeach; ?>
                    </select>
                    <?php if (isset($erros['area'])): ?><small class="campo-erro"><?= e($erros['area']) ?></small><?php endif; ?>
                    <p class="dica reserva-regras" id="area-regras"<?= $areaAtual ? '' : ' hidden' ?>><?php if ($areaAtual): ?>Até <?= (int) $areaAtual['capacidade'] ?> pessoas. <?= e($areaAtual['regras']) ?><?php endif; ?></p>
                </div>

                <div class="campo-ck">
                    <label for="data">Data</label>
                    <input type="date" id="data" name="data" min="<?= e($hoje) ?>" max="<?= e($limite) ?>" value="<?= e($data) ?>">
                    <?php if (isset($erros['data'])): ?><small class="campo-erro"><?= e($erros['data']) ?></small><?php endif; ?>
                </div>

                <fieldset class="ciclo reserva-turnos">
                    <legend>Turno</legend>
<?php foreach ($turnos as $chave => $t): ?>
                    <label class="opcao">
                        <input type="radio" name="turno" value="<?= e($chave) ?>" data-inicio="<?= e(reserva_hora_curta($t['inicio'])) ?>"<?= $turno === $chave ? ' checked' : '' ?>>
                        <span><?= e($t['nome']) ?><small class="turno-hora"><?= e(reserva_faixa($t['inicio'], $t['fim'])) ?></small><small class="turno-estado"></small></span>
                    </label>
<?php endforeach; ?>
                </fieldset>
                <?php if (isset($erros['turno'])): ?><small class="campo-erro reserva-erro-turno"><?= e($erros['turno']) ?></small><?php endif; ?>

                <div class="campo-ck">
                    <label for="observacoes">Observações (opcional)</label>
                    <textarea id="observacoes" name="observacoes" rows="3" maxlength="<?= (int) RESERVA_OBS_MAX ?>" placeholder="Ex.: aniversário com 15 convidados"><?= e($obs) ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-finalizar" id="reserva-enviar"><?= ($taxaAtual !== null && $taxaAtual <= 0) ? 'Confirmar reserva' : 'Continuar para o pagamento' ?></button>
            <p class="seguro">Você pode cancelar a reserva pelo painel antes do horário começar.</p>
        </div>

        <aside class="checkout-card checkout-resumo">
            <h2 class="checkout-titulo">Resumo da reserva</h2>
            <p class="resumo-plano" id="res-area"><?= $areaAtual ? e($areaAtual['nome']) : 'Escolha uma área' ?></p>
            <p class="resumo-ciclo">Reserva de espaço de lazer</p>
            <dl class="resumo-linhas">
                <div><dt>Data</dt><dd id="res-data">—</dd></div>
                <div><dt>Turno</dt><dd id="res-turno">—</dd></div>
                <div class="resumo-total"><dt>Taxa de reserva</dt><dd id="res-total"><?= $taxaAtual === null ? '—' : ($taxaAtual > 0 ? e(moeda($taxaAtual)) : 'Gratuita') ?></dd></div>
            </dl>
            <p class="reserva-nota" id="res-nota">No pagamento você escolhe Cartão ou PIX (<?= e((int) DESCONTO_PIX) ?>% de desconto).</p>
        </aside>
    </form>

    <script type="application/json" id="reserva-dados"><?= json_encode($dadosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
</section>

<?php
$jsExtra = ['js/reservar.js'];
require __DIR__ . '/includes/footer.php';
