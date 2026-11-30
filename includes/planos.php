<?php
// Catálogo de planos. Lê da tabela `planos`; se o banco/tabela não existir,
// usa o catálogo padrão abaixo para a página não quebrar.
require_once __DIR__ . '/init.php';

function planos_padrao(): array
{
    // Assinaturas contratadas pelo CONDOMÍNIO (síndico/administradora). Os moradores não pagam o plano:
    // depois que o condomínio assina, eles se cadastram no site e reservam as áreas de lazer.
    // Este catálogo é a fonte única de nomes, preços e recursos: listar_planos() o sincroniza com o banco.
    return [
        ['id' => 0, 'slug' => 'essencial', 'nome' => 'Essencial', 'preco_mensal' => '99.00',
         'descricao' => 'Para condomínios pequenos que querem colocar o agendamento das áreas de lazer no ar.',
         'max_unidades' => 50, 'max_areas' => 3, 'destaque' => 0,
         'recursos' => "Cadastro do condomínio, das áreas de lazer e dos horários de funcionamento\nLista de inquilinos com cadastro dentro do condomínio\nMoradores acessam o site e agendam as áreas sozinhos\nPainel administrativo para o síndico\nSuporte por e-mail"],
        ['id' => 0, 'slug' => 'premium', 'nome' => 'Premium', 'preco_mensal' => '199.00',
         'descricao' => 'Para condomínios médios que querem mais controle, histórico e comunicação com os moradores.',
         'max_unidades' => 200, 'max_areas' => 8, 'destaque' => 1,
         'recursos' => "Tudo do plano Essencial\nÁreas privativas com regras e horários próprios\nRelatórios de agendamento e de uso das áreas\nComunicados por bloco ou categoria\nSuporte prioritário por WhatsApp"],
        ['id' => 0, 'slug' => 'pro', 'nome' => 'Pro', 'preco_mensal' => '399.00',
         'descricao' => 'Para grandes complexos residenciais e administradoras com vários condomínios.',
         'max_unidades' => null, 'max_areas' => null, 'destaque' => 0,
         'recursos' => "Tudo do plano Premium\nVários condomínios na mesma conta\nSuporte prioritário 24h\nGerente de conta dedicado"],
    ];
}

/** Compara o catálogo com a linha do banco (campos que o site exibe ou cobra). */
function plano_difere(array $item, array $linha): bool
{
    $limite = fn($v) => $v === null ? null : (int) $v;
    $texto  = fn($v) => str_replace("\r\n", "\n", trim((string) $v));
    return $texto($item['nome']) !== $texto($linha['nome'])
        || round((float) $item['preco_mensal'], 2) !== round((float) $linha['preco_mensal'], 2)
        || $texto($item['descricao']) !== $texto($linha['descricao'])
        || $limite($item['max_unidades']) !== $limite($linha['max_unidades'])
        || $limite($item['max_areas']) !== $limite($linha['max_areas'])
        || $texto($item['recursos']) !== $texto($linha['recursos'])
        || (int) $item['destaque'] !== (int) $linha['destaque']
        || (int) $linha['ativo'] !== 1;
}

/**
 * Planos oferecidos, do mais barato ao mais caro. O catálogo acima manda: nome, preço e recursos
 * são gravados na tabela `planos` (só quando mudam) para que o que aparece na página de Planos,
 * o valor cobrado em pagamento.php e as assinaturas no banco sejam sempre os mesmos.
 * Sem banco/tabela, devolve o catálogo com id 0 para a página não quebrar.
 */
function listar_planos(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $catalogo = planos_padrao();
    try {
        require_once __DIR__ . '/conexao.php';
        $pdo = db();
        $existentes = [];
        foreach ($pdo->query('SELECT * FROM planos')->fetchAll() as $linha) {
            $existentes[$linha['slug']] = $linha;
        }
        $lista = [];
        foreach ($catalogo as $item) {
            $linha = $existentes[$item['slug']] ?? null;
            try {
                if ($linha === null) {
                    $pdo->prepare('INSERT INTO planos (slug, nome, preco_mensal, descricao, max_unidades, max_areas, recursos, destaque, ativo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)')
                        ->execute([$item['slug'], $item['nome'], $item['preco_mensal'], $item['descricao'], $item['max_unidades'], $item['max_areas'], $item['recursos'], $item['destaque']]);
                    $item['id'] = (int) $pdo->lastInsertId();
                } else {
                    $item['id'] = (int) $linha['id'];
                    if (plano_difere($item, $linha)) {
                        $pdo->prepare('UPDATE planos SET nome = ?, preco_mensal = ?, descricao = ?, max_unidades = ?, max_areas = ?, recursos = ?, destaque = ?, ativo = 1 WHERE id = ?')
                            ->execute([$item['nome'], $item['preco_mensal'], $item['descricao'], $item['max_unidades'], $item['max_areas'], $item['recursos'], $item['destaque'], $item['id']]);
                    }
                }
            } catch (Throwable $erro) {
                error_log('listar_planos (sincronizar ' . $item['slug'] . '): ' . $erro->getMessage());
                $item['id'] = $linha !== null ? (int) $linha['id'] : 0;
            }
            $lista[] = $item;
        }
        return $cache = $lista;
    } catch (Throwable $erro) {
        error_log('listar_planos: ' . $erro->getMessage());
    }
    return $cache = $catalogo;
}

function buscar_plano(string $slug): ?array
{
    foreach (listar_planos() as $plano) {
        if ($plano['slug'] === $slug) {
            return $plano;
        }
    }
    return null;
}

/** Linhas de "limites + recursos" prontas para exibir como lista. */
function itens_do_plano(array $plano): array
{
    $itens = [];
    $itens[] = $plano['max_unidades'] === null ? 'Unidades e inquilinos ilimitados' : 'Até ' . (int) $plano['max_unidades'] . ' unidades e inquilinos cadastrados';
    $itens[] = $plano['max_areas'] === null ? 'Áreas de lazer ilimitadas' : 'Até ' . (int) $plano['max_areas'] . ' áreas de lazer cadastradas';
    foreach (preg_split('/\R/', trim((string) $plano['recursos'])) as $linha) {
        if (trim($linha) !== '') {
            $itens[] = trim($linha);
        }
    }
    return $itens;
}

/**
 * Calcula os valores (em centavos, para evitar erro de arredondamento).
 * Retorna: base, desc_pix, total, meses.
 */
function calcular_valores(array $plano, string $ciclo, string $metodo): array
{
    $mensal = (int) round(((float) $plano['preco_mensal']) * 100);
    if ($ciclo === 'anual') {
        $base = (int) round($mensal * 12 * (1 - ((float) DESCONTO_ANUAL) / 100));
        $meses = 12;
    } else {
        $base = $mensal;
        $meses = 1;
    }
    $descPix = $metodo === 'pix' ? (int) round($base * ((float) DESCONTO_PIX) / 100) : 0;
    return ['mensal' => $mensal, 'base' => $base, 'desc_pix' => $descPix, 'total' => $base - $descPix, 'meses' => $meses];
}

function centavos(int $c): string
{
    return moeda($c / 100);
}
