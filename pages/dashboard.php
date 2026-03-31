<?php
// ============================================
// DASHBOARD
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Dashboard';

// Contagens de quartos
$r = $conn->query("SELECT status, COUNT(*) as total FROM quartos GROUP BY status");
$quartos = ['disponivel'=>0,'ocupado'=>0,'manutencao'=>0];
while($row=$r->fetch_assoc()) $quartos[$row['status']] = $row['total'];

// Total geral de quartos
$totalQ = array_sum($quartos);

// Reservas de hoje
$hoje = date('Y-m-d');
$r2 = $conn->query("SELECT COUNT(*) as total FROM reservas WHERE data_entrada = '$hoje' AND status != 'cancelado'");
$reservasHoje = $r2->fetch_assoc()['total'];

// Hospedagens ativas
$r3 = $conn->query("SELECT COUNT(*) as total FROM hospedagens WHERE status = 'ativo'");
$hospsAtivas = $r3->fetch_assoc()['total'];

// Receita do mês atual
$mesAtual = date('Y-m');
$r4 = $conn->query("SELECT COALESCE(SUM(valor),0) as total FROM pagamentos WHERE status='pago' AND DATE_FORMAT(data_pagamento,'%Y-%m')='$mesAtual'");
$receitaMes = $r4->fetch_assoc()['total'];

// Reservas do dia (detalhes)
$reservasDia = $conn->query("
    SELECT r.*, h.nome as hospede_nome, q.numero as quarto_num, q.tipo
    FROM reservas r
    JOIN hospedes h ON h.id = r.hospede_id
    JOIN quartos q ON q.id = r.quarto_id
    WHERE r.data_entrada = '$hoje' AND r.status != 'cancelado'
    ORDER BY r.id DESC
");

// Quartos ocupados hoje
$quartosOcupados = $conn->query("
    SELECT q.numero, q.tipo, h.nome as hospede_nome, hp.checkin
    FROM hospedagens hp
    JOIN quartos q ON q.id = hp.quarto_id
    JOIN hospedes h ON h.id = hp.hospede_id
    WHERE hp.status = 'ativo'
    ORDER BY q.numero
");

$conn->close();
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">Dashboard</h1>
    <p class="text-gray-500 text-sm mt-1"><?= date('l, d \d\e F \d\e Y', strtotime($hoje)) ?></p>
</div>

<!-- Links rápidos -->
<div class="flex flex-wrap gap-3 mb-8">
    <a href="hospedagens.php?acao=checkin" class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg font-medium transition">➕ Novo Check-in</a>
    <a href="reservas.php?acao=novo" class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg font-medium transition">📅 Nova Reserva</a>
    <a href="mapa_quartos.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg font-medium transition">🗺️ Mapa de Quartos</a>
    <a href="relatorios.php" class="bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg font-medium transition">📊 Relatórios</a>
</div>

<!-- Cards de resumo -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="card p-5 border-l-4 border-green-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Disponíveis</p>
        <p class="text-3xl font-bold text-green-600 mt-1"><?= $quartos['disponivel'] ?></p>
        <p class="text-xs text-gray-400 mt-1">de <?= $totalQ ?> quartos</p>
    </div>
    <div class="card p-5 border-l-4 border-red-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Ocupados</p>
        <p class="text-3xl font-bold text-red-600 mt-1"><?= $quartos['ocupado'] ?></p>
        <p class="text-xs text-gray-400 mt-1">check-ins ativos</p>
    </div>
    <div class="card p-5 border-l-4 border-blue-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Reservas Hoje</p>
        <p class="text-3xl font-bold text-blue-600 mt-1"><?= $reservasHoje ?></p>
        <?php if($reservasHoje>0): ?>
        <p class="text-xs text-orange-500 mt-1 font-medium">⚠️ Atenção necessária</p>
        <?php else: ?>
        <p class="text-xs text-gray-400 mt-1">sem entradas hoje</p>
        <?php endif; ?>
    </div>
    <div class="card p-5 border-l-4 border-yellow-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Manutenção</p>
        <p class="text-3xl font-bold text-yellow-600 mt-1"><?= $quartos['manutencao'] ?></p>
        <p class="text-xs text-gray-400 mt-1">fora de uso</p>
    </div>
    <div class="card p-5 border-l-4 border-emerald-400 md:col-span-2 lg:col-span-1">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Receita do Mês</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">R$ <?= number_format($receitaMes,2,',','.') ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= date('F/Y') ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Reservas do dia -->
    <div class="card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-700">📅 Reservas de Hoje</h2>
            <?php if($reservasHoje>0): ?>
            <span class="bg-orange-100 text-orange-700 text-xs px-2 py-1 rounded-full font-medium">
                <?= $reservasHoje ?> entrada(s)
            </span>
            <?php endif; ?>
        </div>
        <?php if($reservasDia->num_rows === 0): ?>
        <p class="text-gray-400 text-sm text-center py-6">Nenhuma reserva para hoje</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php while($res=$reservasDia->fetch_assoc()): ?>
            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg border border-blue-100">
                <div>
                    <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($res['hospede_nome']) ?></p>
                    <p class="text-xs text-gray-500">Quarto <?= $res['quarto_num'] ?> (<?= ucfirst($res['tipo']) ?>)</p>
                </div>
                <div class="text-right">
                    <span class="badge-<?= $res['status'] ?> text-xs px-2 py-1 rounded-full font-medium">
                        <?= ucfirst($res['status']) ?>
                    </span>
                    <p class="text-xs text-gray-400 mt-1">Saída: <?= date('d/m', strtotime($res['data_saida'])) ?></p>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Quartos ocupados -->
    <div class="card p-6">
        <h2 class="font-semibold text-gray-700 mb-4">🔴 Quartos Ocupados</h2>
        <?php if($quartosOcupados->num_rows === 0): ?>
        <p class="text-gray-400 text-sm text-center py-6">Nenhum quarto ocupado</p>
        <?php else: ?>
        <div class="space-y-3">
            <?php while($q=$quartosOcupados->fetch_assoc()): ?>
            <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg border border-red-100">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-red-200 rounded-lg flex items-center justify-center text-red-700 font-bold text-xs">
                        <?= $q['numero'] ?>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($q['hospede_nome']) ?></p>
                        <p class="text-xs text-gray-500"><?= ucfirst($q['tipo']) ?> • Check-in: <?= date('d/m H:i', strtotime($q['checkin'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
