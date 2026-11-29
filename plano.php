<?php
$titulo = 'Planos';
require_once __DIR__ . '/includes/planos.php';
$planos = listar_planos();
require __DIR__ . '/includes/header.php';

$icone = 'https://www.image2url.com/r2/default/images/1789666697739-1e8600a5-2ea4-4919-a2ea-89941384d684.png';
?>

<div class="banner_plano">
    <h1>Escolha o plano ideal para o seu <span>condomínio</span></h1>
    <p>Do pequeno condomínio às grandes administradoras: reservas de áreas comuns, comunicados e gestão em um só lugar.</p>
</div>

<<<<<<< HEAD
<section class="assistente-plano" aria-labelledby="assistente-titulo">
    <h2 id="assistente-titulo">Qual plano combina com o seu condomínio?</h2>
    <p>Informe o tamanho do condomínio e destacamos o plano mais indicado.</p>
    <div class="assistente-campos">
        <div class="campo-ck">
            <label for="ass-unidades">Número de unidades</label>
            <input type="number" id="ass-unidades" min="1" max="100000" inputmode="numeric" placeholder="Ex.: 80">
        </div>
        <div class="campo-ck">
            <label for="ass-areas">Áreas comuns para gerenciar</label>
            <input type="number" id="ass-areas" min="1" max="1000" inputmode="numeric" placeholder="Ex.: 4">
        </div>
    </div>
    <p class="assistente-resultado" id="ass-resultado" role="status" aria-live="polite" hidden></p>
</section>

=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
<section class="assinaturas_palno">
<?php foreach ($planos as $plano):
    $destaque = !empty($plano['destaque']);
    $cardClasse = $destaque ? 'div2_plano' : 'div1_plano';
    $listaClasse = $destaque ? 'topicos_azul' : 'topicos_planos';
?>
<<<<<<< HEAD
    <div class="<?= $cardClasse ?>" data-plano="<?= e($plano['slug']) ?>" data-nome="<?= e($plano['nome']) ?>" data-max-unidades="<?= $plano['max_unidades'] === null ? '' : (int) $plano['max_unidades'] ?>" data-max-areas="<?= $plano['max_areas'] === null ? '' : (int) $plano['max_areas'] ?>">
=======
    <div class="<?= $cardClasse ?>">
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
<?php if ($destaque): ?>
        <span class="selo-popular">Mais escolhido</span>
<?php endif; ?>
        <h2><span><?= e($plano['nome']) ?></span> <br><span><?= e(moeda($plano['preco_mensal'])) ?> </span><span>/mês</span></h2>
        <p><?= e($plano['descricao']) ?></p>

        <div class="<?= $listaClasse ?>">
            <ul>
<?php foreach (itens_do_plano($plano) as $item): ?>
                <li><img src="<?= e($icone) ?>" alt="" /><?= e($item) ?></li>
<?php endforeach; ?>
            </ul>
        </div>

        <a href="confirmar_email.php?plano=<?= e(urlencode($plano['slug'])) ?>">Assinar <?= e($plano['nome']) ?></a>
    </div>
<?php endforeach; ?>
</section>

<p class="plano-rodape">Pague no PIX e ganhe <?= e((int) DESCONTO_PIX) ?>% de desconto. Tem dúvidas? Veja as <a href="faq.php">perguntas frequentes</a>.</p>

<<<<<<< HEAD
<?php
$jsExtra = ['js/plano.js'];
require __DIR__ . '/includes/footer.php';
=======
<?php require __DIR__ . '/includes/footer.php';
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
