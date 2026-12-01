<?php
// Gestão das áreas de lazer (somente role Admin): status, capacidade, taxa e cadastro de novas áreas.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/admin_menu.php';
$admin = require_admin();

const AREA_STATUS = ['Ativo' => 'Disponível', 'Manutenção' => 'Em manutenção'];

$temTaxa = admin_tem_coluna('areas_comuns', 'taxa_reserva');

/** Converte "25,50" ou "25.5" em float entre 0 e 10000; devolve null se inválido. */
function area_taxa($bruto): ?float
{
    $texto = str_replace(',', '.', trim((string) $bruto));
    if ($texto === '' || !is_numeric($texto)) {
        return null;
    }
    $valor = round((float) $texto, 2);
    return ($valor >= 0 && $valor <= 10000) ? $valor : null;
}

function area_capacidade($bruto): ?int
{
    $valor = filter_var($bruto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
    return $valor === false ? null : (int) $valor;
}

$erros = [];
$novo  = ['id_cond' => 0, 'nome' => '', 'capacidade' => '', 'taxa' => '30.00', 'regras' => '', 'status' => 'Ativo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao  = (string) ($_POST['acao'] ?? '');
    $volta = admin_volta($_POST['volta'] ?? null, 'admin_areas.php');

    if (!csrf_ok()) {
        flash_set('erro', 'Sessão expirada. Tente novamente.');
        redirect($volta);
    }

    if ($acao === 'status' || $acao === 'salvar') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        $busca  = db()->prepare('SELECT id_areas, nome FROM areas_comuns WHERE id_areas = ?');
        $busca->execute([$id]);
        $area = $busca->fetch();

        if (!$area) {
            flash_set('erro', 'Área não encontrada.');
        } elseif (!isset(AREA_STATUS[$status])) {
            flash_set('erro', 'Status inválido.');
        } elseif ($acao === 'status') {
            db()->prepare('UPDATE areas_comuns SET status_areas = ? WHERE id_areas = ?')->execute([$status, $id]);
            flash_set('sucesso', 'Área "' . $area['nome'] . '" agora está: ' . AREA_STATUS[$status] . '.');
        } else {
            $capacidade = area_capacidade($_POST['capacidade'] ?? '');
            $taxa       = area_taxa($_POST['taxa'] ?? '0');
            if ($capacidade === null) {
                flash_set('erro', 'Capacidade inválida (use um número de 1 a 1000).');
            } elseif ($temTaxa && $taxa === null) {
                flash_set('erro', 'Taxa inválida (use um valor de 0 a 10000; 0 = reserva gratuita).');
            } else {
                if ($temTaxa) {
                    db()->prepare('UPDATE areas_comuns SET status_areas = ?, capacidade = ?, taxa_reserva = ? WHERE id_areas = ?')
                        ->execute([$status, $capacidade, $taxa, $id]);
                } else {
                    db()->prepare('UPDATE areas_comuns SET status_areas = ?, capacidade = ? WHERE id_areas = ?')
                        ->execute([$status, $capacidade, $id]);
                }
                flash_set('sucesso', 'Área "' . $area['nome'] . '" atualizada.');
            }
        }
        redirect($volta);
    }

    if ($acao === 'criar') {
        $novo['id_cond']    = (int) ($_POST['id_cond'] ?? 0);
        $novo['nome']       = trim((string) ($_POST['nome'] ?? ''));
        $novo['capacidade'] = trim((string) ($_POST['capacidade'] ?? ''));
        $novo['taxa']       = trim((string) ($_POST['taxa'] ?? '0'));
        $novo['regras']     = trim((string) ($_POST['regras'] ?? ''));
        $novo['status']     = (string) ($_POST['status'] ?? 'Ativo');

        $existe = db()->prepare('SELECT COUNT(*) FROM condominios WHERE id_cond = ?');
        $existe->execute([$novo['id_cond']]);
        if ((int) $existe->fetchColumn() === 0) {
            $erros['id_cond'] = 'Escolha o condomínio da área.';
        }
        $tamNome = mb_strlen($novo['nome'], 'UTF-8');
        if ($tamNome < 2 || $tamNome > 100) {
            $erros['nome'] = 'Informe o nome da área (2 a 100 caracteres).';
        }
        $capacidade = area_capacidade($novo['capacidade']);
        if ($capacidade === null) {
            $erros['capacidade'] = 'Informe a capacidade (1 a 1000 pessoas).';
        }
        $taxa = area_taxa($novo['taxa']);
        if ($temTaxa && $taxa === null) {
            $erros['taxa'] = 'Informe a taxa de reserva (0 a 10000).';
        }
        if (mb_strlen($novo['regras'], 'UTF-8') > 1000) {
            $erros['regras'] = 'As regras podem ter no máximo 1000 caracteres.';
        }
        if (!isset(AREA_STATUS[$novo['status']])) {
            $erros['status'] = 'Status inválido.';
        }
        if (!$erros) {
            $dup = db()->prepare('SELECT COUNT(*) FROM areas_comuns WHERE id_cond = ? AND nome = ?');
            $dup->execute([$novo['id_cond'], $novo['nome']]);
            if ((int) $dup->fetchColumn() > 0) {
                $erros['nome'] = 'Já existe uma área com esse nome neste condomínio.';
            }
        }

        if (!$erros) {
            try {
                if ($temTaxa) {
                    db()->prepare(
                        'INSERT INTO areas_comuns (id_cond, nome, capacidade, regras, status_areas, taxa_reserva) VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([$novo['id_cond'], $novo['nome'], $capacidade, $novo['regras'], $novo['status'], $taxa]);
                } else {
                    db()->prepare(
                        'INSERT INTO areas_comuns (id_cond, nome, capacidade, regras, status_areas) VALUES (?, ?, ?, ?, ?)'
                    )->execute([$novo['id_cond'], $novo['nome'], $capacidade, $novo['regras'], $novo['status']]);
                }
                flash_set('sucesso', 'Área "' . $novo['nome'] . '" cadastrada.');
                redirect('admin_areas.php');
            } catch (PDOException $erro) {
                error_log('admin_areas: ' . $erro->getMessage());
                $erros['geral'] = 'Não foi possível cadastrar a área agora. Tente novamente.';
            }
        }
    }
}

$condominios = db()->query('SELECT id_cond, nome_cond FROM condominios ORDER BY nome_cond')->fetchAll();

$colTaxa = $temTaxa ? ', a.taxa_reserva' : '';
$areas = db()->query(
    "SELECT a.id_areas, a.nome, a.capacidade, a.status_areas, c.nome_cond $colTaxa,
            (SELECT COUNT(*) FROM reservas r
              WHERE r.id_areas = a.id_areas AND r.status_reserva IN ('pendente', 'confirmada')
                AND r.data_reserva >= CURDATE()) AS futuras
       FROM areas_comuns a
       JOIN condominios c ON c.id_cond = a.id_cond
      ORDER BY c.nome_cond, a.nome"
)->fetchAll();

$titulo = 'Áreas de lazer (admin)';
$cssExtra = ['admin.css'];
require __DIR__ . '/includes/header.php';
?>

<section class="pagina-interna pagina-larga">
    <header class="pagina-topo">
        <h1>Áreas de <span>lazer</span></h1>
        <p>Defina quais áreas estão disponíveis ou em manutenção. <a href="admin.php">Voltar ao painel</a></p>
    </header>

    <?php admin_atalhos('admin_areas.php'); ?>

    <div class="card-painel">
        <h2>Áreas cadastradas (<?= count($areas) ?>)</h2>
        <p class="dica">Áreas em manutenção não recebem novas reservas. Reservas já feitas não são canceladas automaticamente.</p>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Área</th><th>Condomínio</th><th>Capacidade</th><?php if ($temTaxa): ?><th>Taxa (R$)</th><?php endif; ?><th>Status</th><th>Reservas futuras</th><th>Ação</th></tr></thead>
                <tbody>
<?php foreach ($areas as $a): $fid = 'fa' . (int) $a['id_areas']; ?>
                    <tr>
                        <td data-label="Área">
                            <form method="POST" action="admin_areas.php" id="<?= $fid ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="acao" value="salvar">
                                <input type="hidden" name="id" value="<?= (int) $a['id_areas'] ?>">
                            </form>
                            <?= e($a['nome']) ?>
                        </td>
                        <td data-label="Condomínio"><?= e($a['nome_cond']) ?></td>
                        <td data-label="Capacidade"><input type="number" class="campo-curto" name="capacidade" form="<?= $fid ?>" min="1" max="1000" value="<?= (int) $a['capacidade'] ?>" aria-label="Capacidade de <?= e($a['nome']) ?>"></td>
<?php if ($temTaxa): ?>
                        <td data-label="Taxa (R$)"><input type="text" inputmode="decimal" class="campo-curto" name="taxa" form="<?= $fid ?>" value="<?= e(number_format((float) $a['taxa_reserva'], 2, '.', '')) ?>" aria-label="Taxa de <?= e($a['nome']) ?>"></td>
<?php endif; ?>
                        <td data-label="Status">
                            <select name="status" form="<?= $fid ?>" aria-label="Status de <?= e($a['nome']) ?>">
<?php foreach (AREA_STATUS as $valor => $rotulo): ?>
                                <option value="<?= e($valor) ?>" <?= $a['status_areas'] === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach; ?>
                            </select>
                        </td>
                        <td data-label="Reservas futuras"><?= (int) $a['futuras'] ?></td>
                        <td data-label="Ação"><button type="submit" form="<?= $fid ?>" class="btn-azul btn-pequeno">Salvar</button></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$areas): ?>
                    <tr><td colspan="<?= $temTaxa ? 7 : 6 ?>">Nenhuma área cadastrada ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-painel">
        <h2>Cadastrar nova área</h2>
<?php if (!$condominios): ?>
        <p>Cadastre primeiro um condomínio em <a href="admin_condominios.php">Condomínios</a>.</p>
<?php else: ?>
<?php if (!empty($erros['geral'])): ?>
        <div class="alerta alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
<?php endif; ?>
        <form method="POST" action="admin_areas.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="criar">
            <div class="admin-form-grid">
                <div class="campo-ck">
                    <label for="na-cond">Condomínio</label>
                    <select id="na-cond" name="id_cond" required>
<?php foreach ($condominios as $c): ?>
                        <option value="<?= (int) $c['id_cond'] ?>" <?= (int) $novo['id_cond'] === (int) $c['id_cond'] ? 'selected' : '' ?>><?= e($c['nome_cond']) ?></option>
<?php endforeach; ?>
                    </select>
<?php if (!empty($erros['id_cond'])): ?><p class="campo-erro"><?= e($erros['id_cond']) ?></p><?php endif; ?>
                </div>
                <div class="campo-ck">
                    <label for="na-nome">Nome da área</label>
                    <input type="text" id="na-nome" name="nome" maxlength="100" value="<?= e($novo['nome']) ?>" placeholder="Ex.: Sala de jogos" required>
<?php if (!empty($erros['nome'])): ?><p class="campo-erro"><?= e($erros['nome']) ?></p><?php endif; ?>
                </div>
                <div class="campo-ck">
                    <label for="na-cap">Capacidade (pessoas)</label>
                    <input type="number" id="na-cap" name="capacidade" min="1" max="1000" value="<?= e($novo['capacidade']) ?>" required>
<?php if (!empty($erros['capacidade'])): ?><p class="campo-erro"><?= e($erros['capacidade']) ?></p><?php endif; ?>
                </div>
<?php if ($temTaxa): ?>
                <div class="campo-ck">
                    <label for="na-taxa">Taxa por reserva (R$)</label>
                    <input type="text" id="na-taxa" name="taxa" inputmode="decimal" value="<?= e($novo['taxa']) ?>" required>
<?php if (!empty($erros['taxa'])): ?><p class="campo-erro"><?= e($erros['taxa']) ?></p><?php endif; ?>
                </div>
<?php endif; ?>
                <div class="campo-ck">
                    <label for="na-status">Status</label>
                    <select id="na-status" name="status">
<?php foreach (AREA_STATUS as $valor => $rotulo): ?>
                        <option value="<?= e($valor) ?>" <?= $novo['status'] === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="campo-ck campo-largo">
                    <label for="na-regras">Regras de uso (opcional)</label>
                    <textarea id="na-regras" name="regras" maxlength="1000"><?= e($novo['regras']) ?></textarea>
<?php if (!empty($erros['regras'])): ?><p class="campo-erro"><?= e($erros['regras']) ?></p><?php endif; ?>
                </div>
            </div>
            <div class="admin-form-acoes"><button type="submit" class="btn-azul">Cadastrar área</button></div>
        </form>
<?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php';
