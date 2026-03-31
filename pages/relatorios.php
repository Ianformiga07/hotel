<?php
// ============================================
// RELATÓRIOS
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Relatórios';

// Filtro de período
$mes  = intval($_GET['mes']  ?? date('m'));
$ano  = intval($_GET['ano']  ?? date('Y'));
$ini  = "$ano-$mes-01";
$fim  = date('Y-m-t', strtotime($ini));

// Receita total do período
$r = $conn->query("
    SELECT COALESCE(SUM(valor),0) as total, COUNT(*) as qtd
    FROM pagamentos
    WHERE status='pago' AND DATE(data_pagamento) BETWEEN '$ini' AND '$fim'
");
$receita = $r->fetch_assoc();

// Receita pendente
$r2 = $conn->query("
    SELECT COALESCE(SUM(valor),0) as total, COUNT(*) as qtd
    FROM pagamentos
    WHERE status='pendente' AND DATE(criado_em) BETWEEN '$ini' AND '$fim'
");
$pendente = $r2->fetch_assoc();

// Check-ins no período
$r3 = $conn->query("
    SELECT COUNT(*) as total FROM hospedagens
    WHERE DATE(checkin) BETWEEN '$ini' AND '$fim'
");
$checkins = $r3->fetch_assoc()['total'];

// Check-outs no período
$r4 = $conn->query("
    SELECT COUNT(*) as total FROM hospedagens
    WHERE DATE(checkout) BETWEEN '$ini' AND '$fim' AND status='finalizado'
");
$checkouts = $r4->fetch_assoc()['total'];

// Receita por forma de pagamento
$formas = $conn->query("
    SELECT forma_pagamento, SUM(valor) as total, COUNT(*) as qtd
    FROM pagamentos
    WHERE status='pago' AND DATE(data_pagamento) BETWEEN '$ini' AND '$fim'
    GROUP BY forma_pagamento ORDER BY total DESC
");

// Top hóspedes (mais estadias)
$topHospedes = $conn->query("
    SELECT h.nome, COUNT(hp.id) as estadias, COALESCE(SUM(hp.valor_total),0) as total_gasto
    FROM hospedes h
    JOIN hospedagens hp ON hp.hospede_id=h.id
    WHERE DATE(hp.checkin) BETWEEN '$ini' AND '$fim'
    GROUP BY h.id, h.nome
    ORDER BY estadias DESC LIMIT 5
");

// Ocupação por tipo de quarto
$porTipo = $conn->query("
    SELECT q.tipo, COUNT(hp.id) as hospedagens, COALESCE(SUM(hp.valor_total),0) as receita
    FROM quartos q
    LEFT JOIN hospedagens hp ON hp.quarto_id=q.id AND DATE(hp.checkin) BETWEEN '$ini' AND '$fim'
    GROUP BY q.tipo ORDER BY receita DESC
");

// Últimas hospedagens pagas do período
$ultimas = $conn->query("
    SELECT hp.*, h.nome as hname, q.numero as qnum, q.tipo, p.forma_pagamento, p.valor as pago
    FROM hospedagens hp
    JOIN hospedes h ON h.id=hp.hospede_id
    JOIN quartos q ON q.id=hp.quarto_id
    LEFT JOIN pagamentos p ON p.hospedagem_id=hp.id AND p.status='pago'
    WHERE DATE(hp.checkin) BETWEEN '$ini' AND '$fim'
    ORDER BY hp.checkin DESC LIMIT 20
");

// Meses para seleção
$meses = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',
          7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];

$conn->close();
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">📊 Relatórios</h1>
    <button onclick="window.print()" class="no-print bg-blue-700 hover:bg-blue-800 text-white text-sm px-4 py-2 rounded-lg font-medium">
        🖨️ Imprimir Relatório
    </button>
</div>

<!-- Filtro de período -->
<div class="card p-4 mb-6 no-print">
    <form method="GET" class="flex items-end gap-4 flex-wrap">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Mês</label>
            <select name="mes" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <?php foreach($meses as $n=>$nm): ?>
                <option value="<?= $n ?>" <?= $n==$mes?'selected':'' ?>><?= $nm ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Ano</label>
            <select name="ano" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
                <option value="<?= $y ?>" <?= $y==$ano?'selected':'' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="bg-blue-700 text-white text-sm px-4 py-2 rounded-lg font-medium">Filtrar</button>
    </form>
</div>

<div class="mb-4 text-sm text-gray-500">
    Período: <strong><?= $meses[$mes] ?> / <?= $ano ?></strong>
    (<?= date('d/m/Y',strtotime($ini)) ?> a <?= date('d/m/Y',strtotime($fim)) ?>)
</div>

<!-- Cards de resumo -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="card p-5 border-l-4 border-green-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Receita Paga</p>
        <p class="text-2xl font-bold text-green-600 mt-1">R$ <?= number_format($receita['total'],2,',','.') ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= $receita['qtd'] ?> pagamento(s)</p>
    </div>
    <div class="card p-5 border-l-4 border-orange-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Pendente</p>
        <p class="text-2xl font-bold text-orange-600 mt-1">R$ <?= number_format($pendente['total'],2,',','.') ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= $pendente['qtd'] ?> em aberto</p>
    </div>
    <div class="card p-5 border-l-4 border-blue-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Check-ins</p>
        <p class="text-2xl font-bold text-blue-600 mt-1"><?= $checkins ?></p>
        <p class="text-xs text-gray-400 mt-1">entradas no período</p>
    </div>
    <div class="card p-5 border-l-4 border-purple-400">
        <p class="text-xs text-gray-500 uppercase tracking-wide font-medium">Check-outs</p>
        <p class="text-2xl font-bold text-purple-600 mt-1"><?= $checkouts ?></p>
        <p class="text-xs text-gray-400 mt-1">saídas no período</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

    <!-- Formas de pagamento -->
    <div class="card p-5">
        <h2 class="font-semibold text-gray-700 mb-4 text-sm">💳 Por Forma de Pagamento</h2>
        <?php
        $nomes_forma = ['dinheiro'=>'Dinheiro','cartao_credito'=>'Cartão Crédito',
                        'cartao_debito'=>'Cartão Débito','pix'=>'PIX','transferencia'=>'Transferência'];
        $count = 0;
        while($f=$formas->fetch_assoc()): $count++;
        ?>
        <div class="flex justify-between items-center py-2 border-b border-gray-50 text-sm last:border-0">
            <span class="text-gray-600"><?= $nomes_forma[$f['forma_pagamento']] ?? $f['forma_pagamento'] ?></span>
            <div class="text-right">
                <span class="font-medium text-gray-800">R$ <?= number_format($f['total'],2,',','.') ?></span>
                <span class="text-xs text-gray-400 ml-1">(<?= $f['qtd'] ?>x)</span>
            </div>
        </div>
        <?php endwhile;
        if($count===0): echo '<p class="text-gray-400 text-sm text-center py-4">Sem dados no período</p>'; endif; ?>
    </div>

    <!-- Por tipo de quarto -->
    <div class="card p-5">
        <h2 class="font-semibold text-gray-700 mb-4 text-sm">🛏️ Por Tipo de Quarto</h2>
        <?php while($t=$porTipo->fetch_assoc()): ?>
        <div class="flex justify-between items-center py-2 border-b border-gray-50 text-sm last:border-0">
            <span class="text-gray-600 capitalize"><?= $t['tipo'] ?></span>
            <div class="text-right">
                <span class="font-medium text-gray-800">R$ <?= number_format($t['receita'],2,',','.') ?></span>
                <span class="text-xs text-gray-400 ml-1">(<?= $t['hospedagens'] ?>x)</span>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- Top hóspedes -->
    <div class="card p-5">
        <h2 class="font-semibold text-gray-700 mb-4 text-sm">⭐ Top Hóspedes</h2>
        <?php
        $rank=0;
        while($h=$topHospedes->fetch_assoc()): $rank++;
        ?>
        <div class="flex items-center gap-3 py-2 border-b border-gray-50 text-sm last:border-0">
            <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 text-xs flex items-center justify-center font-bold"><?= $rank ?></span>
            <div class="flex-1 min-w-0">
                <p class="font-medium text-gray-800 truncate"><?= htmlspecialchars($h['nome']) ?></p>
                <p class="text-xs text-gray-400"><?= $h['estadias'] ?> estadia(s)</p>
            </div>
            <span class="text-gray-700 font-medium">R$ <?= number_format($h['total_gasto'],2,',','.') ?></span>
        </div>
        <?php endwhile;
        if($rank===0): echo '<p class="text-gray-400 text-sm text-center py-4">Sem dados no período</p>'; endif; ?>
    </div>
</div>

<!-- Tabela detalhada -->
<div class="card overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-100">
        <h2 class="font-semibold text-gray-700 text-sm">📋 Hospedagens do Período</h2>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Hóspede</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Quarto</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Check-in</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Check-out</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Diárias</th>
                <th class="px-4 py-3 text-right text-gray-500 font-medium">Total</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Pagamento</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php
        $totalGeral = 0;
        $rows = [];
        while($u=$ultimas->fetch_assoc()) $rows[] = $u;
        foreach($rows as $u):
            $totalGeral += $u['pago'] ?? 0;
        ?>
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($u['hname']) ?></td>
                <td class="px-4 py-3 text-gray-600">Quarto <?= $u['qnum'] ?> <span class="text-gray-400 capitalize">(<?= $u['tipo'] ?>)</span></td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y',strtotime($u['checkin'])) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= $u['checkout'] ? date('d/m/Y',strtotime($u['checkout'])) : '—' ?></td>
                <td class="px-4 py-3 text-center text-gray-700"><?= $u['total_diarias'] ?? '—' ?></td>
                <td class="px-4 py-3 text-right font-medium text-gray-800">
                    <?= $u['valor_total'] ? 'R$ '.number_format($u['valor_total'],2,',','.') : '—' ?>
                </td>
                <td class="px-4 py-3 text-gray-500 capitalize text-xs">
                    <?= $u['forma_pagamento'] ? str_replace('_',' ',$u['forma_pagamento']) : '<span class="text-orange-500">pendente</span>' ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if(empty($rows)): ?>
        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">Nenhuma hospedagem no período</td></tr>
        <?php endif; ?>
        </tbody>
        <?php if(!empty($rows)): ?>
        <tfoot class="bg-blue-50 border-t-2 border-blue-200">
            <tr>
                <td colspan="5" class="px-4 py-3 text-right font-semibold text-blue-800 text-sm">TOTAL RECEBIDO NO PERÍODO:</td>
                <td class="px-4 py-3 text-right font-bold text-blue-900">R$ <?= number_format($receita['total'],2,',','.') ?></td>
                <td></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
