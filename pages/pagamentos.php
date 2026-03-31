<?php
// ============================================
// PAGAMENTOS
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Pagamentos';
$hosp_id = intval($_GET['hosp_id'] ?? 0);

// REGISTRAR PAGAMENTO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pag_id = intval($_POST['pagamento_id']);
    $forma  = $_POST['forma_pagamento'];
    $obs    = trim($_POST['observacoes'] ?? '');
    $agora  = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("UPDATE pagamentos SET forma_pagamento=?, status='pago', data_pagamento=?, observacoes=? WHERE id=?");
    $stmt->bind_param("sssi", $forma, $agora, $obs, $pag_id);
    $ok = $stmt->execute();
    $affected = $conn->affected_rows;
    $stmt->close();
    $conn->close();

    if ($ok && $affected > 0) {
        setMensagem('sucesso', 'Pagamento registrado com sucesso!');
    } else {
        setMensagem('erro', 'Erro ao registrar pagamento. Tente novamente.');
    }
    header('Location: pagamentos.php'); exit;
}

// Pagamento específico em destaque (após checkout)
$pag_destaque = null;
if ($hosp_id > 0) {
    $r = $conn->query("
        SELECT p.*, h.nome as hname, q.numero as qnum,
               hp.checkin, hp.checkout, hp.total_diarias
        FROM pagamentos p
        JOIN hospedagens hp ON hp.id = p.hospedagem_id
        JOIN hospedes h ON h.id = hp.hospede_id
        JOIN quartos q ON q.id = hp.quarto_id
        WHERE p.hospedagem_id = $hosp_id AND p.status = 'pendente'
        LIMIT 1
    ");
    $pag_destaque = $r ? $r->fetch_assoc() : null;
}

// Listar todos
$pagamentos = $conn->query("
    SELECT p.*, h.nome as hname, q.numero as qnum
    FROM pagamentos p
    JOIN hospedagens hp ON hp.id = p.hospedagem_id
    JOIN hospedes h ON h.id = hp.hospede_id
    JOIN quartos q ON q.id = hp.quarto_id
    ORDER BY p.criado_em DESC
    LIMIT 100
");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">💰 Pagamentos</h1>
</div>

<!-- Destaque: Pagar agora (vindo do checkout) -->
<?php if ($pag_destaque): ?>
<div class="card p-6 mb-6 border-2 border-orange-300 bg-orange-50">
    <h2 class="font-semibold text-orange-800 mb-4">💳 Registrar Pagamento</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4 text-sm">
        <div><span class="text-gray-500">Hóspede:</span><br><strong><?= htmlspecialchars($pag_destaque['hname']) ?></strong></div>
        <div><span class="text-gray-500">Quarto:</span><br><strong><?= $pag_destaque['qnum'] ?></strong></div>
        <div><span class="text-gray-500">Diárias:</span><br><strong><?= $pag_destaque['total_diarias'] ?> dia(s)</strong></div>
        <div><span class="text-gray-500">Total:</span><br><strong class="text-green-700 text-lg">R$ <?= number_format($pag_destaque['valor'], 2, ',', '.') ?></strong></div>
    </div>
    <form method="POST" class="flex flex-wrap gap-3 items-end">
        <input type="hidden" name="pagamento_id" value="<?= $pag_destaque['id'] ?>">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Forma de Pagamento</label>
            <select name="forma_pagamento" required class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="dinheiro">Dinheiro</option>
                <option value="cartao_credito">Cartão de Crédito</option>
                <option value="cartao_debito">Cartão de Débito</option>
                <option value="pix">PIX</option>
                <option value="transferencia">Transferência</option>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Observações</label>
            <input type="text" name="observacoes" placeholder="Opcional..."
                class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm px-5 py-2 rounded-lg font-medium">
            ✅ Confirmar Pagamento
        </button>
    </form>
</div>
<?php endif; ?>

<!-- Lista de pagamentos -->
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">#</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Hóspede</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Quarto</th>
                <th class="px-4 py-3 text-right text-gray-500 font-medium">Valor</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Forma</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Status</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Data</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ação</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php
        $temRegistros = false;
        while ($p = $pagamentos->fetch_assoc()):
            $temRegistros = true;
        ?>
            <tr class="hover:bg-gray-50 <?= $p['status'] === 'pendente' ? 'bg-orange-50/50' : '' ?>">
                <td class="px-4 py-3 text-gray-400">#<?= $p['id'] ?></td>
                <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($p['hname']) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= $p['qnum'] ?></td>
                <td class="px-4 py-3 text-right font-medium text-gray-800">R$ <?= number_format($p['valor'], 2, ',', '.') ?></td>
                <td class="px-4 py-3 text-gray-600 capitalize"><?= str_replace('_', ' ', $p['forma_pagamento'] ?? '—') ?></td>
                <td class="px-4 py-3">
                    <span class="badge-<?= $p['status'] ?> text-xs px-2 py-1 rounded-full font-medium">
                        <?= ucfirst($p['status']) ?>
                    </span>
                </td>
                <td class="px-4 py-3 text-gray-600">
                    <?= $p['data_pagamento'] ? date('d/m/Y H:i', strtotime($p['data_pagamento'])) : '—' ?>
                </td>
                <td class="px-4 py-3 text-center">
                    <?php if ($p['status'] === 'pendente'): ?>
                    <form method="POST" class="flex flex-col gap-1 items-center">
                        <input type="hidden" name="pagamento_id" value="<?= $p['id'] ?>">
                        <select name="forma_pagamento" required
                            class="border border-gray-200 rounded px-2 py-1 text-xs w-full focus:outline-none focus:ring-1 focus:ring-blue-400">
                            <option value="dinheiro">Dinheiro</option>
                            <option value="cartao_credito">Cartão Crédito</option>
                            <option value="cartao_debito">Cartão Débito</option>
                            <option value="pix">PIX</option>
                            <option value="transferencia">Transferência</option>
                        </select>
                        <button type="submit"
                            class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1 rounded font-medium w-full mt-1">
                            ✅ Pagar
                        </button>
                    </form>
                    <?php else: ?>
                    <a href="comprovante.php?id=<?= $p['hospedagem_id'] ?>" target="_blank"
                        class="text-blue-600 hover:underline text-xs">🧾 Recibo</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$temRegistros): ?>
            <tr>
                <td colspan="8" class="px-4 py-8 text-center text-gray-400">Nenhum pagamento encontrado.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$conn->close();
require_once __DIR__ . '/../includes/footer.php';
?>
