<?php
// Atalhos de navegação das páginas administrativas (usado só por admin*.php).

/** Desenha a barra de atalhos do admin; $atual = nome do arquivo da página aberta. */
function admin_atalhos(string $atual): void
{
    $itens = [
        'admin.php'             => 'Visão geral',
        'admin_usuarios.php'    => 'Usuários e síndicos',
        'admin_condominios.php' => 'Condomínios',
        'admin_areas.php'       => 'Áreas de lazer',
    ];
    echo '<nav class="admin-atalhos" aria-label="Atalhos do admin">' . "\n";
    foreach ($itens as $arquivo => $rotulo) {
        $classe = $arquivo === $atual ? 'btn-azul' : 'btn-contorno';
        $atributo = $arquivo === $atual ? ' aria-current="page"' : '';
        echo '        <a class="' . $classe . '" href="' . $arquivo . '"' . $atributo . '>' . e($rotulo) . "</a>\n";
    }
    echo "    </nav>\n";
}

/** true se a coluna existe na tabela (nomes fixos do código, nunca vindos do usuário). */
function admin_tem_coluna(string $tabela, string $coluna): bool
{
    static $cache = [];
    $chave = $tabela . '.' . $coluna;
    if (!isset($cache[$chave])) {
        try {
            $q = db()->prepare(
                'SELECT COUNT(*) FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
            );
            $q->execute([$tabela, $coluna]);
            $cache[$chave] = (int) $q->fetchColumn() > 0;
        } catch (Throwable $erro) {
            error_log('admin_tem_coluna: ' . $erro->getMessage());
            $cache[$chave] = false;
        }
    }
    return $cache[$chave];
}

/** Volta só para páginas administrativas conhecidas (evita open redirect). */
function admin_volta(?string $destino, string $padrao): string
{
    $permitidos = ['admin.php', 'admin_usuarios.php', 'admin_condominios.php', 'admin_areas.php'];
    return in_array($destino, $permitidos, true) ? $destino : $padrao;
}
