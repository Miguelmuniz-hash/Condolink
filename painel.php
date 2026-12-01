<?php
// Área logada (aplicação principal após login/cadastro).
require_once __DIR__ . '/includes/perfil.php';
require_once __DIR__ . '/includes/reservas.php';
$usuario = require_login();

$assinatura = null;
try {
    $q = db()->prepare(
        'SELECT a.status, a.ciclo, a.inicio, a.fim, p.nome AS plano
           FROM assinaturas a
           JOIN clientes c ON c.id = a.id_cliente
           JOIN planos p ON p.id = a.id_plano
          WHERE c.id_usuario = ?
          ORDER BY a.id DESC LIMIT 1'
    );
    $q->execute([$usuario['id']]);
    $assinatura = $q->fetch() ?: null;
} catch (Throwable $erro) {
    error_log('painel: ' . $erro->getMessage());
}

// Dados do perfil para a foto e para o checklist de primeiros passos
$perfil = [];
try {
    $perfil = perfil_buscar((int) $usuario['id']);
} catch (Throwable $erro) {
    error_log('painel/perfil: ' . $erro->getMessage());
}
// Minhas reservas (só consulta se a migracao_v4.sql já foi rodada)
$minhasReservas = ['proximas' => [], 'historico' => []];
try {
    if (reservas_migrado()) {
        reservas_expirar();
        $minhasReservas = reservas_do_usuario((int) $usuario['id']);
    }
} catch (Throwable $erro) {
    error_log('painel/reservas: ' . $erro->getMessage());
}
$rotulosReserva = ['pendente' => 'Aguardando pagamento', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada'];

$perfilCompleto = !empty($perfil['telefone']) && (!empty($perfil['id_unid']) || (!empty($perfil['unidade_bloco']) && !empty($perfil['unidade_numero'])));
$temPlano = $assinatura && in_array($assinatura['status'], ['ativa', 'pendente'], true);
$ehMorador = ($usuario['tipo'] ?? '') === 'Morador';
$temReserva = !empty($minhasReservas['proximas']) || !empty($minhasReservas['historico']);
// Morador não contrata plano (quem assina é o condomínio): o último passo dele é a primeira reserva.
$passos = [
    ['Criar sua conta', true, null],
    ['Completar o perfil (telefone e unidade)', $perfilCompleto, 'perfil.php'],
    $ehMorador && !$temPlano
        ? ['Reservar o seu primeiro espaço', $temReserva, 'areas.php']
        : ['Escolher um plano para o condomínio', $temPlano, 'plano.php'],
];
$feitos = count(array_filter($passos, fn($p) => $p[1]));
$porcentagem = (int) round($feitos / count($passos) * 100);

$titulo = 'Minha conta';
$cssExtra = ['reservas.css'];
require __DIR__ . '/includes/header.php';

$primeiroNome = explode(' ', trim($usuario['nome']))[0];
$rotulos = ['ativa' => 'Ativa', 'pendente' => 'Aguardando pagamento', 'cancelada' => 'Cancelada', 'expirada' => 'Expirada'];
?>

<section class="pagina-interna">
    <header class="pagina-topo painel-boasvindas">
        <?= avatar_html((string) $usuario['nome'], foto_url($perfil['foto_perfil'] ?? null), 'avatar-xl') ?>
        <div>
            <h1>Olá, <span><?= e($primeiroNome) ?></span>!</h1>
            <p>Esta é a sua área na CondoLink.</p>
        </div>
    </header>

    <nav class="atalhos-grid" aria-label="Atalhos">
        <a class="atalho" href="perfil.php"><strong>Meu perfil</strong><span>Dados, foto e senha</span></a>
        <a class="atalho" href="areas.php"><strong>Áreas de lazer</strong><span>Espaços, regras e status das reservas</span></a>
        <a class="atalho" href="plano.php"><strong>Planos</strong><span>Compare e contrate para o seu condomínio</span></a>
        <a class="atalho" href="<?= e(whatsapp_link('Olá! Preciso de ajuda na CondoLink.')) ?>" target="_blank" rel="noopener noreferrer"><strong>Suporte no WhatsApp</strong><span>Fale com a nossa equipe</span></a>
    </nav>

    <div class="painel-grid">
        <article class="card-painel card-reservas" id="minhas-reservas">
            <div class="reservas-topo">
                <h2>Minhas reservas</h2>
                <a class="btn-azul btn-pequeno" href="reservar.php">Reservar espaço</a>
            </div>
<?php if (!$minhasReservas['proximas'] && !$minhasReservas['historico']): ?>
            <p class="reservas-vazio">Você ainda não tem reservas. Escolha uma <a href="areas.php">área de lazer</a> e reserve o seu horário.</p>
<?php endif; ?>
<?php if ($minhasReservas['proximas']): ?>
            <ul class="reservas-lista">
<?php foreach ($minhasReservas['proximas'] as $r):
    $aguardandoPagar = $r['status_reserva'] === 'pendente' && empty($r['metodo_pagamento']);
    $nomeTurno = reserva_nome_turno($r['horario_inicio']);
?>
                <li class="reserva-item">
                    <div class="reserva-info">
                        <strong><?= e($r['area_nome']) ?></strong>
                        <span><?= e(reserva_data_br($r['data_reserva'])) ?> · <?= e(($nomeTurno !== '' ? $nomeTurno . ', ' : '') . reserva_faixa($r['horario_inicio'], $r['horario_final'])) ?></span>
<?php if (!empty($r['observacoes'])): ?>
                        <small><?= e($r['observacoes']) ?></small>
<?php endif; ?>
                    </div>
                    <span class="selo selo-<?= e($r['status_reserva']) ?>"><?= e($rotulosReserva[$r['status_reserva']] ?? $r['status_reserva']) ?></span>
                    <div class="reserva-acoes">
<?php if ($aguardandoPagar): ?>
                        <a class="btn-contorno btn-pequeno" href="pagamento_reserva.php?id=<?= (int) $r['id_reservas'] ?>">Pagar agora</a>
<?php endif; ?>
                        <form action="cancelar_reserva.php" method="POST" onsubmit="return confirm('Cancelar esta reserva? O horário será liberado para os demais moradores.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id_reservas'] ?>">
                            <button type="submit" class="btn-perigo btn-pequeno">Cancelar</button>
                        </form>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php elseif ($minhasReservas['historico']): ?>
            <p>Nenhuma reserva futura no momento.</p>
<?php endif; ?>
<?php if ($minhasReservas['historico']): ?>
            <p class="reservas-sub">Histórico recente</p>
            <ul class="reservas-lista">
<?php foreach ($minhasReservas['historico'] as $r):
    $nomeTurno = reserva_nome_turno($r['horario_inicio']);
    $chaveSelo = $r['status_reserva'] === 'confirmada' ? 'concluida' : $r['status_reserva'];
    $textoSelo = $r['status_reserva'] === 'confirmada' ? 'Concluída' : ($rotulosReserva[$r['status_reserva']] ?? $r['status_reserva']);
?>
                <li class="reserva-item reserva-item-passada">
                    <div class="reserva-info">
                        <strong><?= e($r['area_nome']) ?></strong>
                        <span><?= e(reserva_data_br($r['data_reserva'])) ?> · <?= e(($nomeTurno !== '' ? $nomeTurno . ', ' : '') . reserva_faixa($r['horario_inicio'], $r['horario_final'])) ?></span>
                    </div>
                    <span class="selo selo-<?= e($chaveSelo) ?>"><?= e($textoSelo) ?></span>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </article>

        <article class="card-painel">
            <h2>Minha assinatura</h2>
<?php if ($assinatura): ?>
            <p class="card-destaque"><?= e($assinatura['plano']) ?></p>
            <p><span class="selo selo-<?= e($assinatura['status']) ?>"><?= e($rotulos[$assinatura['status']] ?? $assinatura['status']) ?></span>
               · ciclo <?= e($assinatura['ciclo']) ?></p>
<?php if ($assinatura['status'] === 'ativa' && $assinatura['fim']): ?>
            <p>Válida até <?= e(date('d/m/Y', strtotime($assinatura['fim']))) ?></p>
<?php endif; ?>
            <a class="btn-azul" href="plano.php">Ver outros planos</a>
<?php else: ?>
<?php if ($ehMorador): ?>
            <p>O plano é contratado pelo condomínio (síndico ou administradora). Você não precisa assinar nada: escolha uma área de lazer e reserve o seu horário.</p>
            <a class="btn-azul" href="areas.php">Ver áreas de lazer</a>
<?php else: ?>
            <p>Seu condomínio ainda não tem um plano. Contrate para liberar o sistema aos moradores.</p>
            <a class="btn-azul" href="plano.php">Conhecer os planos</a>
<?php endif; ?>
<?php endif; ?>
        </article>

        <article class="card-painel">
            <h2>Meus dados</h2>
            <p><strong><?= e($usuario['nome']) ?></strong></p>
            <p><?= e($usuario['email']) ?></p>
            <p>Perfil: <?= e($usuario['tipo']) ?></p>
            <a class="btn-azul" href="perfil.php">Editar perfil</a>
        </article>

        <article class="card-painel">
            <h2>Primeiros passos</h2>
            <p><?= (int) $feitos ?> de <?= count($passos) ?> concluídos</p>
            <div class="progresso" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $porcentagem ?>" aria-label="Progresso dos primeiros passos"><i style="width: <?= $porcentagem ?>%"></i></div>
            <ul class="passos">
<?php foreach ($passos as [$rotulo, $feito, $link]): ?>
                <li class="<?= $feito ? 'feito' : '' ?>"><span class="marca" aria-hidden="true"><?= $feito ? '&#10003;' : '' ?></span>
                    <span><?php if (!$feito && $link): ?><a href="<?= e($link) ?>"><?= e($rotulo) ?></a><?php else: ?><?= e($rotulo) ?><?php endif; ?><?= $feito ? '<span class="sr-only"> (concluído)</span>' : '' ?></span></li>
<?php endforeach; ?>
            </ul>
        </article>

        <article class="card-painel">
            <h2>Precisa de ajuda?</h2>
            <p>Veja respostas rápidas sobre reservas, planos, pagamentos e segurança dos seus dados.</p>
            <a class="btn-azul" href="faq.php">Abrir o FAQ</a>
        </article>

<?php if ($usuario['tipo'] === 'Admin'): ?>
        <article class="card-painel card-painel-admin">
            <h2>Administração</h2>
            <p>Acompanhe usuários, assinaturas e pagamentos.</p>
            <a class="btn-azul" href="admin.php">Ir para o painel admin</a>
        </article>
<?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php';
