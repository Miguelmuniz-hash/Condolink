<?php
// Exportação de dados para planilha (somente role Admin).
// Gera CSV com separador ";" e UTF-8 com BOM: abre direto no Excel, com acentos corretos.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/admin_menu.php';
$admin = require_admin();

$dados = (string) ($_GET['dados'] ?? '');
if (!in_array($dados, ['usuarios', 'reservas', 'areas', 'assinaturas'], true)) {
    flash_set('erro', 'Escolha o que deseja exportar.');
    redirect('admin.php');
}

/** Evita "injeção de fórmula" no Excel: textos que começam com = + - @ ganham um apóstrofo. */
function csv_celula($valor): string
{
    $texto = (string) $valor;
    if ($texto !== '' && strpbrk($texto[0], "=+-@\t\r") !== false) {
        return "'" . $texto;
    }
    return $texto;
}

function csv_data($valor, bool $comHora = false): string
{
    $tempo = $valor ? strtotime((string) $valor) : false;
    return $tempo ? date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $tempo) : '';
}

function csv_valor($valor): string
{
    return ($valor === null || $valor === '') ? '' : number_format((float) $valor, 2, ',', '');
}

$rotuloPerfil = ['Morador' => 'Morador', 'Sindico' => 'Síndico', 'Admin' => 'Administrador'];
$rotuloStatus = ['Excluido' => 'Excluído'];

$cabecalho = [];
$linhas = [];
try {
    switch ($dados) {
        case 'usuarios':
            $temTelefone = admin_tem_coluna('usuarios', 'telefone');
            $cabecalho = ['ID', 'Nome', 'E-mail', 'Perfil', 'Status', 'Cadastro'];
            if ($temTelefone) {
                $cabecalho[] = 'Telefone';
            }
            $sql = 'SELECT id, nome, email, tipo, sts, criado_em' . ($temTelefone ? ', telefone' : '') . ' FROM usuarios ORDER BY nome';
            foreach (db()->query($sql)->fetchAll() as $r) {
                $linha = [$r['id'], $r['nome'], $r['email'], $rotuloPerfil[$r['tipo']] ?? $r['tipo'],
                          $rotuloStatus[$r['sts']] ?? $r['sts'], csv_data($r['criado_em'], true)];
                if ($temTelefone) {
                    $linha[] = $r['telefone'];
                }
                $linhas[] = $linha;
            }
            break;

        case 'reservas':
            $temPagamento = admin_tem_coluna('reservas', 'valor_total') && admin_tem_coluna('reservas', 'metodo_pagamento');
            $cabecalho = ['ID', 'Data', 'Início', 'Fim', 'Área', 'Condomínio', 'Morador', 'E-mail', 'Status'];
            if ($temPagamento) {
                array_push($cabecalho, 'Valor pago (R$)', 'Método');
            }
            $sql = 'SELECT r.id_reservas, r.data_reserva, r.horario_inicio, r.horario_final, a.nome AS area, c.nome_cond,
                           u.nome AS morador, u.email, r.status_reserva'
                 . ($temPagamento ? ', r.valor_total, r.metodo_pagamento' : '') . '
                      FROM reservas r
                      JOIN areas_comuns a ON a.id_areas = r.id_areas
                      JOIN condominios c ON c.id_cond = a.id_cond
                      JOIN usuarios u ON u.id = r.id_usuarios
                     ORDER BY r.data_reserva DESC, r.horario_inicio DESC';
            $statusReserva = ['pendente' => 'Pendente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada'];
            foreach (db()->query($sql)->fetchAll() as $r) {
                $linha = [$r['id_reservas'], csv_data($r['data_reserva']), substr((string) $r['horario_inicio'], 0, 5),
                          substr((string) $r['horario_final'], 0, 5), $r['area'], $r['nome_cond'], $r['morador'],
                          $r['email'], $statusReserva[$r['status_reserva']] ?? $r['status_reserva']];
                if ($temPagamento) {
                    $linha[] = csv_valor($r['valor_total']);
                    $linha[] = $r['metodo_pagamento'] ? strtoupper((string) $r['metodo_pagamento']) : '';
                }
                $linhas[] = $linha;
            }
            break;

        case 'areas':
            $temTaxa = admin_tem_coluna('areas_comuns', 'taxa_reserva');
            $cabecalho = ['ID', 'Área', 'Condomínio', 'Capacidade', 'Status'];
            if ($temTaxa) {
                $cabecalho[] = 'Taxa de reserva (R$)';
            }
            $sql = 'SELECT a.id_areas, a.nome, c.nome_cond, a.capacidade, a.status_areas' . ($temTaxa ? ', a.taxa_reserva' : '') . '
                      FROM areas_comuns a JOIN condominios c ON c.id_cond = a.id_cond
                     ORDER BY c.nome_cond, a.nome';
            foreach (db()->query($sql)->fetchAll() as $r) {
                $linha = [$r['id_areas'], $r['nome'], $r['nome_cond'], $r['capacidade'],
                          $r['status_areas'] === 'Ativo' ? 'Disponível' : 'Em manutenção'];
                if ($temTaxa) {
                    $linha[] = csv_valor($r['taxa_reserva']);
                }
                $linhas[] = $linha;
            }
            break;

        case 'assinaturas':
            $cabecalho = ['ID', 'Cliente', 'E-mail', 'Plano', 'Ciclo', 'Status', 'Valor mensal (R$)', 'Início', 'Fim', 'Contratada em'];
            $sql = 'SELECT a.id, c.nome AS cliente, c.email, p.nome AS plano, a.ciclo, a.status, a.valor_mensal, a.inicio, a.fim, a.criado_em
                      FROM assinaturas a
                      JOIN clientes c ON c.id = a.id_cliente
                      JOIN planos p ON p.id = a.id_plano
                     ORDER BY a.id DESC';
            foreach (db()->query($sql)->fetchAll() as $r) {
                $linhas[] = [$r['id'], $r['cliente'], $r['email'], $r['plano'], ucfirst((string) $r['ciclo']), ucfirst((string) $r['status']),
                             csv_valor($r['valor_mensal']), csv_data($r['inicio']), csv_data($r['fim']), csv_data($r['criado_em'], true)];
            }
            break;
    }
} catch (Throwable $erro) {
    error_log('admin_exportar: ' . $erro->getMessage());
    flash_set('erro', 'Não foi possível exportar agora. Confirme se as migrações do banco (database/) foram executadas.');
    redirect('admin.php');
}

// Só envia cabeçalhos depois que os dados foram lidos sem erro
while (ob_get_level() > 0) {
    ob_end_clean();
}
$arquivo = 'condolink_' . $dados . '_' . date('Y-m-d_H-i') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $arquivo . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

echo "\xEF\xBB\xBF";   // BOM UTF-8: o Excel reconhece os acentos
$saida = fopen('php://output', 'w');
fputcsv($saida, $cabecalho, ';', '"', '\\');
foreach ($linhas as $linha) {
    fputcsv($saida, array_map('csv_celula', $linha), ';', '"', '\\');
}
fclose($saida);
exit;
