<?php
// Reserva de áreas de lazer: regras, validações e acesso ao banco.
// Depende das colunas criadas por database/migracao_v4.sql; reservas_migrado() avisa quando ainda não foi rodada.
//
// Ciclo de vida de uma reserva (coluna reservas.status_reserva):
//   pendente   -> criada pelo morador; segura o horário enquanto ele paga (RESERVA_EXPIRA_MIN minutos)
//   confirmada -> pagamento aprovado (ou área sem taxa)
//   cancelada  -> cancelada pelo morador (cancelada_em preenchida) ou expirada por falta de pagamento
require_once __DIR__ . '/auth.php';

const RESERVA_EXPIRA_MIN = 30;    // minutos para concluir o pagamento antes de o horário ser liberado
const RESERVA_DIAS_MAX   = 180;   // antecedência máxima para reservar (dias)
const RESERVA_OBS_MAX    = 255;

/** Turnos disponíveis para todas as áreas (horários locais de Brasília). */
function reserva_turnos(): array
{
    return [
        'manha' => ['nome' => 'Manhã', 'inicio' => '08:00:00', 'fim' => '12:00:00'],
        'tarde' => ['nome' => 'Tarde', 'inicio' => '13:00:00', 'fim' => '17:00:00'],
        'noite' => ['nome' => 'Noite', 'inicio' => '18:00:00', 'fim' => '22:00:00'],
    ];
}

/** Fuso usado nas regras de data/hora, independente do php.ini do servidor. */
function reserva_fuso(): DateTimeZone
{
    return new DateTimeZone('America/Sao_Paulo');
}

function reserva_agora(): DateTimeImmutable
{
    return new DateTimeImmutable('now', reserva_fuso());
}

/** true se as colunas da migracao_v4.sql existem no banco. */
function reservas_migrado(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        db()->query('SELECT observacoes, valor_base, valor_total, metodo_pagamento, pagamento_ref, criado_em, cancelada_em FROM reservas LIMIT 0');
        db()->query('SELECT taxa_reserva FROM areas_comuns LIMIT 0');
        $ok = true;
    } catch (Throwable $erro) {
        $ok = false;
    }
    return $ok;
}

/**
 * Libera horários de reservas que ficaram pendentes sem nenhuma tentativa de pagamento
 * (o morador abriu o checkout e foi embora). cancelada_em fica vazia de propósito: assim o
 * painel só mostra no histórico o que o próprio morador cancelou.
 */
function reservas_expirar(): void
{
    try {
        db()->exec(
            "UPDATE reservas SET status_reserva = 'cancelada'
              WHERE status_reserva = 'pendente' AND metodo_pagamento IS NULL
                AND criado_em < (NOW() - INTERVAL " . RESERVA_EXPIRA_MIN . ' MINUTE)'
        );
    } catch (Throwable $erro) {
        error_log('reservas_expirar: ' . $erro->getMessage());
    }
}

/* ---------- Formatação ---------- */

function reserva_data_br(string $data): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data, reserva_fuso());
    if (!$dt) {
        return $data;
    }
    $dias = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
    return $dt->format('d/m/Y') . ' (' . $dias[(int) $dt->format('w')] . ')';
}

function reserva_hora_curta(string $hora): string
{
    return substr($hora, 0, 5);
}

function reserva_faixa(string $inicio, string $fim): string
{
    return reserva_hora_curta($inicio) . ' às ' . reserva_hora_curta($fim);
}

/** Nome do turno (Manhã/Tarde/Noite) a partir do horário de início; vazio se não for um turno padrão. */
function reserva_nome_turno(string $inicio): string
{
    foreach (reserva_turnos() as $turno) {
        if ($turno['inicio'] === $inicio) {
            return $turno['nome'];
        }
    }
    return '';
}

/** Valores em centavos: base, desc_pix, total (mesma regra de desconto PIX dos planos). */
function reserva_valores(float $taxa, string $metodo): array
{
    $base = (int) round($taxa * 100);
    $descPix = $metodo === 'pix' ? (int) round($base * ((float) DESCONTO_PIX) / 100) : 0;
    return ['base' => $base, 'desc_pix' => $descPix, 'total' => $base - $descPix];
}

/* ---------- Consultas ---------- */

/** Todas as áreas (com taxa) indexadas por id. */
function reserva_areas(): array
{
    $linhas = db()->query(
        'SELECT id_areas, nome, capacidade, regras, status_areas, taxa_reserva FROM areas_comuns ORDER BY nome'
    )->fetchAll();
    $areas = [];
    foreach ($linhas as $linha) {
        $areas[(int) $linha['id_areas']] = $linha;
    }
    return $areas;
}

/** Reserva do morador (com o nome da área) ou null. */
function reserva_buscar(int $id, int $idUsuario): ?array
{
    $q = db()->prepare(
        'SELECT r.*, a.nome AS area_nome, a.taxa_reserva
           FROM reservas r
           JOIN areas_comuns a ON a.id_areas = r.id_areas
          WHERE r.id_reservas = ? AND r.id_usuarios = ? LIMIT 1'
    );
    $q->execute([$id, $idUsuario]);
    return $q->fetch() ?: null;
}

/** true se a reserva ainda não começou (data + horário de início no futuro). */
function reserva_futura(array $reserva): bool
{
    $inicio = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $reserva['data_reserva'] . ' ' . $reserva['horario_inicio'],
        reserva_fuso()
    );
    return $inicio !== false && $inicio > reserva_agora();
}

/**
 * Reservas do morador para o painel.
 * @return array{proximas:array,historico:array}  próximas = pendentes/confirmadas que ainda não começaram
 */
function reservas_do_usuario(int $idUsuario): array
{
    $q = db()->prepare(
        "SELECT r.id_reservas, r.id_areas, r.data_reserva, r.horario_inicio, r.horario_final, r.status_reserva,
                r.observacoes, r.valor_total, r.metodo_pagamento, a.nome AS area_nome
           FROM reservas r
           JOIN areas_comuns a ON a.id_areas = r.id_areas
          WHERE r.id_usuarios = ?
            AND (r.status_reserva IN ('pendente', 'confirmada')
                 OR (r.status_reserva = 'cancelada' AND r.cancelada_em IS NOT NULL))
          ORDER BY r.data_reserva DESC, r.horario_inicio DESC
          LIMIT 40"
    );
    $q->execute([$idUsuario]);

    $proximas = [];
    $historico = [];
    foreach ($q->fetchAll() as $linha) {
        $ativa = in_array($linha['status_reserva'], ['pendente', 'confirmada'], true);
        if ($ativa && reserva_futura($linha)) {
            $proximas[] = $linha;
        } else {
            $historico[] = $linha;
        }
    }
    $proximas = array_reverse($proximas);          // mais próximas primeiro
    $historico = array_slice($historico, 0, 5);    // só os 5 mais recentes
    return ['proximas' => $proximas, 'historico' => $historico];
}

/**
 * Turnos já ocupados nos próximos dias, para o formulário bloquear o que está reservado.
 * @return array<int,array<string,string[]>>  [id_area => [data => [chaves dos turnos]]]
 */
function reserva_ocupacao(): array
{
    $hoje = reserva_agora()->format('Y-m-d');
    $q = db()->prepare(
        "SELECT id_areas, data_reserva, horario_inicio, horario_final
           FROM reservas
          WHERE status_reserva IN ('pendente', 'confirmada') AND data_reserva >= ?"
    );
    $q->execute([$hoje]);

    $mapa = [];
    foreach ($q->fetchAll() as $r) {
        foreach (reserva_turnos() as $chave => $t) {
            if ($t['inicio'] < $r['horario_final'] && $t['fim'] > $r['horario_inicio']) {
                $mapa[(int) $r['id_areas']][$r['data_reserva']][] = $chave;
            }
        }
    }
    return $mapa;
}

/* ---------- Regras ---------- */

/**
 * Valida área, data e turno.
 * @return array{0:string,1:string}|null  [campo, mensagem] do primeiro problema, ou null se estiver tudo certo
 */
function reserva_validar(?array $area, string $data, string $turno): ?array
{
    if (!$area) {
        return ['area', 'Escolha uma área de lazer.'];
    }
    if (($area['status_areas'] ?? '') !== 'Ativo') {
        return ['area', 'Esta área está em manutenção e não recebe reservas no momento.'];
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data, reserva_fuso());
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        return ['data', 'Informe uma data válida.'];
    }

    $turnos = reserva_turnos();
    if (!isset($turnos[$turno])) {
        return ['turno', 'Escolha o turno da reserva.'];
    }

    $agora = reserva_agora();
    $hoje = $agora->setTime(0, 0, 0);
    if ($dt < $hoje) {
        return ['data', 'Não é possível reservar uma data que já passou.'];
    }
    if ($dt > $hoje->modify('+' . RESERVA_DIAS_MAX . ' days')) {
        return ['data', 'As reservas abrem com até ' . RESERVA_DIAS_MAX . ' dias de antecedência.'];
    }

    $inicio = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $data . ' ' . $turnos[$turno]['inicio'], reserva_fuso());
    if (!$inicio || $inicio <= $agora) {
        return ['turno', 'Esse turno já começou ou já passou. Escolha outro horário.'];
    }
    return null;
}

/** true se já existe reserva ativa sobrepondo o intervalo na mesma área e data. */
function reserva_conflito(PDO $pdo, int $idArea, string $data, string $inicio, string $fim): bool
{
    $q = $pdo->prepare(
        "SELECT COUNT(*) FROM reservas
          WHERE id_areas = ? AND data_reserva = ? AND status_reserva IN ('pendente', 'confirmada')
            AND horario_inicio < ? AND horario_final > ?"
    );
    $q->execute([$idArea, $data, $fim, $inicio]);
    return (int) $q->fetchColumn() > 0;
}

/**
 * Cria a reserva (já validada) sem permitir conflito de horário.
 * A linha da área é travada durante a transação: dois moradores pedindo o mesmo horário ao mesmo
 * tempo são atendidos um por vez, e o segundo recebe o aviso de horário ocupado.
 * Áreas sem taxa já nascem confirmadas; as demais ficam pendentes até o pagamento.
 *
 * @return array{0:int|null,1:string|null,2:string|null}  [id_da_reserva, mensagem_de_erro, status_criado]
 */
function reserva_criar(int $idUsuario, array $area, string $data, string $turno, string $obs): array
{
    $t = reserva_turnos()[$turno];
    $taxa = (float) ($area['taxa_reserva'] ?? 0);
    $status = $taxa > 0 ? 'pendente' : 'confirmada';
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $trava = $pdo->prepare('SELECT status_areas FROM areas_comuns WHERE id_areas = ? FOR UPDATE');
        $trava->execute([(int) $area['id_areas']]);
        if ($trava->fetchColumn() !== 'Ativo') {
            $pdo->rollBack();
            return [null, 'Esta área está em manutenção e não recebe reservas no momento.', null];
        }

        if (reserva_conflito($pdo, (int) $area['id_areas'], $data, $t['inicio'], $t['fim'])) {
            $pdo->rollBack();
            return [null, 'Esse horário já está reservado. Escolha outro turno ou outra data.', null];
        }

        $pdo->prepare(
            'INSERT INTO reservas (id_areas, id_usuarios, data_reserva, horario_inicio, horario_final,
                                   status_reserva, observacoes, valor_base, valor_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            (int) $area['id_areas'], $idUsuario, $data, $t['inicio'], $t['fim'],
            $status, $obs !== '' ? $obs : null, $taxa, $taxa > 0 ? null : 0,
        ]);
        $id = (int) $pdo->lastInsertId();

        $pdo->commit();
        return [$id, null, $status];
    } catch (Throwable $falha) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('reserva_criar: ' . $falha->getMessage());
        return [null, 'Não foi possível registrar a reserva agora. Tente novamente.', null];
    }
}

/**
 * Cancela uma reserva do próprio morador (somente pendente/confirmada que ainda não começou).
 * @return array{0:bool,1:string}  [deu certo, mensagem]
 */
function reserva_cancelar(int $id, int $idUsuario): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();

        $q = $pdo->prepare(
            'SELECT id_reservas, data_reserva, horario_inicio, status_reserva, metodo_pagamento
               FROM reservas WHERE id_reservas = ? AND id_usuarios = ? FOR UPDATE'
        );
        $q->execute([$id, $idUsuario]);
        $reserva = $q->fetch();

        if (!$reserva) {
            $pdo->rollBack();
            return [false, 'Reserva não encontrada.'];
        }
        if (!in_array($reserva['status_reserva'], ['pendente', 'confirmada'], true)) {
            $pdo->rollBack();
            return [false, 'Esta reserva já está cancelada.'];
        }
        if (!reserva_futura($reserva)) {
            $pdo->rollBack();
            return [false, 'Não é possível cancelar uma reserva que já começou ou foi concluída.'];
        }

        $pdo->prepare("UPDATE reservas SET status_reserva = 'cancelada', cancelada_em = NOW() WHERE id_reservas = ?")
            ->execute([$id]);
        $pdo->commit();

        $msg = 'Reserva cancelada. O horário foi liberado para os demais moradores.';
        if ($reserva['status_reserva'] === 'confirmada' && !empty($reserva['metodo_pagamento'])) {
            $msg .= PAGAMENTO_SIMULADO === '1'
                ? ' Como o pagamento era de demonstração, nenhum valor foi cobrado.'
                : ' Para o estorno do pagamento, fale com o suporte.';
        }
        return [true, $msg];
    } catch (Throwable $falha) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('reserva_cancelar: ' . $falha->getMessage());
        return [false, 'Não foi possível cancelar agora. Tente novamente em instantes.'];
    }
}
