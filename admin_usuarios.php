<?php
// Gestão de usuários e síndicos (somente role Admin): busca, filtro por perfil, paginação,
// alteração de perfil/status e cadastro de novos síndicos.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin_menu.php';
$admin = require_admin();

const TIPOS   = ['Morador', 'Sindico', 'Admin'];
const STATUS  = ['Ativo', 'Inativo', 'Pendente', 'Excluido'];
const POR_PAG = 15;

$busca  = trim((string) ($_GET['q'] ?? ''));
$pagina = max(1, (int) ($_GET['p'] ?? 1));
$filtro = (string) ($_GET['tipo'] ?? '');
if (!in_array($filtro, TIPOS, true)) {
    $filtro = '';
}

$temSindico   = admin_tem_coluna('condominios', 'id_sindico');   // criada por database/migracao_v5.sql
$temTelefone  = admin_tem_coluna('usuarios', 'telefone');        // criada por database/migracao_v3.sql

$erros = [];
$novo  = ['nome' => '', 'email' => '', 'telefone' => '', 'id_cond' => 0];

/* ---------- Alterar perfil / status de um usuário ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') !== 'criar_sindico') {
    $idAlvo = (int) ($_POST['id'] ?? 0);
    $tipo   = (string) ($_POST['tipo'] ?? '');
    $sts    = (string) ($_POST['sts'] ?? '');
    $volta  = 'admin_usuarios.php?' . http_build_query(['q' => $busca, 'tipo' => $filtro, 'p' => $pagina]);

    if (!csrf_ok()) {
        flash_set('erro', 'Sessão expirada. Tente novamente.');
    } elseif ($idAlvo === (int) $admin['id']) {
        flash_set('erro', 'Você não pode alterar a sua própria conta por aqui.');
    } elseif (!in_array($tipo, TIPOS, true) || !in_array($sts, STATUS, true)) {
        flash_set('erro', 'Valores inválidos.');
    } else {
        $q = db()->prepare('SELECT tipo FROM usuarios WHERE id = ?');
        $q->execute([$idAlvo]);
        $atual = $q->fetchColumn();
        $admins = (int) db()->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'Admin' AND sts = 'Ativo'")->fetchColumn();

        if ($atual === false) {
            flash_set('erro', 'Usuário não encontrado.');
        } elseif ($atual === 'Admin' && ($tipo !== 'Admin' || $sts !== 'Ativo') && $admins <= 1) {
            flash_set('erro', 'É preciso manter pelo menos um administrador ativo.');
        } else {
            db()->prepare('UPDATE usuarios SET tipo = ?, sts = ? WHERE id = ?')->execute([$tipo, $sts, $idAlvo]);
            flash_set('sucesso', 'Usuário atualizado.');
        }
    }
    redirect($volta);
}

/* ---------- Cadastrar novo síndico ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'criar_sindico') {
    $novo['nome']     = trim((string) ($_POST['nome'] ?? ''));
    $novo['email']    = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $novo['telefone'] = so_digitos((string) ($_POST['telefone'] ?? ''));
    $novo['id_cond']  = (int) ($_POST['id_cond'] ?? 0);
    $senha     = (string) ($_POST['senha'] ?? '');
    $confirmar = (string) ($_POST['senha2'] ?? '');

    if (!csrf_ok()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    }
    if ($msg = validar_nome($novo['nome']))   { $erros['nome']  = $msg; }
    if ($msg = validar_email($novo['email'])) { $erros['email'] = $msg; }
    if ($msg = validar_senha($senha))         { $erros['senha'] = $msg; }
    if ($senha !== $confirmar)                { $erros['senha2'] = 'As senhas não conferem.'; }
    if ($temTelefone && $novo['telefone'] !== '' && !in_array(strlen($novo['telefone']), [10, 11], true)) {
        $erros['telefone'] = 'Informe o telefone com DDD (10 ou 11 dígitos) ou deixe em branco.';
    }
    if ($temSindico && $novo['id_cond'] > 0) {
        $existe = db()->prepare('SELECT COUNT(*) FROM condominios WHERE id_cond = ?');
        $existe->execute([$novo['id_cond']]);
        if ((int) $existe->fetchColumn() === 0) {
            $erros['id_cond'] = 'Condomínio não encontrado.';
        }
    }

    if (!$erros) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            if ($temTelefone) {
                $pdo->prepare(
                    "INSERT INTO usuarios (id_unid, nome, email, senha_hash, tipo, sts, telefone)
                     VALUES (NULL, ?, ?, ?, 'Sindico', 'Ativo', ?)"
                )->execute([$novo['nome'], $novo['email'], $hash, $novo['telefone'] !== '' ? $novo['telefone'] : null]);
            } else {
                $pdo->prepare(
                    "INSERT INTO usuarios (id_unid, nome, email, senha_hash, tipo, sts)
                     VALUES (NULL, ?, ?, ?, 'Sindico', 'Ativo')"
                )->execute([$novo['nome'], $novo['email'], $hash]);
            }
            $idNovo = (int) $pdo->lastInsertId();
            if ($temSindico && $novo['id_cond'] > 0) {
                $pdo->prepare('UPDATE condominios SET id_sindico = ? WHERE id_cond = ?')->execute([$idNovo, $novo['id_cond']]);
            }
            $pdo->commit();
            flash_set('sucesso', 'Síndico "' . $novo['nome'] . '" cadastrado. Informe a ele o e-mail e a senha provisória.');
            redirect('admin_usuarios.php?tipo=Sindico');
        } catch (PDOException $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($erro->getCode() === '23000') {      // e-mail duplicado (chave UNIQUE)
                $erros['email'] = 'Este e-mail já está cadastrado. Para torná-lo síndico, altere o perfil na lista abaixo.';
            } else {
                error_log('admin_usuarios/criar_sindico: ' . $erro->getMessage());
                $erros['geral'] = 'Não foi possível cadastrar o síndico agora. Tente novamente.';
            }
        }
    }
}

$condominios = [];
if ($temSindico) {
    $condominios = db()->query('SELECT id_cond, nome_cond FROM condominios ORDER BY nome_cond')->fetchAll();
}

/* ---------- Listagem ---------- */
$condicoes = [];
$params = [];
if ($busca !== '') {
    $condicoes[] = '(nome LIKE ? OR email LIKE ?)';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $busca) . '%';
    $params = [$like, $like];
}
if ($filtro !== '') {
    $condicoes[] = 'tipo = ?';
    $params[] = $filtro;
}
$where = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

$q = db()->prepare("SELECT COUNT(*) FROM usuarios $where");
$q->execute($params);
$total = (int) $q->fetchColumn();
$paginas = max(1, (int) ceil($total / POR_PAG));
$pagina = min($pagina, $paginas);

$q = db()->prepare("SELECT id, nome, email, tipo, sts, criado_em FROM usuarios $where ORDER BY id DESC LIMIT " . POR_PAG . ' OFFSET ' . (($pagina - 1) * POR_PAG));
$q->execute($params);
$usuarios = $q->fetchAll();

$contagem = ['' => 0, 'Morador' => 0, 'Sindico' => 0, 'Admin' => 0];
foreach (db()->query("SELECT tipo, COUNT(*) AS n FROM usuarios WHERE sts <> 'Excluido' GROUP BY tipo")->fetchAll() as $linha) {
    $contagem[$linha['tipo']] = (int) $linha['n'];
    $contagem[''] += (int) $linha['n'];
}
$rotulosTipo = ['' => 'Todos', 'Morador' => 'Moradores', 'Sindico' => 'Síndicos', 'Admin' => 'Administradores'];

$titulo = 'Usuários';
$cssExtra = ['admin.css'];
require __DIR__ . '/includes/header.php';
?>

<section class="pagina-interna pagina-larga">
    <header class="pagina-topo">
        <h1>Gerenciar <span>usuários</span></h1>
        <p><?= $total ?> usuário(s) encontrado(s). <a href="admin.php">Voltar ao painel</a></p>
    </header>

    <?php admin_atalhos('admin_usuarios.php'); ?>

    <div class="card-painel" id="novo-sindico">
        <h2>Cadastrar novo síndico</h2>
        <p class="dica">Cria a conta já ativa, com a senha provisória que você definir. O síndico pode trocá-la depois em <em>Meu perfil</em>.</p>
<?php if (!empty($erros['geral'])): ?>
        <div class="alerta alerta-erro" role="alert"><?= e($erros['geral']) ?></div>
<?php endif; ?>
        <form method="POST" action="admin_usuarios.php#novo-sindico" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="criar_sindico">
            <div class="admin-form-grid">
                <div class="campo-ck">
                    <label for="ns-nome">Nome completo</label>
                    <input type="text" id="ns-nome" name="nome" maxlength="100" autocomplete="off" value="<?= e($novo['nome']) ?>" required>
<?php if (!empty($erros['nome'])): ?><p class="campo-erro"><?= e($erros['nome']) ?></p><?php endif; ?>
                </div>
                <div class="campo-ck">
                    <label for="ns-email">E-mail</label>
                    <input type="email" id="ns-email" name="email" maxlength="100" autocomplete="off" value="<?= e($novo['email']) ?>" required>
<?php if (!empty($erros['email'])): ?><p class="campo-erro"><?= e($erros['email']) ?></p><?php endif; ?>
                </div>
<?php if ($temTelefone): ?>
                <div class="campo-ck">
                    <label for="ns-tel">Telefone (opcional)</label>
                    <input type="text" id="ns-tel" name="telefone" inputmode="tel" maxlength="20" autocomplete="off" value="<?= e($novo['telefone']) ?>" placeholder="DDD + número">
<?php if (!empty($erros['telefone'])): ?><p class="campo-erro"><?= e($erros['telefone']) ?></p><?php endif; ?>
                </div>
<?php endif; ?>
<?php if ($temSindico): ?>
                <div class="campo-ck">
                    <label for="ns-cond">Condomínio (opcional)</label>
                    <select id="ns-cond" name="id_cond">
                        <option value="0">Definir depois</option>
<?php foreach ($condominios as $c): ?>
                        <option value="<?= (int) $c['id_cond'] ?>" <?= (int) $novo['id_cond'] === (int) $c['id_cond'] ? 'selected' : '' ?>><?= e($c['nome_cond']) ?></option>
<?php endforeach; ?>
                    </select>
<?php if (!empty($erros['id_cond'])): ?><p class="campo-erro"><?= e($erros['id_cond']) ?></p><?php endif; ?>
                </div>
<?php endif; ?>
                <div class="campo-ck">
                    <label for="ns-senha">Senha provisória</label>
                    <input type="password" id="ns-senha" name="senha" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Mínimo 8, com letras e números" required>
<?php if (!empty($erros['senha'])): ?><p class="campo-erro"><?= e($erros['senha']) ?></p><?php endif; ?>
                </div>
                <div class="campo-ck">
                    <label for="ns-senha2">Confirmar senha</label>
                    <input type="password" id="ns-senha2" name="senha2" minlength="8" maxlength="72" autocomplete="new-password" required>
<?php if (!empty($erros['senha2'])): ?><p class="campo-erro"><?= e($erros['senha2']) ?></p><?php endif; ?>
                </div>
            </div>
            <div class="admin-form-acoes"><button type="submit" class="btn-azul">Cadastrar síndico</button></div>
<?php if (!$temSindico): ?>
            <p class="admin-nota">Para escolher o condomínio já no cadastro, rode <code>database/migracao_v5.sql</code> no phpMyAdmin.</p>
<?php endif; ?>
        </form>
    </div>

    <nav class="filtro-tipos" aria-label="Filtrar por perfil">
<?php foreach ($rotulosTipo as $valor => $rotulo): ?>
        <a href="?<?= e(http_build_query(array_filter(['q' => $busca, 'tipo' => $valor], fn($v) => $v !== ''))) ?>" class="<?= $filtro === $valor ? 'ativo' : '' ?>"<?= $filtro === $valor ? ' aria-current="true"' : '' ?>><?= e($rotulo) ?> (<?= (int) $contagem[$valor] ?>)</a>
<?php endforeach; ?>
    </nav>

    <form class="busca-admin" method="GET" action="admin_usuarios.php">
<?php if ($filtro !== ''): ?>
        <input type="hidden" name="tipo" value="<?= e($filtro) ?>">
<?php endif; ?>
        <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por nome ou e-mail" aria-label="Buscar usuários">
        <button type="submit" class="btn-azul">Buscar</button>
    </form>

    <div class="card-painel">
        <div class="tabela-wrap">
            <table class="tabela tabela-resp">
                <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Status</th><th>Ação</th></tr></thead>
                <tbody>
<?php foreach ($usuarios as $u): $proprio = (int) $u['id'] === (int) $admin['id']; ?>
                    <tr>
                        <td data-label="Nome">
                            <form method="POST" action="admin_usuarios.php?<?= e(http_build_query(['q' => $busca, 'tipo' => $filtro, 'p' => $pagina])) ?>" id="f<?= (int) $u['id'] ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            </form>
                            <?= e($u['nome']) ?><?= $proprio ? ' <em>(você)</em>' : '' ?>
                        </td>
                        <td data-label="E-mail"><?= e($u['email']) ?></td>
                        <td data-label="Perfil">
                            <select name="tipo" form="f<?= (int) $u['id'] ?>" <?= $proprio ? 'disabled' : '' ?> aria-label="Perfil de <?= e($u['nome']) ?>">
<?php foreach (TIPOS as $t): ?>
                                <option value="<?= e($t) ?>" <?= $u['tipo'] === $t ? 'selected' : '' ?>><?= e($t === 'Sindico' ? 'Síndico' : $t) ?></option>
<?php endforeach; ?>
                            </select>
                        </td>
                        <td data-label="Status">
                            <select name="sts" form="f<?= (int) $u['id'] ?>" <?= $proprio ? 'disabled' : '' ?> aria-label="Status de <?= e($u['nome']) ?>">
<?php foreach (STATUS as $s): ?>
                                <option value="<?= e($s) ?>" <?= $u['sts'] === $s ? 'selected' : '' ?>><?= e($s === 'Excluido' ? 'Excluído' : $s) ?></option>
<?php endforeach; ?>
                            </select>
                        </td>
                        <td data-label="Ação"><button type="submit" form="f<?= (int) $u['id'] ?>" class="btn-azul btn-pequeno" <?= $proprio ? 'disabled' : '' ?>>Salvar</button></td>
                    </tr>
<?php endforeach; ?>
<?php if (!$usuarios): ?>
                    <tr><td colspan="5">Nenhum usuário encontrado.</td></tr>
<?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php if ($paginas > 1): ?>
    <nav class="paginacao" aria-label="Paginação">
<?php if ($pagina > 1): ?><a href="?<?= e(http_build_query(['q' => $busca, 'tipo' => $filtro, 'p' => $pagina - 1])) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
<?php if ($pagina < $paginas): ?><a href="?<?= e(http_build_query(['q' => $busca, 'tipo' => $filtro, 'p' => $pagina + 1])) ?>">Próxima &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php';
