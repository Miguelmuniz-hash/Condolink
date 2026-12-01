<?php
// Gestão de condomínios (somente role Admin): cadastro, dados gerais e síndico responsável.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/admin_menu.php';
$admin = require_admin();

$temSindico = admin_tem_coluna('condominios', 'id_sindico');   // criada por database/migracao_v5.sql

$erros = [];
$novo  = ['nome' => '', 'endereco' => '', 'id_sindico' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');

    if (!csrf_ok()) {
        flash_set('erro', 'Sessão expirada. Tente novamente.');
        redirect('admin_condominios.php');
    }

    /** Valida o síndico escolhido: 0 (nenhum), um usuário com perfil Sindico ou o que já está vinculado. */
    $sindicoValido = function (int $idSindico, int $idAtual): bool {
        if ($idSindico === 0 || $idSindico === $idAtual) {
            return true;
        }
        $q = db()->prepare("SELECT COUNT(*) FROM usuarios WHERE id = ? AND tipo = 'Sindico' AND sts <> 'Excluido'");
        $q->execute([$idSindico]);
        return (int) $q->fetchColumn() > 0;
    };

    if ($acao === 'salvar') {
        $id       = (int) ($_POST['id'] ?? 0);
        $nome     = trim((string) ($_POST['nome'] ?? ''));
        $endereco = trim((string) ($_POST['endereco'] ?? ''));
        $idSind   = (int) ($_POST['id_sindico'] ?? 0);

        $q = db()->prepare('SELECT ' . ($temSindico ? 'id_sindico' : '0') . ' FROM condominios WHERE id_cond = ?');
        $q->execute([$id]);
        $atual = $q->fetchColumn();

        if ($atual === false) {
            flash_set('erro', 'Condomínio não encontrado.');
        } elseif (mb_strlen($nome, 'UTF-8') < 3 || mb_strlen($nome, 'UTF-8') > 100) {
            flash_set('erro', 'O nome do condomínio deve ter de 3 a 100 caracteres.');
        } elseif (mb_strlen($endereco, 'UTF-8') < 3 || mb_strlen($endereco, 'UTF-8') > 255) {
            flash_set('erro', 'O endereço deve ter de 3 a 255 caracteres.');
        } elseif ($temSindico && !$sindicoValido($idSind, (int) $atual)) {
            flash_set('erro', 'O síndico escolhido não é válido.');
        } else {
            if ($temSindico) {
                db()->prepare('UPDATE condominios SET nome_cond = ?, endereco = ?, id_sindico = ? WHERE id_cond = ?')
                    ->execute([$nome, $endereco, $idSind > 0 ? $idSind : null, $id]);
            } else {
                db()->prepare('UPDATE condominios SET nome_cond = ?, endereco = ? WHERE id_cond = ?')
                    ->execute([$nome, $endereco, $id]);
            }
            flash_set('sucesso', 'Condomínio "' . $nome . '" atualizado.');
        }
        redirect('admin_condominios.php');
    }

    if ($acao === 'criar') {
        $novo['nome']       = trim((string) ($_POST['nome'] ?? ''));
        $novo['endereco']   = trim((string) ($_POST['endereco'] ?? ''));
        $novo['id_sindico'] = (int) ($_POST['id_sindico'] ?? 0);

        if (mb_strlen($novo['nome'], 'UTF-8') < 3 || mb_strlen($novo['nome'], 'UTF-8') > 100) {
            $erros['nome'] = 'Informe o nome do condomínio (3 a 100 caracteres).';
        }
        if (mb_strlen($novo['endereco'], 'UTF-8') < 3 || mb_strlen($novo['endereco'], 'UTF-8') > 255) {
            $erros['endereco'] = 'Informe o endereço (3 a 255 caracteres).';
        }
        if ($temSindico && !$sindicoValido($novo['id_sindico'], 0)) {
            $erros['id_sindico'] = 'O síndico escolhido não é válido.';
        }
        if (!$erros) {
            $dup = db()->prepare('SELECT COUNT(*) FROM condominios WHERE nome_cond = ?');
            $dup->execute([$novo['nome']]);
            if ((int) $dup->fetchColumn() > 0) {
                $erros['nome'] = 'Já existe um condomínio com esse nome.';
            }
        }
        if (!$erros) {
            try {
                if ($temSindico) {
                    db()->prepare('INSERT INTO condominios (nome_cond, endereco, id_sindico) VALUES (?, ?, ?)')
                        ->execute([$novo['nome'], $novo['endereco'], $novo['id_sindico'] > 0 ? $novo['id_sindico'] : null]);
                } else {
                    db()->prepare('INSERT INTO condominios (nome_cond, endereco) VALUES (?, ?)')
                        ->execute([$novo['nome'], $novo['endereco']]);
                }
                flash_set('sucesso', 'Condomínio "' . $novo['nome'] . '" cadastrado.');
                redirect('admin_condominios.php');
            } catch (PDOException $erro) {
                error_log('admin_condominios: ' . $erro->getMessage());
                $erros['geral'] = 'Não foi possível cadastrar o condomínio agora. Tente novamente.';
            }
        }
    }
}

// Síndicos disponíveis para escolha (inclui o já vinculado, mesmo que tenha sido desativado ou mudado de perfil)
$sindicos = [];
if ($temSindico) {
    $sindicos = db()->query(
        "SELECT id, nome, tipo, sts FROM usuarios
          WHERE (tipo = 'Sindico' AND sts <> 'Excluido')
             OR id IN (SELECT id_sindico FROM condominios WHERE id_sindico IS NOT NULL)
          ORDER BY nome"
    )->fetchAll();
}

$colSindico = $temSindico ? ', c.id_sindico' : '';
$condominios = db()->query(
    "SELECT c.id_cond, c.nome_cond, c.endereco $colSindico,
            (SELECT COUNT(*) FROM unidades u WHERE u.id_cond = c.id_cond) AS unidades,
            (SELECT COUNT(*) FROM areas_comuns a WHERE a.id_cond = c.id_cond) AS areas
       FROM condominios c
      ORDER BY c.nome_cond"
)->fetchAll();

/** Rótulo de um síndico na lista de escolha. */
function rotulo_sindico(array $s): string
{
    $extra = [];
    if ($s['tipo'] !== 'Sindico') {
        $extra[] = 'perfil ' . $s['tipo'];
    }
    if ($s['sts'] !== 'Ativo') {
        $extra[] = mb_strtolower($s['sts'], 'UTF-8');
    }
    return $s['nome'] . ($extra ? ' (' . implode(', ', $extra) . ')' : '');
}

$titulo = 'Condomínios (admin)';
$cssExtra = ['admin.css'];
require __DIR__ . '/includes/header.php';
?>

<section class="pagina-interna pagina-larga">
    <header class="pagina-topo">
        <h1>Condomínios e <span>síndicos</span></h1>
        <p>Cadastre condomínios e defina o síndico responsável por cada um. <a href="admin.php">Voltar ao painel</a></p>
    </header>

    <?php admin_atalhos('admin_condominios.php'); ?>

<?php if (!$temSindico): ?>
    <div class="alerta alerta-info">Para vincular um síndico a cada condomínio, rode o script <code>database/migracao_v5.sql</code> no phpMyAdmin. Enquanto isso, só nome e endereço podem ser editados.</div>
<?php endif; ?>

    <div class="card-painel">
        <h2>Condomínios cadastrados (<?= count($condominios) ?>)</h2>
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Nome</th><th>Endereço</th><?php if ($temSindico): ?><th>Síndico</th><?php endif; ?><th>Unidades</th><th>Áreas</th><th>Ação</th></tr></thead>
                <tbody>
<?php foreach ($condominios as $c): $fid = 'fc' . (int) $c['id_cond']; ?>
                    <tr>
                        <td data-label="Nome">
                            <form method="POST" action="admin_condominios.php" id="<?= $fid ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="acao" value="salvar">
                                <input type="hidden" name="id" value="<?= (int) $c['id_cond'] ?>">
                            </form>
                            <input type="text" class="campo-medio" name="nome" form="<?= $fid ?>" maxlength="100" value="<?= e($c['nome_cond']) ?>" aria-label="Nome do condomínio">
                        </td>
                        <td data-label="Endereço"><input type="text" class="campo-medio" name="endereco" form="<?= $fid ?>" maxlength="255" value="<?= e($c['endereco']) ?>" aria-label="Endereço de <?= e($c['nome_cond']) ?>"></td>
<?php if ($temSindico): ?>
                        <td data-label="Síndico">
                            <select name="id_sindico" form="<?= $fid ?>" aria-label="Síndico de <?= e($c['nome_cond']) ?>">
                                <option value="0">Sem síndico</option>
<?php foreach ($sindicos as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (int) $c['id_sindico'] === (int) $s['id'] ? 'selected' : '' ?>><?= e(rotulo_sindico($s)) ?></option>
<?php endforeach; ?>
                            </select>
                        </td>
<?php endif; ?>
                        <td data-label="Unidades"><?= (int) $c['unidades'] ?></td>
                        <td data-label="Áreas"><?= (int) $c['areas'] ?></td>
                        <td data-label="Ação"><button type="submit" form="<?= $fid ?>" class="btn-azul btn-pequeno">Salvar</button></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$condominios): ?>
                    <tr><td colspan="<?= $temSindico ? 6 : 5 ?>">Nenhum condomínio cadastrado ainda.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
<?php if ($temSindico && !$sindicos): ?>
        <p class="admin-nota">Ainda não há síndicos. Cadastre um em <a href="admin_usuarios.php#novo-sindico">Usuários e síndicos</a>.</p>
<?php endif; ?>
    </div>

    <div class="card-painel">
        <h2>Cadastrar novo condomínio</h2>
<?php if (!empty($erros['geral'])): ?>
        <div class="alerta alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
<?php endif; ?>
        <form method="POST" action="admin_condominios.php" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="criar">
            <div class="admin-form-grid">
                <div class="campo-ck">
                    <label for="nc-nome">Nome do condomínio</label>
                    <input type="text" id="nc-nome" name="nome" maxlength="100" value="<?= e($novo['nome']) ?>" required>
<?php if (!empty($erros['nome'])): ?><p class="campo-erro"><?= e($erros['nome']) ?></p><?php endif; ?>
                </div>
                <div class="campo-ck">
                    <label for="nc-end">Endereço</label>
                    <input type="text" id="nc-end" name="endereco" maxlength="255" value="<?= e($novo['endereco']) ?>" required>
<?php if (!empty($erros['endereco'])): ?><p class="campo-erro"><?= e($erros['endereco']) ?></p><?php endif; ?>
                </div>
<?php if ($temSindico): ?>
                <div class="campo-ck">
                    <label for="nc-sind">Síndico (opcional)</label>
                    <select id="nc-sind" name="id_sindico">
                        <option value="0">Sem síndico</option>
<?php foreach ($sindicos as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (int) $novo['id_sindico'] === (int) $s['id'] ? 'selected' : '' ?>><?= e(rotulo_sindico($s)) ?></option>
<?php endforeach; ?>
                    </select>
<?php if (!empty($erros['id_sindico'])): ?><p class="campo-erro"><?= e($erros['id_sindico']) ?></p><?php endif; ?>
                </div>
<?php endif; ?>
            </div>
            <div class="admin-form-acoes"><button type="submit" class="btn-azul">Cadastrar condomínio</button></div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php';
