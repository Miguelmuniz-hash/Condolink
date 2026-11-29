<?php
$titulo = 'Áreas de lazer';
$cssExtra = ['areas.css'];

// Áreas cadastradas no banco (tabela areas_comuns). Se o banco estiver
// indisponível ou vazio, mostra exemplos para a página não ficar vazia.
$areas = [];
<<<<<<< HEAD
$usandoExemplos = false;
try {
    require_once __DIR__ . '/includes/conexao.php';
    // (antes usava $pdo, variável que nunca existiu nesta página: a consulta falhava e só os exemplos apareciam)
    $areas = db()->query('SELECT nome, capacidade, regras, status_areas FROM areas_comuns ORDER BY nome')->fetchAll();
} catch (Throwable $erro) {
    error_log('areas: ' . $erro->getMessage());
=======
try {
    require_once __DIR__ . '/includes/conexao.php';
    $areas = $pdo->query('SELECT nome, capacidade, regras, status_areas FROM areas_comuns ORDER BY nome')->fetchAll();
} catch (Exception $erro) {
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
    $areas = [];
}

if (!$areas) {
<<<<<<< HEAD
    $usandoExemplos = true;
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
    $areas = [
        ['nome' => 'Piscina',            'capacidade' => 40, 'regras' => 'Uso de traje de banho obrigatório. Menores de 12 anos acompanhados de um responsável.', 'status_areas' => 'Ativo'],
        ['nome' => 'Salão de Festas',    'capacidade' => 60, 'regras' => 'Reserva com antecedência mínima de 7 dias. Encerramento até as 23h.',                  'status_areas' => 'Ativo'],
        ['nome' => 'Churrasqueira',      'capacidade' => 20, 'regras' => 'Limpeza ao final do uso. Reserva por turno (tarde ou noite).',                         'status_areas' => 'Ativo'],
        ['nome' => 'Academia',           'capacidade' => 15, 'regras' => 'Uso de toalha e calçado fechado. Funcionamento das 6h às 22h.',                        'status_areas' => 'Ativo'],
        ['nome' => 'Quadra Poliesportiva', 'capacidade' => 24, 'regras' => 'Reserva de até 2 horas por morador. Proibido o uso de calçado de sola preta.',       'status_areas' => 'Manutenção'],
<<<<<<< HEAD
        ['nome' => 'Playground',         'capacidade' => 20, 'regras' => 'Crianças menores de 8 anos sempre acompanhadas. Funcionamento das 8h às 20h.',         'status_areas' => 'Ativo'],
        ['nome' => 'Coworking',          'capacidade' => 12, 'regras' => 'Silêncio nas chamadas de vídeo com fone. Reserva por período de até 4 horas.',          'status_areas' => 'Ativo'],
        ['nome' => 'Pet Place',          'capacidade' => 10, 'regras' => 'Animais sempre com guia e vacinas em dia. Recolha os dejetos do seu pet.',            'status_areas' => 'Ativo'],
    ];
}

/**
 * Escolhe a imagem do card pelo nome da área. Para usar foto real, basta salvar o arquivo em
 * img/areas/ com o nome da chave (ex.: churrasqueira.jpg): .jpg/.jpeg/.webp/.png têm prioridade
 * sobre o .svg ilustrativo. Sem correspondência, usa img/areas/padrao.svg.
 */
function imagem_area(string $nome): string
{
    $n = mb_strtolower($nome, 'UTF-8');
    $mapa = [
        'piscina'       => '/piscina|nata[çc][aã]o/u',
        'churrasqueira' => '/churrasq|gourmet|grill/u',
        'academia'      => '/academia|fitness|muscula/u',
        'quadra'        => '/quadra|poliesport|futebol|t[eê]nis|beach|esporte/u',
        'playground'    => '/playground|parquinho|brinquedoteca|infantil|kids/u',
        'coworking'     => '/cowork|escrit[óo]rio|biblioteca|home office/u',
        'jogos'         => '/jogos|games|sinuca|bilhar/u',
        'pet'           => '/pet/u',
        'hall'          => '/sal[aã]o|hall|festa|lounge|sala/u',
    ];
    $chave = 'padrao';
    foreach ($mapa as $k => $regex) {
        if (preg_match($regex, $n)) {
            $chave = $k;
            break;
        }
    }
    foreach (['jpg', 'jpeg', 'webp', 'png', 'svg'] as $ext) {
        $arquivo = 'img/areas/' . $chave . '.' . $ext;
        if (is_file(__DIR__ . '/' . $arquivo)) {
            return $arquivo;
        }
    }
    return 'img/areas/padrao.svg';
=======
    ];
}

function imagem_area(string $nome): ?string
{
    $n = mb_strtolower($nome, 'UTF-8');
    if (str_contains($n, 'piscina')) {
        return 'img/areas/piscina.jpg';
    }
    if (preg_match('/sal[aã]o|hall|festa|lounge|sala/u', $n)) {
        return 'img/areas/hall.jpg';
    }
    return null;
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
}

require __DIR__ . '/includes/header.php';
?>

<section class="areas_hero">
    <h1>Áreas de <span>Lazer</span> e Convivência</h1>
    <p>Conheça os espaços que a CondoLink ajuda a organizar: <br>capacidade, regras e disponibilidade de cada área do seu condomínio.</p>
</section>

<section class="areas_secao">
    <h2>Espaços do condomínio</h2>
    <p>Cada área tem suas próprias regras e limite de pessoas, definidos pelo condomínio.</p>

    <div class="areas_grid">
<?php foreach ($areas as $area):
    $foto = imagem_area($area['nome']);
    $manutencao = $area['status_areas'] === 'Manutenção';
?>
        <article class="area_card">
            <div class="area_foto">
<?php if ($foto): ?>
<<<<<<< HEAD
                <img src="<?= e($foto) ?>" alt="<?= e($area['nome']) ?>" width="800" height="450" loading="lazy" decoding="async">
=======
                <img src="<?= e($foto) ?>" alt="<?= e($area['nome']) ?>">
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
<?php else: ?>
                <span class="area_inicial"><?= e(mb_substr($area['nome'], 0, 1, 'UTF-8')) ?></span>
<?php endif; ?>
            </div>
            <div class="area_corpo">
                <div class="area_topo">
                    <h3><?= e($area['nome']) ?></h3>
                    <span class="area_status <?= $manutencao ? 'status_manutencao' : 'status_ativo' ?>">
                        <?= $manutencao ? 'Em manutenção' : 'Disponível' ?>
                    </span>
                </div>
                <p class="area_capacidade">Até <?= (int) $area['capacidade'] ?> pessoas</p>
                <p class="area_regras"><?= e($area['regras']) ?></p>
            </div>
        </article>
<?php endforeach; ?>
    </div>
<<<<<<< HEAD
<?php if ($usandoExemplos): ?>
    <p class="areas_exemplo">Espaços ilustrativos. As áreas reais aparecem aqui conforme o cadastro de cada condomínio.</p>
<?php endif; ?>
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
</section>

<section class="areas_secao">
    <h2>Acompanhe cada reserva</h2>
    <p>Todo pedido de reserva passa por um destes status.</p>

    <div class="reserva_passos">
        <div class="reserva_passo">
            <h4>Pendente</h4>
            <p>O morador escolheu área, data e horário. O pedido aguarda confirmação.</p>
        </div>
        <div class="reserva_passo">
            <h4>Confirmada</h4>
            <p>Horário garantido e registrado, sem conflito com outras reservas.</p>
        </div>
        <div class="reserva_passo">
            <h4>Cancelada</h4>
            <p>O horário volta a ficar livre para os demais moradores.</p>
        </div>
    </div>
</section>

<<<<<<< HEAD
<section class="areas_secao">
    <h2>Boas práticas de convivência</h2>
    <p>Pequenos hábitos que deixam as áreas comuns melhores para todo mundo.</p>

    <div class="dicas_grid">
        <article class="dica-card">
            <h4>Reserve com antecedência</h4>
            <p>Peça o horário assim que souber a data e confira as regras da área antes de convidar o pessoal.</p>
        </article>
        <article class="dica-card">
            <h4>Respeite horários e vizinhos</h4>
            <p>Siga o horário de uso e o limite de barulho definidos pelo condomínio, principalmente à noite.</p>
        </article>
        <article class="dica-card">
            <h4>Deixe tudo como encontrou</h4>
            <p>Organize e limpe o espaço ao final do uso para que o próximo morador o encontre pronto.</p>
        </article>
        <article class="dica-card">
            <h4>Cancele se não for usar</h4>
            <p>Avisou a tempo, o horário volta a ficar livre e outro morador pode aproveitar.</p>
        </article>
    </div>
</section>

<section class="areas_secao">
    <h2>Para síndicos: regras que evitam conflitos</h2>
    <p>Comece pelo básico e ajuste conforme a rotina do seu condomínio.</p>

    <div class="dicas_grid">
        <article class="dica-card">
            <h4>Horário de funcionamento</h4>
            <p>Defina quando cada área pode ser usada, inclusive o encerramento de eventos.</p>
        </article>
        <article class="dica-card">
            <h4>Capacidade máxima</h4>
            <p>Informe o limite de pessoas de cada espaço. Ele aparece para o morador antes da reserva.</p>
        </article>
        <article class="dica-card">
            <h4>Limite por morador</h4>
            <p>Estabeleça quantas reservas ou horas cada unidade pode ter por período, para dividir o uso com justiça.</p>
        </article>
        <article class="dica-card">
            <h4>Status sempre atualizado</h4>
            <p>Deixou de funcionar? Marque a área como em manutenção e avise os moradores por comunicado.</p>
        </article>
    </div>
</section>

<section class="section_cta">
    <div>
        <img src="https://www.image2url.com/r2/default/images/1793729008704-cca144e8-6c45-4656-b8cb-d4772507c1a5.png" alt="CondoLink">
=======
<section class="section_cta">
    <div>
        <img src="https://www.image2url.com/r2/default/images/1791469493287-1eef621c-4465-4b5c-93a5-49bc0c4cbefe.png" alt="CondoLink">
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
    </div>

    <div class="banner_incial">
        <div class="cta_texto">
            <h2>Pronto para organizar o lazer?</h2>
            <p>Garanta mais praticidade, facilidade e segurança para os <br>momentos de lazer dos moradores.</p>
        </div>
    </div>

    <div class="botao_banner">
        <a href="plano.php">Contratar agora </a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
