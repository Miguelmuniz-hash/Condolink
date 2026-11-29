<?php
// Funções da página de perfil: leitura/edição de dados, foto de perfil e exclusão de conta.
// Tudo que depende das colunas novas (migracao_v3.sql) checa perfil_migrado() antes,
// então o site continua funcionando mesmo se a migração ainda não foi executada.
require_once __DIR__ . '/auth.php';

const FOTO_DIR_REL   = 'uploads/perfil';
const FOTO_MAX_BYTES = 2097152;   // 2 MB
const FOTO_LADO      = 400;       // a foto é recortada em quadrado 400x400

/** true se as colunas da migracao_v3.sql existem no banco. */
function perfil_migrado(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        db()->query('SELECT foto_perfil, telefone, unidade_bloco, unidade_numero FROM usuarios LIMIT 0');
        $ok = true;
    } catch (Throwable $erro) {
        $ok = false;
    }
    return $ok;
}

/** Dados do usuário para a tela de perfil (com valores padrão quando a migração não foi feita). */
function perfil_buscar(int $id): array
{
    $colunas = perfil_migrado()
        ? 'id, id_unid, nome, email, tipo, criado_em, telefone, unidade_bloco, unidade_numero, foto_perfil'
        : 'id, id_unid, nome, email, tipo, criado_em';
    $q = db()->prepare("SELECT $colunas FROM usuarios WHERE id = ? LIMIT 1");
    $q->execute([$id]);
    $linha = $q->fetch() ?: [];
    return $linha + [
        'id_unid' => null, 'nome' => '', 'email' => '', 'tipo' => 'Morador', 'criado_em' => null,
        'telefone' => null, 'unidade_bloco' => null, 'unidade_numero' => null, 'foto_perfil' => null,
    ];
}

/** Unidade vinculada pelo condomínio (tabela unidades), se existir. */
function perfil_unidade_vinculada($idUnid): ?array
{
    if (!$idUnid) {
        return null;
    }
    try {
        $q = db()->prepare(
            'SELECT u.bloco, u.numero, c.nome_cond
               FROM unidades u LEFT JOIN condominios c ON c.id_cond = u.id_cond
              WHERE u.id_unid = ? LIMIT 1'
        );
        $q->execute([(int) $idUnid]);
        return $q->fetch() ?: null;
    } catch (Throwable $erro) {
        error_log('perfil_unidade_vinculada: ' . $erro->getMessage());
        return null;
    }
}

function perfil_fmt_telefone(?string $valor): string
{
    $d = so_digitos((string) $valor);
    if (strlen($d) === 11) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 5) . '-' . substr($d, 7);
    }
    if (strlen($d) === 10) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 4) . '-' . substr($d, 6);
    }
    return $d;
}

/** Confere a senha atual (com o mesmo limite de tentativas do login). Retorna a mensagem de erro ou null. */
function perfil_confirmar_senha(int $id, string $email, string $senha): ?string
{
    if ($senha === '') {
        return 'Informe a sua senha atual.';
    }
    if (login_bloqueado($email)) {
        return 'Muitas tentativas incorretas. Aguarde ' . LOGIN_JANELA_MIN . ' minutos e tente de novo.';
    }
    $q = db()->prepare('SELECT senha_hash FROM usuarios WHERE id = ? LIMIT 1');
    $q->execute([$id]);
    $hash = $q->fetchColumn();
    if (!is_string($hash) || !password_verify($senha, $hash)) {
        login_registrar($email, false);
        return 'Senha atual incorreta.';
    }
    return null;
}

/* ---------- Foto de perfil ---------- */

function foto_nome_valido($arquivo): bool
{
    return is_string($arquivo) && preg_match('/^u\d+_[a-f0-9]{16}\.(jpg|png|webp)$/', $arquivo) === 1;
}

/** URL relativa da foto (com cache-buster) ou null se não houver arquivo. */
function foto_url($arquivo): ?string
{
    if (!foto_nome_valido($arquivo)) {
        return null;
    }
    $caminho = __DIR__ . '/../' . FOTO_DIR_REL . '/' . $arquivo;
    if (!is_file($caminho)) {
        return null;
    }
    return FOTO_DIR_REL . '/' . $arquivo . '?v=' . filemtime($caminho);
}

function foto_remover($arquivo): void
{
    if (!foto_nome_valido($arquivo)) {
        return;
    }
    $caminho = __DIR__ . '/../' . FOTO_DIR_REL . '/' . $arquivo;
    if (is_file($caminho)) {
        @unlink($caminho);
    }
}

/**
 * Valida e grava a imagem enviada. Retorna [nome_do_arquivo, null] ou [null, mensagem_de_erro].
 * - confere o conteúdo real (getimagesize), não só a extensão;
 * - com GD: recorta em quadrado, redimensiona e regrava em JPEG (remove metadados/EXIF e qualquer
 *   conteúdo estranho embutido); sem GD: guarda o arquivo validado como veio.
 */
function foto_processar_upload(array $arquivo, int $idUsuario): array
{
    $erroUpload = $arquivo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($erroUpload === UPLOAD_ERR_NO_FILE) {
        return [null, 'Escolha uma imagem para enviar.'];
    }
    if ($erroUpload === UPLOAD_ERR_INI_SIZE || $erroUpload === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'A imagem deve ter no máximo 2 MB.'];
    }
    if ($erroUpload !== UPLOAD_ERR_OK) {
        return [null, 'Não foi possível enviar a imagem. Tente novamente.'];
    }
    $tmp = (string) ($arquivo['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) {
        return [null, 'Envio inválido. Tente novamente.'];
    }
    if ((int) ($arquivo['size'] ?? 0) > FOTO_MAX_BYTES) {
        return [null, 'A imagem deve ter no máximo 2 MB.'];
    }

    $info = @getimagesize($tmp);
    $extensoes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($extensoes[$info[2]])) {
        return [null, 'Formato inválido. Envie uma imagem JPG, PNG ou WebP.'];
    }
    if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
        return [null, 'Dimensões de imagem não suportadas.'];
    }

    $dir = __DIR__ . '/../' . FOTO_DIR_REL;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        error_log('foto: não foi possível criar ' . $dir);
        return [null, 'Não foi possível salvar a imagem agora.'];
    }
    $base = 'u' . $idUsuario . '_' . bin2hex(random_bytes(8));

    // Caminho preferido: GD (recorta, redimensiona e regrava)
    if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
        $origem = false;
        if ($info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
            $origem = @imagecreatefromjpeg($tmp);
        } elseif ($info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            $origem = @imagecreatefrompng($tmp);
        } elseif ($info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $origem = @imagecreatefromwebp($tmp);
        }
        if ($origem) {
            // Corrige a rotação de fotos tiradas no celular (EXIF)
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') && function_exists('imagerotate')) {
                $exif = @exif_read_data($tmp);
                $orientacao = (int) ($exif['Orientation'] ?? 1);
                $graus = [3 => 180, 6 => -90, 8 => 90][$orientacao] ?? 0;
                if ($graus !== 0) {
                    $girada = @imagerotate($origem, $graus, 0);
                    if ($girada) {
                        $origem = $girada;
                    }
                }
            }
            $w = imagesx($origem);
            $h = imagesy($origem);
            $lado = min($w, $h);
            $sx = intdiv($w - $lado, 2);
            $sy = intdiv($h - $lado, 2);
            $destino = imagecreatetruecolor(FOTO_LADO, FOTO_LADO);
            imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
            imagecopyresampled($destino, $origem, 0, 0, $sx, $sy, FOTO_LADO, FOTO_LADO, $lado, $lado);
            $nome = $base . '.jpg';
            $ok = @imagejpeg($destino, $dir . '/' . $nome, 85);
            imagedestroy($origem);
            imagedestroy($destino);
            if ($ok) {
                return [$nome, null];
            }
            return [null, 'Não foi possível salvar a imagem agora.'];
        }
    }

    // Plano B (sem GD): guarda o arquivo já validado
    $nome = $base . '.' . $extensoes[$info[2]];
    if (!@move_uploaded_file($tmp, $dir . '/' . $nome)) {
        return [null, 'Não foi possível salvar a imagem agora.'];
    }
    return [$nome, null];
}

/** Foto do usuário logado, guardada na sessão para não consultar o banco em toda página. */
function foto_da_sessao(): ?string
{
    if (!isset($_SESSION['usuario_foto'])) {
        $arquivo = '';
        if (perfil_migrado()) {
            try {
                $q = db()->prepare('SELECT foto_perfil FROM usuarios WHERE id = ? LIMIT 1');
                $q->execute([(int) ($_SESSION['usuario_id'] ?? 0)]);
                $arquivo = (string) $q->fetchColumn();
            } catch (Throwable $erro) {
                error_log('foto_da_sessao: ' . $erro->getMessage());
            }
        }
        $_SESSION['usuario_foto'] = $arquivo;
    }
    return foto_url($_SESSION['usuario_foto'] !== '' ? $_SESSION['usuario_foto'] : null);
}

/* ---------- Avatar ---------- */

function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $a = isset($partes[0]) ? mb_strtoupper(mb_substr($partes[0], 0, 1, 'UTF-8'), 'UTF-8') : '';
    $b = count($partes) > 1 ? mb_strtoupper(mb_substr($partes[count($partes) - 1], 0, 1, 'UTF-8'), 'UTF-8') : '';
    $texto = $a . $b;
    return $texto !== '' ? $texto : '?';
}

/** <span class="avatar">: foto se existir, senão as iniciais do nome. */
function avatar_html(string $nome, ?string $fotoUrl, string $classe = ''): string
{
    $cls = trim('avatar ' . $classe);
    if ($fotoUrl !== null && $fotoUrl !== '') {
        return '<span class="' . e($cls) . '"><img src="' . e($fotoUrl) . '" alt="" width="96" height="96"></span>';
    }
    return '<span class="' . e($cls) . '" aria-hidden="true">' . e(iniciais($nome)) . '</span>';
}

/* ---------- Exclusão de conta ---------- */

/** Apaga a conta e tudo que pertence a ela, numa transação. Retorna mensagem de erro ou null. */
function perfil_excluir_conta(array $usuario): ?string
{
    $id = (int) $usuario['id'];
    $pdo = db();

    if ($usuario['tipo'] === 'Admin') {
        $admins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'Admin' AND sts = 'Ativo'")->fetchColumn();
        if ($admins <= 1) {
            return 'Você é o único administrador ativo. Promova outro administrador antes de excluir esta conta.';
        }
    }

    $foto = null;
    try {
        $q = $pdo->prepare('SELECT email FROM usuarios WHERE id = ? LIMIT 1');
        $q->execute([$id]);
        $email = (string) $q->fetchColumn();
        if (perfil_migrado()) {
            $q = $pdo->prepare('SELECT foto_perfil FROM usuarios WHERE id = ? LIMIT 1');
            $q->execute([$id]);
            $foto = $q->fetchColumn() ?: null;
        }

        $pdo->beginTransaction();
        $pdo->prepare('DELETE t FROM transacoes t
                         JOIN assinaturas a ON a.id = t.id_assinatura
                         JOIN clientes c ON c.id = a.id_cliente
                        WHERE c.id_usuario = ?')->execute([$id]);
        $pdo->prepare('DELETE a FROM assinaturas a JOIN clientes c ON c.id = a.id_cliente WHERE c.id_usuario = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM clientes WHERE id_usuario = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM reservas WHERE id_usuarios = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM comunicados WHERE id_autor = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM password_resets WHERE id_usuario = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM login_tentativas WHERE email = ?')->execute([$email]);
        $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $falha) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('perfil_excluir_conta: ' . $falha->getMessage());
        return 'Não foi possível excluir a conta agora. Tente novamente em instantes.';
    }

    foto_remover($foto);   // só depois de o banco confirmar a exclusão
    return null;
}
