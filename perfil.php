<?php
// Perfil do usuário: dados cadastrais, foto, senha e exclusão de conta.
// Todas as ações são POST com token CSRF e voltam para esta página (padrão "post-redirect-get").
require_once __DIR__ . '/includes/perfil.php';
$usuario   = require_login();
$idUsuario = (int) $usuario['id'];
$migrado   = perfil_migrado();                       // false = migracao_v3.sql ainda não foi rodada
$perfil    = perfil_buscar($idUsuario);
$vinculo   = perfil_unidade_vinculada($perfil['id_unid']);

$dados = [
    'nome'     => (string) $perfil['nome'],
    'email'    => (string) $perfil['email'],
    'telefone' => perfil_fmt_telefone($perfil['telefone']),
    'bloco'    => (string) ($perfil['unidade_bloco'] ?? ''),
    'numero'   => (string) ($perfil['unidade_numero'] ?? ''),
];
$erros    = [];
$acaoErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');

    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // O servidor descartou o envio por exceder post_max_size (foto muito grande)
        $acaoErro = 'foto';
        $erros['foto'] = 'A imagem é grande demais para o servidor. Use um arquivo de até 2 MB.';

    } elseif (!csrf_ok()) {
        $acaoErro = 'geral';
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';

    } elseif ($acao === 'dados') {
        $acaoErro = 'dados';
        $dados['nome']  = trim((string) ($_POST['nome'] ?? ''));
        $dados['email'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($migrado) {
            $dados['telefone'] = trim((string) ($_POST['telefone'] ?? ''));
            if (!$vinculo) {
                $dados['bloco']  = trim((string) ($_POST['bloco'] ?? ''));
                $dados['numero'] = trim((string) ($_POST['numero'] ?? ''));
            }
        }

        if ($m = validar_nome($dados['nome']))   { $erros['nome']  = $m; }
        if ($m = validar_email($dados['email'])) { $erros['email'] = $m; }

        $tel = so_digitos($dados['telefone']);
        if ($migrado && $tel !== '' && (strlen($tel) < 10 || strlen($tel) > 11)) {
            $erros['telefone'] = 'Informe o telefone com DDD.';
        }
        if ($migrado && !$vinculo) {
            $padraoUnidade = '/^[\p{L}\p{N}\-\/ ]{1,20}$/u';
            if ($dados['bloco'] !== '' && !preg_match($padraoUnidade, $dados['bloco'])) {
                $erros['bloco'] = 'Use até 20 letras ou números.';
            }
            if ($dados['numero'] !== '' && !preg_match($padraoUnidade, $dados['numero'])) {
                $erros['numero'] = 'Use até 20 letras ou números.';
            }
        }

        // Trocar o e-mail (que é o login) exige a senha atual
        $mudouEmail = !isset($erros['email']) && $dados['email'] !== mb_strtolower((string) $perfil['email']);
        if (!$erros && $mudouEmail) {
            $m = perfil_confirmar_senha($idUsuario, (string) $perfil['email'], (string) ($_POST['senha_email'] ?? ''));
            if ($m !== null) {
                $erros['senha_email'] = $m;
            }
        }

        if (!$erros) {
            $sets = ['nome = ?', 'email = ?'];
            $vals = [$dados['nome'], $dados['email']];
            if ($migrado) {
                $sets[] = 'telefone = ?';
                $vals[] = $tel !== '' ? $tel : null;
                if (!$vinculo) {
                    $sets[] = 'unidade_bloco = ?';
                    $vals[] = $dados['bloco'] !== '' ? $dados['bloco'] : null;
                    $sets[] = 'unidade_numero = ?';
                    $vals[] = $dados['numero'] !== '' ? $dados['numero'] : null;
                }
            }
            $vals[] = $idUsuario;
            try {
                db()->prepare('UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
                $_SESSION['usuario_nome'] = $dados['nome'];
                flash_set('sucesso', 'Dados atualizados com sucesso.');
                redirect('perfil.php');
            } catch (PDOException $falha) {
                if ($falha->getCode() === '23000') {      // e-mail já usado por outra conta (chave UNIQUE)
                    $erros['email'] = 'Este e-mail já está em uso por outra conta.';
                } else {
                    error_log('perfil/dados: ' . $falha->getMessage());
                    $erros['geral'] = 'Não foi possível salvar agora. Tente novamente em instantes.';
                }
            }
        }

    } elseif ($acao === 'foto' && $migrado) {
        $acaoErro = 'foto';
        [$novaFoto, $msgFoto] = foto_processar_upload($_FILES['foto'] ?? [], $idUsuario);
        if ($msgFoto !== null) {
            $erros['foto'] = $msgFoto;
        } else {
            try {
                db()->prepare('UPDATE usuarios SET foto_perfil = ? WHERE id = ?')->execute([$novaFoto, $idUsuario]);
                foto_remover($perfil['foto_perfil']);        // apaga a foto anterior
                $_SESSION['usuario_foto'] = $novaFoto;
                flash_set('sucesso', 'Foto de perfil atualizada.');
                redirect('perfil.php');
            } catch (Throwable $falha) {
                foto_remover($novaFoto);
                error_log('perfil/foto: ' . $falha->getMessage());
                $erros['foto'] = 'Não foi possível salvar a foto agora. Tente novamente.';
            }
        }

    } elseif ($acao === 'foto_remover' && $migrado) {
        $acaoErro = 'foto';
        try {
            db()->prepare('UPDATE usuarios SET foto_perfil = NULL WHERE id = ?')->execute([$idUsuario]);
            foto_remover($perfil['foto_perfil']);
            $_SESSION['usuario_foto'] = '';
            flash_set('info', 'Foto de perfil removida.');
            redirect('perfil.php');
        } catch (Throwable $falha) {
            error_log('perfil/foto_remover: ' . $falha->getMessage());
            $erros['foto'] = 'Não foi possível remover a foto agora.';
        }

    } elseif ($acao === 'senha') {
        $acaoErro = 'senha';
        $atual = (string) ($_POST['senha_atual'] ?? '');
        $nova  = (string) ($_POST['senha_nova'] ?? '');
        $conf  = (string) ($_POST['senha_conf'] ?? '');

        if (($m = perfil_confirmar_senha($idUsuario, (string) $perfil['email'], $atual)) !== null) {
            $erros['senha_atual'] = $m;
        } elseif ($m = validar_senha($nova)) {
            $erros['senha_nova'] = $m;
        } elseif ($nova !== $conf) {
            $erros['senha_conf'] = 'As senhas não conferem.';
        } elseif ($nova === $atual) {
            $erros['senha_nova'] = 'A nova senha deve ser diferente da atual.';
        } else {
            db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')
                ->execute([password_hash($nova, PASSWORD_DEFAULT), $idUsuario]);
            db()->prepare('UPDATE password_resets SET usado_em = NOW() WHERE id_usuario = ? AND usado_em IS NULL')
                ->execute([$idUsuario]);                      // links antigos de redefinição deixam de valer
            session_regenerate_id(true);
            flash_set('sucesso', 'Senha alterada com sucesso.');
            redirect('perfil.php');
        }

    } elseif ($acao === 'excluir') {
        $acaoErro = 'excluir';
        $confirmacao = mb_strtoupper(trim((string) ($_POST['confirmacao'] ?? '')), 'UTF-8');
        if ($confirmacao !== 'EXCLUIR') {
            $erros['excluir'] = 'Digite EXCLUIR para confirmar.';
        } elseif (($m = perfil_confirmar_senha($idUsuario, (string) $perfil['email'], (string) ($_POST['senha_excluir'] ?? ''))) !== null) {
            $erros['excluir'] = $m;
        } elseif (($m = perfil_excluir_conta($usuario)) !== null) {
            $erros['excluir'] = $m;
        } else {
            encerrar_sessao();
            session_start();
            flash_set('sucesso', 'Sua conta e os dados associados foram excluídos. Esperamos ver você de novo!');
            redirect('index.php');
        }
    }
}

// Resumo da assinatura (mesma consulta do painel; tolera migração pendente)
$assinatura = null;
try {
    $q = db()->prepare(
        'SELECT a.status, a.ciclo, a.fim, p.nome AS plano
           FROM assinaturas a
           JOIN clientes c ON c.id = a.id_cliente
           JOIN planos p ON p.id = a.id_plano
          WHERE c.id_usuario = ?
          ORDER BY a.id DESC LIMIT 1'
    );
    $q->execute([$idUsuario]);
    $assinatura = $q->fetch() ?: null;
} catch (Throwable $falha) {
    error_log('perfil/assinatura: ' . $falha->getMessage());
}

$titulo = 'Meu perfil';
require __DIR__ . '/includes/header.php';

$fotoUrl    = foto_url($perfil['foto_perfil']);
$tipoRotulo = ['Morador' => 'Morador', 'Sindico' => 'Síndico', 'Admin' => 'Administrador'][$perfil['tipo']] ?? (string) $perfil['tipo'];
$desde      = $perfil['criado_em'] ? date('d/m/Y', strtotime((string) $perfil['criado_em'])) : null;
$rotulosAss = ['ativa' => 'Ativa', 'pendente' => 'Aguardando pagamento', 'cancelada' => 'Cancelada', 'expirada' => 'Expirada'];
$msgErro    = fn(string $campo): string => isset($erros[$campo]) ? '<small class="campo-erro">' . e($erros[$campo]) . '</small>' : '';
?>

<section class="pagina-interna perfil">
    <header class="pagina-topo perfil-topo">
        <?= avatar_html((string) $perfil['nome'], $fotoUrl, 'avatar-xl') ?>
        <div class="perfil-topo-info">
            <h1>Meu <span>perfil</span></h1>
            <p><?= e($perfil['nome']) ?> · <?= e($perfil['email']) ?></p>
            <p class="perfil-selos">
                <span class="selo selo-perfil"><?= e($tipoRotulo) ?></span>
<?php if ($desde): ?>
                <span>Membro desde <?= e($desde) ?></span>
<?php endif; ?>
            </p>
        </div>
    </header>

<?php if (!$migrado): ?>
    <div class="alerta alerta-info">Para liberar foto, telefone e unidade, rode <code>database/migracao_v3.sql</code> no phpMyAdmin. Enquanto isso você já pode editar nome, e-mail e senha.</div>
<?php endif; ?>
<?php if (!empty($erros['geral'])): ?>
    <div class="alerta alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
<?php endif; ?>

    <div class="perfil-grid">
        <aside class="perfil-lateral">
<?php if ($migrado): ?>
            <article class="card-painel perfil-foto-card">
                <h2>Foto de perfil</h2>
                <div class="perfil-foto-atual" id="foto-previa"><?= avatar_html((string) $perfil['nome'], $fotoUrl, 'avatar-xxl') ?></div>

                <form action="perfil.php" method="POST" enctype="multipart/form-data" id="form-foto" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="foto">
                    <input class="sr-only" type="file" id="foto-arquivo" name="foto" accept="image/jpeg,image/png,image/webp">
                    <label class="btn-contorno" for="foto-arquivo">Escolher imagem</label>
                    <p class="dica" id="foto-dica">JPG, PNG ou WebP, até 2 MB. A foto é recortada em quadrado.</p>
                    <?= $msgErro('foto') ?>
                    <button type="submit" class="btn-azul" id="foto-enviar" disabled>Salvar foto</button>
                </form>

<?php if ($fotoUrl): ?>
                <form action="perfil.php" method="POST" class="perfil-remover-foto">
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="foto_remover">
                    <button type="submit" class="btn-link">Remover foto atual</button>
                </form>
<?php endif; ?>
            </article>
<?php endif; ?>

            <article class="card-painel">
                <h2>Minha assinatura</h2>
<?php if ($assinatura): ?>
                <p class="card-destaque"><?= e($assinatura['plano']) ?></p>
                <p><span class="selo selo-<?= e($assinatura['status']) ?>"><?= e($rotulosAss[$assinatura['status']] ?? $assinatura['status']) ?></span> · ciclo <?= e($assinatura['ciclo']) ?></p>
<?php if ($assinatura['status'] === 'ativa' && $assinatura['fim']): ?>
                <p>Válida até <?= e(date('d/m/Y', strtotime((string) $assinatura['fim']))) ?></p>
<?php endif; ?>
                <a class="btn-azul" href="plano.php">Ver planos</a>
<?php else: ?>
                <p>Você ainda não contratou um plano.</p>
                <a class="btn-azul" href="plano.php">Conhecer os planos</a>
<?php endif; ?>
            </article>

            <a class="perfil-voltar" href="painel.php">&larr; Voltar para Minha conta</a>
        </aside>

        <div class="perfil-principal">
            <article class="card-painel">
                <h2>Dados pessoais</h2>
                <p class="dica">Estas são as informações do seu cadastro. Mantenha-as atualizadas para receber avisos do condomínio.</p>

                <form action="perfil.php" method="POST" id="form-dados" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="dados">
                    <div class="grid-campos">
                        <div class="campo-ck campo-largo">
                            <label for="nome">Nome completo</label>
                            <input type="text" id="nome" name="nome" value="<?= e($dados['nome']) ?>" maxlength="100" autocomplete="name" required>
                            <?= $msgErro('nome') ?>
                        </div>

                        <div class="campo-ck campo-largo">
                            <label for="email">E-mail (usado para entrar)</label>
                            <input type="email" id="email" name="email" value="<?= e($dados['email']) ?>" data-original="<?= e(mb_strtolower((string) $perfil['email'])) ?>" maxlength="100" autocomplete="email" required>
                            <?= $msgErro('email') ?>
                        </div>

                        <div class="campo-ck campo-largo" id="bloco-senha-email" <?= isset($erros['senha_email']) ? '' : 'hidden' ?>>
                            <label for="senha_email">Senha atual (necessária para trocar o e-mail)</label>
                            <input type="password" id="senha_email" name="senha_email" autocomplete="current-password">
                            <?= $msgErro('senha_email') ?>
                        </div>

<?php if ($migrado): ?>
                        <div class="campo-ck campo-largo">
                            <label for="telefone">Telefone / WhatsApp</label>
                            <input type="tel" id="telefone" name="telefone" value="<?= e($dados['telefone']) ?>" placeholder="(12) 99999-9999" inputmode="tel" autocomplete="tel" maxlength="15">
                            <?= $msgErro('telefone') ?>
                        </div>

<?php if ($vinculo): ?>
                        <div class="campo-ck campo-largo">
                            <span class="rotulo-fake">Unidade</span>
                            <p class="perfil-unidade">
                                <?= $vinculo['nome_cond'] ? e($vinculo['nome_cond']) . ' · ' : '' ?>Bloco <?= e($vinculo['bloco']) ?> · Unidade <?= e($vinculo['numero']) ?>
                            </p>
                            <p class="dica">Vinculada pela administração do condomínio. Para alterar, fale com o síndico.</p>
                        </div>
<?php else: ?>
                        <div class="campo-ck">
                            <label for="bloco">Bloco / Torre</label>
                            <input type="text" id="bloco" name="bloco" value="<?= e($dados['bloco']) ?>" placeholder="Ex.: A" maxlength="20">
                            <?= $msgErro('bloco') ?>
                        </div>
                        <div class="campo-ck">
                            <label for="numero">Apartamento / Casa</label>
                            <input type="text" id="numero" name="numero" value="<?= e($dados['numero']) ?>" placeholder="Ex.: 102" maxlength="20">
                            <?= $msgErro('numero') ?>
                        </div>
<?php endif; ?>
<?php endif; ?>
                    </div>
                    <button type="submit" class="btn-azul">Salvar alterações</button>
                </form>
            </article>

            <article class="card-painel">
                <h2>Segurança</h2>
                <p class="dica">Use pelo menos 8 caracteres, misturando letras e números.</p>
                <form action="perfil.php" method="POST" id="form-senha" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="senha">
                    <div class="grid-campos">
                        <div class="campo-ck campo-largo">
                            <label for="senha_atual">Senha atual</label>
                            <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
                            <?= $msgErro('senha_atual') ?>
                        </div>
                        <div class="campo-ck">
                            <label for="senha_nova">Nova senha</label>
                            <input type="password" id="senha_nova" name="senha_nova" autocomplete="new-password" minlength="8" maxlength="72" required>
                            <?= $msgErro('senha_nova') ?>
                        </div>
                        <div class="campo-ck">
                            <label for="senha_conf">Confirmar nova senha</label>
                            <input type="password" id="senha_conf" name="senha_conf" autocomplete="new-password" required>
                            <?= $msgErro('senha_conf') ?>
                        </div>
                    </div>
                    <button type="submit" class="btn-azul">Alterar senha</button>
                </form>
            </article>

            <article class="card-painel card-perigo">
                <h2>Excluir conta</h2>
                <p>Ao excluir sua conta, apagamos seus dados cadastrais, foto, assinaturas, pagamentos, reservas e comunicados vinculados a ela. <strong>Essa ação é permanente e não pode ser desfeita.</strong></p>
                <button type="button" class="btn-perigo" data-abrir-modal="modal-excluir">Excluir minha conta</button>
            </article>
        </div>
    </div>
</section>

<dialog class="modal" id="modal-excluir" aria-labelledby="modal-excluir-titulo" <?= $acaoErro === 'excluir' ? 'data-abrir="1"' : '' ?>>
    <form action="perfil.php" method="POST" class="modal-corpo" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="excluir">
        <h2 id="modal-excluir-titulo">Excluir conta definitivamente?</h2>
        <p>Isso vai apagar para sempre:</p>
        <ul class="modal-lista">
            <li>seus dados cadastrais e a foto de perfil;</li>
            <li>assinaturas e histórico de pagamentos;</li>
            <li>reservas e comunicados ligados à sua conta.</li>
        </ul>
<?php if (!empty($erros['excluir'])): ?>
        <div class="alerta alerta-erro" role="alert"><?= e($erros['excluir']) ?></div>
<?php endif; ?>
        <div class="campo-ck">
            <label for="senha_excluir">Sua senha</label>
            <input type="password" id="senha_excluir" name="senha_excluir" autocomplete="current-password" required>
        </div>
        <div class="campo-ck">
            <label for="confirmacao">Digite <strong>EXCLUIR</strong> para confirmar</label>
            <input type="text" id="confirmacao" name="confirmacao" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
        </div>
        <div class="modal-acoes">
            <button type="button" class="btn-contorno" data-fechar-modal>Cancelar</button>
            <button type="submit" class="btn-perigo" id="btn-confirmar-excluir" disabled>Excluir minha conta</button>
        </div>
    </form>
</dialog>

<?php
$jsExtra = ['js/mascaras.js', 'js/perfil.js'];
require __DIR__ . '/includes/footer.php';
