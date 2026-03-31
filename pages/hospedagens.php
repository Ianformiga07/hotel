<?php
// ============================================
// HOSPEDAGENS — CHECK-IN / CHECK-OUT
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Hospedagens';
$acao = $_GET['acao'] ?? 'listar';
$id   = intval($_GET['id'] ?? 0);
$reserva_id = intval($_GET['reserva_id'] ?? 0);

// ---- CHECK-IN ----
if ($acao === 'checkin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $h_id = intval($_POST['hospede_id']);
    $q_id = intval($_POST['quarto_id']);
    $res_id = intval($_POST['reserva_id']) ?: null;
    $checkin = date('Y-m-d H:i:s');

    // Ocupa o quarto
    $conn->query("UPDATE quartos SET status='ocupado' WHERE id=$q_id");

    $stmt = $conn->prepare("INSERT INTO hospedagens (reserva_id,hospede_id,quarto_id,checkin,status) VALUES (?,?,?,?,?)");
    $status_h = 'ativo';
    $stmt->bind_param("iiiss", $res_id,$h_id,$q_id,$checkin,$status_h);
    $stmt->execute();

    // Atualiza reserva para confirmado, se houver
    if ($res_id) $conn->query("UPDATE reservas SET status='confirmado' WHERE id=$res_id");

    setMensagem('sucesso','Check-in realizado!');
    header('Location: hospedagens.php'); exit;
}

// ---- CHECK-OUT ----
if ($acao === 'checkout' && $id > 0) {
    $r = $conn->query("SELECT h.*,q.diaria FROM hospedagens h JOIN quartos q ON q.id=h.quarto_id WHERE h.id=$id");
    $hosp = $r->fetch_assoc();

    if ($hosp && $hosp['status']==='ativo') {
        $checkout = date('Y-m-d H:i:s');
        $entrada  = new DateTime($hosp['checkin']);
        $saida    = new DateTime($checkout);
        $diff     = $entrada->diff($saida);
        $dias     = max(1, $diff->days); // Mínimo 1 diária
        $total    = $dias * $hosp['diaria'];

        $stmt = $conn->prepare("UPDATE hospedagens SET checkout=?,total_diarias=?,valor_total=?,status='finalizado' WHERE id=?");
        $stmt->bind_param("sddi", $checkout,$dias,$total,$id);
        $stmt->execute();

        // Libera quarto
        $conn->query("UPDATE quartos SET status='disponivel' WHERE id=".$hosp['quarto_id']);

        // Cria pagamento pendente
        $stmt2 = $conn->prepare("INSERT INTO pagamentos (hospedagem_id,valor,forma_pagamento,status) VALUES (?,'$total','dinheiro','pendente')");
        $stmt2->bind_param("i",$id);
        $stmt2->execute();

        setMensagem('sucesso',"Check-out realizado! Total: R$ ".number_format($total,2,',','.'));
        header("Location: pagamentos.php?hosp_id=$id"); exit;
    }
}

// ---- FORMULÁRIO CHECK-IN ----
$reserva = null;
$hospedes = $conn->query("SELECT id,nome FROM hospedes ORDER BY nome");
$quartos_disp = $conn->query("SELECT id,numero,tipo,diaria FROM quartos WHERE status='disponivel' ORDER BY numero");

if ($reserva_id > 0) {
    $r = $conn->query("SELECT r.*,h.nome as hname,q.numero as qnum,q.id as qid FROM reservas r JOIN hospedes h ON h.id=r.hospede_id JOIN quartos q ON q.id=r.quarto_id WHERE r.id=$reserva_id");
    $reserva = $r->fetch_assoc();
}

// Listar hospedagens ativas
$ativas = $conn->query("
    SELECT hp.*, h.nome as hospede_nome, q.numero as quarto_num, q.tipo, q.diaria
    FROM hospedagens hp
    JOIN hospedes h ON h.id=hp.hospede_id
    JOIN quartos q ON q.id=hp.quarto_id
    WHERE hp.status='ativo'
    ORDER BY hp.checkin DESC
");

// Histórico (finalizadas)
$historico = $conn->query("
    SELECT hp.*, h.nome as hospede_nome, q.numero as quarto_num, q.tipo
    FROM hospedagens hp
    JOIN hospedes h ON h.id=hp.hospede_id
    JOIN quartos q ON q.id=hp.quarto_id
    WHERE hp.status='finalizado'
    ORDER BY hp.checkout DESC LIMIT 20
");
$conn->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">🏨 Hospedagens</h1>
    <a href="?acao=checkin" class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg font-medium">+ Novo Check-in</a>
</div>

<!-- Formulário Check-in -->
<?php if ($acao==='checkin'): ?>
<div class="card p-6 mb-6">
    <h2 class="font-semibold text-gray-700 mb-4">✅ Realizar Check-in</h2>
    <form method="POST" action="?acao=checkin" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="hidden" name="reserva_id" value="<?= $reserva_id ?>">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Hóspede *</label>
            <select name="hospede_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">Selecione...</option>
                <?php while($h=$hospedes->fetch_assoc()): ?>
                <option value="<?= $h['id'] ?>" <?= ($reserva['hospede_id']??0)==$h['id']?'selected':''?>>
                    <?= htmlspecialchars($h['nome']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Quarto *</label>
            <select name="quarto_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">Selecione...</option>
                <?php while($q=$quartos_disp->fetch_assoc()): ?>
                <option value="<?= $q['id'] ?>" <?= ($reserva['qid']??0)==$q['id']?'selected':''?>>
                    Quarto <?= $q['numero'] ?> (<?= ucfirst($q['tipo']) ?>) — R$ <?= number_format($q['diaria'],2,',','.') ?>/dia
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="md:col-span-2 flex gap-3">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm px-5 py-2 rounded-lg font-medium">Confirmar Check-in</button>
            <a href="hospedagens.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2 rounded-lg font-medium">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Hospedagens Ativas -->
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-3 bg-green-50 border-b border-green-100">
        <h2 class="font-semibold text-green-800 text-sm">🟢 Hospedagens Ativas</h2>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Hóspede</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Quarto</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Check-in</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Diárias (até hoje)</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php
        $count=0;
        while($h=$ativas->fetch_assoc()):
            $count++;
            $dias = max(1, (int)((time() - strtotime($h['checkin'])) / 86400) ?: 1);
            $subtotal = $dias * $h['diaria'];
        ?>
            <tr class="hover:bg-gray-50 bg-green-50/30">
                <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($h['hospede_nome']) ?></td>
                <td class="px-4 py-3 text-gray-600">Quarto <?= $h['quarto_num'] ?> (<?= ucfirst($h['tipo']) ?>)</td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y H:i',strtotime($h['checkin'])) ?></td>
                <td class="px-4 py-3 text-gray-700 font-medium">
                    <?= $dias ?> dia(s) ≈ R$ <?= number_format($subtotal,2,',','.') ?>
                </td>
                <td class="px-4 py-3 text-center space-x-2 text-xs">
                    <a href="comprovante.php?id=<?= $h['id'] ?>" target="_blank" class="text-blue-600 hover:underline">Comprovante</a>
                    <a href="#" onclick="confirmarExclusao('?acao=checkout&id=<?= $h['id'] ?>','Realizar checkout do hóspede <?= addslashes($h['hospede_nome']) ?>?')" class="text-orange-600 hover:underline font-medium">Check-out</a>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if($count===0): ?><tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Nenhuma hospedagem ativa</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Histórico -->
<div class="card overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 border-b border-gray-100">
        <h2 class="font-semibold text-gray-600 text-sm">📋 Histórico (últimas 20)</h2>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Hóspede</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Quarto</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Check-in</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Check-out</th>
                <th class="px-4 py-3 text-right text-gray-500 font-medium">Total</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php while($h=$historico->fetch_assoc()): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($h['hospede_nome']) ?></td>
                <td class="px-4 py-3 text-gray-600">Quarto <?= $h['quarto_num'] ?></td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y',strtotime($h['checkin'])) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y',strtotime($h['checkout'])) ?></td>
                <td class="px-4 py-3 text-right font-medium text-gray-800">R$ <?= number_format($h['valor_total'],2,',','.') ?></td>
                <td class="px-4 py-3 text-center">
                    <a href="comprovante.php?id=<?= $h['id'] ?>" target="_blank" class="text-blue-600 hover:underline text-xs">Comprovante</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
