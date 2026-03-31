<?php
// ============================================
// COMPROVANTE DE HOSPEDAGEM (IMPRESSÃO)
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$id = intval($_GET['id'] ?? 0);

if (!$id) { header('Location: hospedagens.php'); exit; }

// Dados do hotel
$cfgs = [];
$rc = $conn->query("SELECT chave,valor FROM configuracoes");
if ($rc) while($row=$rc->fetch_assoc()) $cfgs[$row['chave']] = $row['valor'];
$hotel_nome = $cfgs['hotel_nome'] ?? 'Belle Vue Hotel';
$hotel_end  = $cfgs['hotel_endereco'] ?? '';
$hotel_tel  = $cfgs['hotel_telefone'] ?? '';
$hotel_cnpj = $cfgs['hotel_cnpj'] ?? '';

$r = $conn->query("
    SELECT hp.*, h.nome as hname, h.cpf, h.telefone, h.email,
           q.numero as qnum, q.tipo, q.diaria,
           p.forma_pagamento, p.status as pag_status, p.data_pagamento
    FROM hospedagens hp
    JOIN hospedes h ON h.id=hp.hospede_id
    JOIN quartos q ON q.id=hp.quarto_id
    LEFT JOIN pagamentos p ON p.hospedagem_id=hp.id
    WHERE hp.id=$id
    LIMIT 1
");
$h = $r->fetch_assoc();
$conn->close();
if (!$h) { die('Hospedagem não encontrada.'); }

$checkin = date('d/m/Y H:i', strtotime($h['checkin']));
$checkout = $h['checkout'] ? date('d/m/Y H:i', strtotime($h['checkout'])) : 'Em aberto';
$dias = $h['total_diarias'] ?: max(1, (int)ceil((time()-strtotime($h['checkin']))/86400));
$total = $h['valor_total'] ?: ($dias * $h['diaria']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Comprovante #<?= $id ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-display { font-family: 'Playfair Display', serif; }
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-gray-100 p-8">

<!-- Botões (não aparecem na impressão) -->
<div class="no-print mb-6 flex gap-3">
    <button onclick="window.print()" class="bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-medium">🖨️ Imprimir</button>
    <a href="javascript:history.back()" class="bg-gray-200 text-gray-700 px-5 py-2 rounded-lg text-sm font-medium">← Voltar</a>
</div>

<!-- Comprovante -->
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-lg overflow-hidden">

    <!-- Cabeçalho -->
    <div class="p-8 text-center" style="background: linear-gradient(135deg,#0f4c81,#1e6fa8);">
        <p class="text-4xl mb-2">🏨</p>
        <h1 class="font-display text-white text-2xl font-bold"><?= htmlspecialchars($hotel_nome) ?></h1>
        <p class="text-sky-200 text-sm mt-1">Comprovante de Hospedagem</p>
        <?php if($hotel_end||$hotel_tel): ?>
        <p class="text-sky-300 text-xs mt-1"><?= htmlspecialchars($hotel_end) ?><?= $hotel_tel?" — Tel: $hotel_tel":'' ?></p>
        <?php endif; ?>
        <?php if($hotel_cnpj): ?>
        <p class="text-sky-300 text-xs">CNPJ: <?= htmlspecialchars($hotel_cnpj) ?></p>
        <?php endif; ?>
    </div>

    <!-- Número -->
    <div class="px-8 py-4 bg-sky-50 border-b border-sky-100 flex justify-between items-center">
        <span class="text-gray-500 text-sm">Comprovante Nº</span>
        <span class="font-bold text-gray-800 text-lg">#<?= str_pad($id,6,'0',STR_PAD_LEFT) ?></span>
    </div>

    <div class="p-8">

        <!-- Dados do hóspede -->
        <h2 class="font-semibold text-gray-700 mb-3 text-sm uppercase tracking-wide">Dados do Hóspede</h2>
        <div class="grid grid-cols-2 gap-3 mb-6 text-sm">
            <div>
                <span class="text-gray-400">Nome</span>
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($h['hname']) ?></p>
            </div>
            <div>
                <span class="text-gray-400">CPF/Doc</span>
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($h['cpf'] ?: '—') ?></p>
            </div>
            <div>
                <span class="text-gray-400">Telefone</span>
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($h['telefone'] ?: '—') ?></p>
            </div>
            <div>
                <span class="text-gray-400">E-mail</span>
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($h['email'] ?: '—') ?></p>
            </div>
        </div>

        <!-- Dados da hospedagem -->
        <h2 class="font-semibold text-gray-700 mb-3 text-sm uppercase tracking-wide border-t border-gray-100 pt-5">Hospedagem</h2>
        <div class="grid grid-cols-2 gap-3 mb-6 text-sm">
            <div>
                <span class="text-gray-400">Quarto</span>
                <p class="font-semibold text-gray-800">Quarto <?= $h['qnum'] ?> — <?= ucfirst($h['tipo']) ?></p>
            </div>
            <div>
                <span class="text-gray-400">Diária</span>
                <p class="font-semibold text-gray-800">R$ <?= number_format($h['diaria'],2,',','.') ?></p>
            </div>
            <div>
                <span class="text-gray-400">Check-in</span>
                <p class="font-semibold text-gray-800"><?= $checkin ?></p>
            </div>
            <div>
                <span class="text-gray-400">Check-out</span>
                <p class="font-semibold text-gray-800"><?= $checkout ?></p>
            </div>
            <div>
                <span class="text-gray-400">Total de Diárias</span>
                <p class="font-semibold text-gray-800"><?= $dias ?> dia(s)</p>
            </div>
            <div>
                <span class="text-gray-400">Status</span>
                <p class="font-semibold text-gray-800"><?= ucfirst($h['status']) ?></p>
            </div>
        </div>

        <!-- Pagamento -->
        <div class="border-t border-gray-100 pt-5">
            <h2 class="font-semibold text-gray-700 mb-3 text-sm uppercase tracking-wide">Pagamento</h2>
            <div class="grid grid-cols-2 gap-3 text-sm mb-4">
                <div>
                    <span class="text-gray-400">Forma de Pagamento</span>
                    <p class="font-semibold text-gray-800 capitalize"><?= $h['forma_pagamento'] ? str_replace('_',' ',$h['forma_pagamento']) : 'Pendente' ?></p>
                </div>
                <div>
                    <span class="text-gray-400">Status do Pagamento</span>
                    <p class="font-semibold <?= $h['pag_status']==='pago'?'text-green-700':'text-orange-600' ?>">
                        <?= ucfirst($h['pag_status'] ?? 'Pendente') ?>
                    </p>
                </div>
            </div>

            <!-- Total -->
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 flex justify-between items-center">
                <span class="text-gray-600 font-medium">VALOR TOTAL</span>
                <span class="text-2xl font-bold text-blue-800">R$ <?= number_format($total,2,',','.') ?></span>
            </div>
        </div>

        <!-- Rodapé do comprovante -->
        <div class="mt-8 text-center text-gray-400 text-xs border-t border-gray-100 pt-5">
            <p><?= htmlspecialchars($hotel_nome) ?> — Emitido em <?= date('d/m/Y H:i') ?></p>
            <p class="mt-1">Este documento é um comprovante de hospedagem.</p>
        </div>
    </div>
</div>

</body>
</html>
