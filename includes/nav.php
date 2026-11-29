<<<<<<< HEAD
<?php
// Avatar do usuário logado (foto ou iniciais). Tolera banco fora do ar / migração pendente.
$navNome = '';
$navFoto = null;
if (usuario_logado()) {
    require_once __DIR__ . '/perfil.php';
    $navNome = (string) ($_SESSION['usuario_nome'] ?? '');
    $navFoto = foto_da_sessao();
}
?>
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
<nav class="navbar" aria-label="Navegação principal">
    <a class="navbar-logo" href="index.php">
        <img src="https://www.image2url.com/r2/default/images/1793729008704-cca144e8-6c45-4656-b8cb-d4772507c1a5.png" alt="CondoLink">
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menu">
        <span></span><span></span><span></span>
    </button>

    <div class="nav-menu" id="menu-principal">
        <div class="paginas_navbar">
            <a href="index.php">Início</a>
            <a href="index.php#nosso-proposito">Sobre nós</a>
<<<<<<< HEAD
            <a href="areas.php">Áreas de lazer</a>
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
            <a href="plano.php">Planos</a>
<?php if (usuario_logado()): ?>
            <a href="painel.php">Minha conta</a>
<?php endif; ?>
<?php if (usuario_admin()): ?>
            <a href="admin.php">Painel admin</a>
<?php endif; ?>
        </div>

        <div class="botoes_inicio">
<?php if (usuario_logado()): ?>
<<<<<<< HEAD
            <a href="perfil.php" class="nav-perfil" title="Meu perfil" aria-label="Meu perfil">
                <?= avatar_html($navNome, $navFoto) ?>
                <span class="nav-perfil-nome"><?= e($navNome) ?></span>
            </a>
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
            <form action="logout.php" method="POST" class="form-sair">
                <?= csrf_field() ?>
                <button type="submit" class="botao_1">Sair</button>
            </form>
<?php else: ?>
            <a href="login.php" class="botao_1">Entrar</a>
            <a href="cadastro.php" class="botao_2">Cadastre-se</a>
<?php endif; ?>
        </div>
    </div>
</nav>
<div class="nav-overlay" hidden></div>
