<?php
$titulo = 'Perguntas frequentes';
require_once __DIR__ . '/includes/init.php';

$faq = [
    'Sobre a CondoLink' => [
        ['O que é a CondoLink?',
         'É uma plataforma web de gestão condominial. Ela centraliza reservas de áreas comuns, comunicados e informações importantes para síndicos, administradoras e moradores.'],
        ['Para quem a plataforma foi feita?',
         'Para condomínios residenciais de qualquer porte, síndicos profissionais e administradoras. Cada perfil enxerga apenas o que faz sentido para o seu papel.'],
        ['Preciso instalar algum aplicativo?',
         'Não. A CondoLink funciona direto no navegador, no computador, tablet ou celular.'],
    ],
    'Reservas e áreas comuns' => [
        ['Como funciona a reserva de uma área comum?',
         'O morador escolhe a área, a data e o horário. O pedido entra como pendente, é confirmado sem conflito com outras reservas e, se necessário, pode ser cancelado, liberando o horário para os demais moradores.'],
        ['Cada área pode ter regras próprias?',
         'Sim. Cada espaço tem capacidade, regras de uso e status (disponível ou em manutenção) definidos pelo condomínio.'],
        ['O que acontece se uma área estiver em manutenção?',
         'Ela aparece como indisponível e não recebe novas reservas até voltar a ficar ativa.'],
        ['Com quanta antecedência devo reservar?',
         'Quem define isso é o próprio condomínio, nas regras de cada área (por exemplo, antecedência mínima para o salão de festas). Consulte as regras antes de pedir a reserva.'],
        ['Preciso cancelar uma reserva. O que faço?',
         'Cancele o quanto antes: o horário volta a ficar livre para os demais moradores e a reserva passa a constar como cancelada.'],
        ['Posso levar convidados?',
         'Depende das regras da área e da capacidade máxima definida pelo condomínio. O número de convidados segue as regras de cada área.'],
    ],
    'Para síndicos e administradoras' => [
        ['Como informo as regras de cada área?',
         'Para cada espaço você define a capacidade, as regras de uso e o status (disponível ou em manutenção). Os moradores veem essas informações antes de reservar.'],
        ['Como aviso os moradores sobre uma manutenção ou assembleia?',
         'Pelos comunicados, que podem ser classificados como manutenção, assembleia ou avisos gerais. Se uma área sair de uso, marque-a como em manutenção para bloquear novas reservas.'],
        ['Posso gerenciar mais de um condomínio na mesma conta?',
         'Sim, no plano Pro. Ele foi pensado para administradoras e grandes complexos com vários condomínios.'],
    ],
    'Planos e pagamento' => [
        ['Quem assina o plano: o condomínio ou o morador?',
         'O condomínio. O síndico ou a administradora escolhe o plano, cadastra as áreas de lazer, os horários de funcionamento e a lista de inquilinos. Com o plano ativo, os moradores criam a conta no site e reservam as áreas, sem pagar assinatura.'],
        ['O que muda entre os planos?',
         'O limite de unidades (inquilinos) e de áreas de lazer cadastradas, além dos recursos de gestão, como relatórios de agendamento e o nível de suporte.'],
        ['Quais são os planos disponíveis?',
         'Temos os planos Essencial (R$ 99,00/mês), Premium (R$ 199,00/mês) e Pro (R$ 399,00/mês), que variam em limite de unidades, de áreas de lazer e de recursos. Compare tudo na página de Planos.'],
        ['Quais formas de pagamento são aceitas?',
         'Cartão de crédito e PIX. No PIX há desconto sobre o valor do plano, mostrado no resumo antes de você finalizar.'],
        ['Posso escolher entre cobrança mensal e anual?',
         'Sim. Você escolhe o ciclo na tela de pagamento e vê o valor atualizado no resumo do pedido. O ciclo anual tem desconto sobre 12 mensalidades.'],
        ['Posso trocar de plano?',
         'Pode. Basta contratar outro plano na página de Planos: a nova assinatura passa a valer e a anterior é encerrada.'],
        ['Como cancelo minha assinatura?',
         'Fale com o nosso suporte pelo WhatsApp, no número (12) 99208-1058, e cuidaremos do cancelamento.'],
    ],
    'Conta e segurança' => [
        ['Esqueci minha senha. E agora?',
         'Na tela de login, clique em "Esqueci minha senha", informe seu e-mail e enviaremos um link para criar uma nova senha. O link vale por 1 hora e só pode ser usado uma vez.'],
        ['Meus dados estão seguros?',
         'Senhas são guardadas de forma criptografada (hash), as sessões expiram por inatividade e as páginas restritas exigem login. Saiba mais na página Estrutura.'],
        ['Como a CondoLink trata meus dados pessoais?',
         'Seguimos a LGPD. Você pode ler tudo nos Termos de Privacidade e na Política de Cookies, disponíveis na página de Termos.'],
        ['Posso falar com o encarregado de dados (DPO)?',
         'Pode. O contato do DPO está ao final da página de Termos.'],
        ['Como altero meus dados, minha foto ou minha senha?',
         'Entre na sua conta e abra Meu perfil. Lá você edita nome, e-mail, telefone e unidade, envia uma foto e troca a senha. Para mudar o e-mail de login, pedimos a senha atual por segurança.'],
        ['Como excluo minha conta?',
         'Em Meu perfil, role até Excluir conta. Pedimos a sua senha e a digitação da palavra EXCLUIR para evitar cliques acidentais. A exclusão é permanente e remove seus dados, assinaturas, pagamentos, reservas e comunicados ligados à conta.'],
        ['Como falo com o suporte?',
         'Pelo WhatsApp (12) 99208-1058. O link está no rodapé de todas as páginas e também na sua área logada.'],
    ],
];

require __DIR__ . '/includes/header.php';
?>

<section class="faq-hero">
    <h1>Perguntas <span>Frequentes</span></h1>
    <p>Tire suas dúvidas sobre reservas, planos, pagamentos e segurança.</p>
</section>

<section class="faq-corpo">
    <label class="faq-busca" for="faq-busca">
        <span class="sr-only">Buscar nas perguntas</span>
        <input type="search" id="faq-busca" placeholder="Buscar uma dúvida..." autocomplete="off">
    </label>

<?php foreach ($faq as $categoria => $itens): ?>
    <div class="faq-grupo">
        <h2><?= e($categoria) ?></h2>
<?php foreach ($itens as [$pergunta, $resposta]): ?>
        <details class="faq-item">
            <summary><?= e($pergunta) ?></summary>
            <p><?= e($resposta) ?></p>
        </details>
<?php endforeach; ?>
    </div>
<?php endforeach; ?>

    <p class="faq-vazio" id="faq-vazio" hidden>Nenhuma pergunta encontrada. Tente outras palavras.</p>
</section>

<section class="section_cta">
    <div>
        <img src="https://www.image2url.com/r2/default/images/1793729008704-cca144e8-6c45-4656-b8cb-d4772507c1a5.png" alt="CondoLink">
    </div>
    <div class="banner_incial">
        <div class="cta_texto">
            <h2>Ainda com dúvidas?</h2>
            <p>Escolha um plano e comece a organizar o seu condomínio hoje.</p>
        </div>
    </div>
    <div class="botao_banner">
        <a href="plano.php">Ver planos</a>
    </div>
</section>

<?php
$jsExtra = ['js/faq.js'];
require __DIR__ . '/includes/footer.php';
