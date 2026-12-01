<?php
// Cancela uma reserva do morador logado (só aceita POST com token CSRF) e volta ao painel.
require_once __DIR__ . '/includes/reservas.php';
$usuario = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('painel.php');
}
if (!csrf_ok()) {
    flash_set('erro', 'Sessão expirada. Recarregue a página e tente novamente.');
    redirect('painel.php');
}
if (!reservas_migrado()) {
    flash_set('erro', 'O módulo de reservas ainda não foi ativado no banco de dados (database/migracao_v4.sql).');
    redirect('painel.php');
}

[$ok, $mensagem] = reserva_cancelar((int) ($_POST['id'] ?? 0), (int) $usuario['id']);
flash_set($ok ? 'sucesso' : 'erro', $mensagem);
redirect('painel.php');
