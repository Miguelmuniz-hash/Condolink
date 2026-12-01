<?php
// Dashboard administrativa (somente role Admin).
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/admin_menu.php';
$admin = require_admin();

/** Executa uma consulta que devolve um valor; em caso de erro (ex.: migração pendente) devolve null. */
function valor(string $sql, array $params = [])
{
    try {
        $q = db()->prepare($sql);
        $q->execute($params);
        $v = $q->fetchColumn();
        return $v === false ? 0 : $v;
    } catch (Throwable $erro) {
        error_log('admin: ' . $erro->getMessage());
        return null;
    }
}

function linhas(string $sql): array
{
    try {
        return db()->query($sql)->fetchAll();
    } catch (Throwable $erro) {
        error_log('admin: ' . $erro->getMessage());
        return [];
    }
}

function num($v): string
{
    return $v === null ? '—' : number_format((float) $v, 0, ',', '.');
}

$totalUsuarios  = valor("SELECT COUNT(*) FROM usuarios WHERE sts <> 'Excluido'");
$novos7         = valor("SELECT COUNT(*) FROM usuarios WHERE criado_em >= (NOW() - INTERVAL 7 DAY)");
$assAtivas      = valor("SELECT COUNT(*) FROM assinaturas WHERE status = 'ativa'");
$assPendentes   = valor("SELECT COUNT(*) FROM assinaturas WHERE status = 'pendente'");
$mrr            = valor("SELECT COALESCE(SUM(valor_mensal),0) FROM assinaturas WHERE status = 'ativa'");
$receita30      = valor("SELECT COALESCE(SUM(valor_total),0) FROM transacoes WHERE status = 'aprovada' AND criado_em >= (NOW() - INTERVAL 30 DAY)");
$condominios    = valor('SELECT COUNT(*) FROM condominios');
$unidades       = valor('SELECT COUNT(*) FROM unidades');
$areas          = valor('SELECT COUNT(*) FROM areas_comuns');
$comunicados    = valor('SELECT COUNT(*) FROM comunicados');

$reservas = ['pendente' => 0, 'confirmada' => 0, 'cancelada' => 0];
foreach (linhas('SELECT status_reserva AS s, COUNT(*) AS n FROM reservas GROUP BY status_reserva') as $r) {
    if (isset($reservas[$r['s']])) {
        $reservas[$r['s']] = (int) $r['n'];
    }
}

$porPlano = linhas(
    "SELECT p.nome, COUNT(a.id) AS n
       FROM planos p LEFT JOIN assinaturas a ON a.id_plano = p.id AND a.status = 'ativa'
      GROUP BY p.id, p.nome ORDER BY p.preco_mensal"
);
$maxPlano = max(1, ...array_map(fn($p) => (int) $p['n'], $porPlano ?: [['n' => 1]]));

$ultimosUsuarios = linhas('SELECT nome, email, tipo, criado_em FROM usuarios ORDER BY id DESC LIMIT 5');
$ultimasTransacoes = linhas(
    "SELECT t.id, t.metodo, t.valor_total, t.status, t.criado_em, c.nome AS cliente, p.nome AS plano
       FROM transacoes t
       JOIN assinaturas a ON a.id = t.id_assinatura
       JOIN clientes c ON c.id = a.id_cliente
       JOIN planos p ON p.id = a.id_plano
      ORDER BY t.id DESC LIMIT 8"
);

// Moradores, síndicos e administradores (contas ativas)
$porTipo = ['Morador' => 0, 'Sindico' => 0, 'Admin' => 0];
foreach (linhas("SELECT tipo, COUNT(*) AS n FROM usuarios WHERE sts = 'Ativo' GROUP BY tipo") as $r) {
    if (isset($porTipo[$r['tipo']])) {
        $porTipo[$r['tipo']] = (int) $r['n'];
    }
}

// Áreas de lazer (status editável aqui mesmo; edição completa em admin_areas.php)
$statusAreas = ['Ativo' => 'Disponível', 'Manutenção' => 'Em manutenção'];
$listaAreas = linhas(
    'SELECT a.id_areas, a.nome, a.capacidade, a.status_areas, c.nome_cond
       FROM areas_comuns a JOIN condominios c ON c.id_cond = a.id_cond
      ORDER BY c.nome_cond, a.nome LIMIT 12'
);
$areasDisp  = valor("SELECT COUNT(*) FROM areas_comuns WHERE status_areas = 'Ativo'");
$areasManut = valor("SELECT COUNT(*) FROM areas_comuns WHERE status_areas = 'Manutenção'");

// Reservas mais recentes e assinaturas ativas
$ultimasReservas = linhas(
    'SELECT r.id_reservas, r.data_reserva, r.horario_inicio, r.horario_final, r.status_reserva, a.nome AS area, u.nome AS morador
       FROM reservas r
       JOIN areas_comuns a ON a.id_areas = r.id_areas
       JOIN usuarios u ON u.id = r.id_usuarios
      ORDER BY r.data_reserva DESC, r.horario_inicio DESC, r.id_reservas DESC LIMIT 8'
);
$assinaturasAtivas = linhas(
    "SELECT c.nome AS cliente, p.nome AS plano, a.ciclo, a.valor_mensal, a.inicio, a.fim
       FROM assinaturas a
       JOIN clientes c ON c.id = a.id_cliente
       JOIN planos p ON p.id = a.id_plano
      WHERE a.status = 'ativa'
      ORDER BY a.id DESC LIMIT 8"
);

// Dados dos gráficos de rosca (paleta do site: azul-marinho e dourado)
$corAzul = '#0D2E63';
$corDourado = '#D4AF37';
$corAzulClaro = '#5b7db8';
$corAzulPalido = '#a8b8d6';

/** Atributos data-* lidos por js/admin-graficos.js. */
function grafico_attrs(array $rotulos, array $valores, array $cores): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    return 'data-labels="' . e(json_encode(array_values($rotulos), $flags)) . '" '
         . 'data-valores="' . e(json_encode(array_map('intval', array_values($valores)), $flags)) . '" '
         . 'data-cores="' . e(json_encode(array_values($cores), $flags)) . '"';
}

$graficos = [
    ['titulo' => 'Usuários por perfil', 'descricao' => 'contas ativas por perfil',
     'rotulos' => ['Moradores', 'Síndicos', 'Administradores'],
     'valores' => [$porTipo['Morador'], $porTipo['Sindico'], $porTipo['Admin']],
     'cores'   => [$corAzul, $corDourado, $corAzulClaro]],
    ['titulo' => 'Reservas por status', 'descricao' => 'confirmadas, pendentes e canceladas',
     'rotulos' => ['Confirmadas', 'Pendentes', 'Canceladas'],
     'valores' => [$reservas['confirmada'], $reservas['pendente'], $reservas['cancelada']],
     'cores'   => [$corAzul, $corDourado, $corAzulPalido]],
    ['titulo' => 'Áreas de lazer', 'descricao' => 'disponíveis e em manutenção',
     'rotulos' => ['Disponíveis', 'Em manutenção'],
     'valores' => [(int) $areasDisp, (int) $areasManut],
     'cores'   => [$corAzul, $corDourado]],
    ['titulo' => 'Planos ativos', 'descricao' => 'assinaturas ativas por plano',
     'rotulos' => array_map(fn($pl) => $pl['nome'], $porPlano),
     'valores' => array_map(fn($pl) => (int) $pl['n'], $porPlano),
     'cores'   => array_map(fn($i) => [$corAzul, $corDourado, $corAzulClaro, $corAzulPalido][$i % 4], array_keys($porPlano))],
];

$titulo = 'Painel administrativo';
$cssExtra = ['admin.css'];
// Chart.js (versão fixa, via CDN) e o script local dos gráficos: carregados no rodapé, só nesta página
$jsExtra = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js', 'js/admin-graficos.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="pagina-interna pagina-larga">
    <header class="pagina-topo">
        <h1>Painel <span>administrativo</span></h1>
        <p>Visão geral da plataforma CondoLink.</p>
    </header>

<?php if ($totalUsuarios === null || $assAtivas === null): ?>
    <div class="alerta alerta-erro">Parte dos dados não pôde ser lida. Confirme se o script <code>database/migracao_v2.sql</code> foi executado no banco.</div>
<?php endif; ?>

    <?php admin_atalhos('admin.php'); ?>

    <form class="admin-exportar" method="GET" action="admin_exportar.php">
        <label for="exp-dados">Exportar dados</label>
        <select id="exp-dados" name="dados">
            <option value="usuarios">Usuários e síndicos</option>
            <option value="reservas">Reservas</option>
            <option value="areas">Áreas de lazer</option>
            <option value="assinaturas">Planos e assinaturas</option>
        </select>
        <button type="submit" class="btn-contorno">Exportar para Excel</button>
    </form>

    <div class="cards-metricas">
        <article class="metrica"><span>Usuários</span><strong><?= num($totalUsuarios) ?></strong><small>+<?= num($novos7) ?> nos últimos 7 dias</small></article>
        <article class="metrica"><span>Assinaturas ativas</span><strong><?= num($assAtivas) ?></strong><small><?= num($assPendentes) ?> aguardando pagamento</small></article>
        <article class="metrica"><span>Receita mensal recorrente</span><strong><?= $mrr === null ? '—' : e(moeda($mrr)) ?></strong><small>soma dos planos ativos</small></article>
        <article class="metrica"><span>Receita aprovada (30 dias)</span><strong><?= $receita30 === null ? '—' : e(moeda($receita30)) ?></strong><small>transações aprovadas</small></article>
        <article class="metrica"><span>Condomínios</span><strong><?= num($condominios) ?></strong><small><?= num($unidades) ?> unidades</small></article>
        <article class="metrica"><span>Áreas comuns</span><strong><?= num($areas) ?></strong><small><?= num($comunicados) ?> comunicados enviados</small></article>
    </div>

    <div class="cards-metricas">
        <article class="metrica"><span>Síndicos ativos</span><strong><?= num($porTipo['Sindico']) ?></strong><small><a href="admin_usuarios.php?tipo=Sindico">ver e cadastrar</a></small></article>
        <article class="metrica"><span>Moradores ativos</span><strong><?= num($porTipo['Morador']) ?></strong><small><a href="admin_usuarios.php?tipo=Morador">ver moradores</a></small></article>
        <article class="metrica"><span>Administradores</span><strong><?= num($porTipo['Admin']) ?></strong><small>contas com acesso a este painel</small></article>
        <article class="metrica"><span>Áreas disponíveis</span><strong><?= num($areasDisp) ?></strong><small><?= num($areasManut) ?> em manutenção</small></article>
    </div>

    <article class="card-painel">
        <h2>Distribuição geral</h2>
        <div class="admin-graficos">
<?php foreach ($graficos as $g): ?>
            <figure class="grafico-item">
                <h3><?= e($g['titulo']) ?></h3>
                <div class="grafico-box">
                    <canvas data-grafico role="img" aria-label="Gráfico de rosca: <?= e($g['descricao']) ?>" <?= grafico_attrs($g['rotulos'], $g['valores'], $g['cores']) ?>></canvas>
                </div>
            </figure>
<?php endforeach; ?>
        </div>
    </article>

    <div class="admin-duas-colunas">
        <article class="card-painel">
            <h2>Reservas por status</h2>
            <ul class="lista-barras">
<?php $maxRes = max(1, ...array_values($reservas)); foreach ($reservas as $status => $n): ?>
                <li><span class="rot"><?= e(ucfirst($status)) ?></span>
                    <span class="barra"><i style="width: <?= (int) round($n / $maxRes * 100) ?>%"></i></span>
                    <span class="val"><?= (int) $n ?></span></li>
<?php endforeach; ?>
            </ul>
        </article>

        <article class="card-painel">
            <h2>Assinaturas ativas por plano</h2>
<?php if ($porPlano): ?>
            <ul class="lista-barras">
<?php foreach ($porPlano as $p): ?>
                <li><span class="rot"><?= e($p['nome']) ?></span>
                    <span class="barra"><i style="width: <?= (int) round($p['n'] / $maxPlano * 100) ?>%"></i></span>
                    <span class="val"><?= (int) $p['n'] ?></span></li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p>Sem dados de planos ainda.</p>
<?php endif; ?>
        </article>
    </div>

    <article class="card-painel">
        <h2>Áreas de lazer</h2>
        <p class="dica">Mude o status para que a área receba ou deixe de receber novas reservas. <a href="admin_areas.php">Editar capacidade, taxa e cadastrar áreas</a></p>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Área</th><th>Condomínio</th><th>Capacidade</th><th>Status</th><th>Ação</th></tr></thead>
                <tbody>
<?php foreach ($listaAreas as $a): $emManut = $a['status_areas'] === 'Manutenção'; $proximo = $emManut ? 'Ativo' : 'Manutenção'; ?>
                    <tr>
                        <td data-label="Área"><?= e($a['nome']) ?></td>
                        <td data-label="Condomínio"><?= e($a['nome_cond']) ?></td>
                        <td data-label="Capacidade"><?= (int) $a['capacidade'] ?></td>
                        <td data-label="Status"><span class="selo <?= $emManut ? 'selo-manutencao' : 'selo-disponivel' ?>"><?= e($statusAreas[$a['status_areas']] ?? $a['status_areas']) ?></span></td>
                        <td data-label="Ação">
                            <form method="POST" action="admin_areas.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="acao" value="status">
                                <input type="hidden" name="id" value="<?= (int) $a['id_areas'] ?>">
                                <input type="hidden" name="status" value="<?= e($proximo) ?>">
                                <input type="hidden" name="volta" value="admin.php">
                                <button type="submit" class="btn-azul btn-pequeno"><?= $emManut ? 'Marcar disponível' : 'Marcar em manutenção' ?></button>
                            </form>
                        </td>
                    </tr>
<?php endforeach; ?>
<?php if (!$listaAreas): ?>
                    <tr><td colspan="5">Nenhuma área cadastrada ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card-painel">
        <h2>Reservas recentes</h2>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Data</th><th>Horário</th><th>Área</th><th>Morador</th><th>Status</th></tr></thead>
                <tbody>
<?php foreach ($ultimasReservas as $r): $classeRes = ['confirmada' => 'selo-ativa', 'pendente' => 'selo-pendente', 'cancelada' => 'selo-cancelada'][$r['status_reserva']] ?? ''; ?>
                    <tr>
                        <td data-label="Data"><?= e(date('d/m/Y', strtotime($r['data_reserva']))) ?></td>
                        <td data-label="Horário"><?= e(substr($r['horario_inicio'], 0, 5) . ' às ' . substr($r['horario_final'], 0, 5)) ?></td>
                        <td data-label="Área"><?= e($r['area']) ?></td>
                        <td data-label="Morador"><?= e($r['morador']) ?></td>
                        <td data-label="Status"><span class="selo <?= $classeRes ?>"><?= e(ucfirst((string) $r['status_reserva'])) ?></span></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$ultimasReservas): ?>
                    <tr><td colspan="5">Nenhuma reserva ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card-painel">
        <h2>Planos ativos</h2>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Cliente</th><th>Plano</th><th>Ciclo</th><th>Valor mensal</th><th>Início</th><th>Fim</th></tr></thead>
                <tbody>
<?php foreach ($assinaturasAtivas as $ass): ?>
                    <tr>
                        <td data-label="Cliente"><?= e($ass['cliente']) ?></td>
                        <td data-label="Plano"><?= e($ass['plano']) ?></td>
                        <td data-label="Ciclo"><?= e(ucfirst($ass['ciclo'])) ?></td>
                        <td data-label="Valor mensal"><?= e(moeda($ass['valor_mensal'])) ?></td>
                        <td data-label="Início"><?= $ass['inicio'] ? e(date('d/m/Y', strtotime($ass['inicio']))) : '—' ?></td>
                        <td data-label="Fim"><?= $ass['fim'] ? e(date('d/m/Y', strtotime($ass['fim']))) : '—' ?></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$assinaturasAtivas): ?>
                    <tr><td colspan="6">Nenhuma assinatura ativa ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card-painel">
        <h2>Últimas transações</h2>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>#</th><th>Cliente</th><th>Plano</th><th>Método</th><th>Valor</th><th>Status</th><th>Data</th></tr></thead>
                <tbody>
<?php foreach ($ultimasTransacoes as $t): ?>
                    <tr>
                        <td data-label="#"><?= (int) $t['id'] ?></td>
                        <td data-label="Cliente"><?= e($t['cliente']) ?></td>
                        <td data-label="Plano"><?= e($t['plano']) ?></td>
                        <td data-label="Método"><?= e(strtoupper($t['metodo'])) ?></td>
                        <td data-label="Valor"><?= e(moeda($t['valor_total'])) ?></td>
                        <td data-label="Status"><span class="selo selo-<?= e($t['status']) ?>"><?= e(ucfirst($t['status'])) ?></span></td>
                        <td data-label="Data"><?= e(date('d/m/Y H:i', strtotime($t['criado_em']))) ?></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$ultimasTransacoes): ?>
                    <tr><td colspan="7">Nenhuma transação ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card-painel">
        <h2>Últimos cadastros</h2>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Cadastro</th></tr></thead>
                <tbody>
<?php foreach ($ultimosUsuarios as $u): ?>
                    <tr>
                        <td data-label="Nome"><?= e($u['nome']) ?></td>
                        <td data-label="E-mail"><?= e($u['email']) ?></td>
                        <td data-label="Perfil"><?= e($u['tipo'] === 'Sindico' ? 'Síndico' : $u['tipo']) ?></td>
                        <td data-label="Cadastro"><?= $u['criado_em'] ? e(date('d/m/Y H:i', strtotime($u['criado_em']))) : '—' ?></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php require __DIR__ . '/includes/footer.php';
