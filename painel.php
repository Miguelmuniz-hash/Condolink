<?php
// Área logada (aplicação principal após login/cadastro).
<<<<<<< HEAD
require_once __DIR__ . '/includes/perfil.php';
=======
require_once __DIR__ . '/includes/init.php';
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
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

<<<<<<< HEAD
// Dados do perfil para a foto e para o checklist de primeiros passos
$perfil = [];
try {
    $perfil = perfil_buscar((int) $usuario['id']);
} catch (Throwable $erro) {
    error_log('painel/perfil: ' . $erro->getMessage());
}
$perfilCompleto = !empty($perfil['telefone']) && (!empty($perfil['id_unid']) || (!empty($perfil['unidade_bloco']) && !empty($perfil['unidade_numero'])));
$temPlano = $assinatura && in_array($assinatura['status'], ['ativa', 'pendente'], true);
$passos = [
    ['Criar sua conta', true, null],
    ['Completar o perfil (telefone e unidade)', $perfilCompleto, 'perfil.php'],
    ['Escolher um plano para o condomínio', $temPlano, 'plano.php'],
];
$feitos = count(array_filter($passos, fn($p) => $p[1]));
$porcentagem = (int) round($feitos / count($passos) * 100);

=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
$titulo = 'Minha conta';
require __DIR__ . '/includes/header.php';

$primeiroNome = explode(' ', trim($usuario['nome']))[0];
$rotulos = ['ativa' => 'Ativa', 'pendente' => 'Aguardando pagamento', 'cancelada' => 'Cancelada', 'expirada' => 'Expirada'];
?>

<section class="pagina-interna">
<<<<<<< HEAD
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

=======
    <header class="pagina-topo">
        <h1>Olá, <span><?= e($primeiroNome) ?></span>!</h1>
        <p>Esta é a sua área na CondoLink.</p>
    </header>

>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
    <div class="painel-grid">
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
            <p>Você ainda não contratou um plano.</p>
            <a class="btn-azul" href="plano.php">Conhecer os planos</a>
<?php endif; ?>
        </article>

        <article class="card-painel">
            <h2>Meus dados</h2>
            <p><strong><?= e($usuario['nome']) ?></strong></p>
            <p><?= e($usuario['email']) ?></p>
            <p>Perfil: <?= e($usuario['tipo']) ?></p>
<<<<<<< HEAD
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
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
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
