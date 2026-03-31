<?php
// ============================================
// RESERVAS
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Reservas';
$acao = $_GET['acao'] ?? 'listar';
$id   = intval($_GET['id'] ?? 0);

// SALVAR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospede_id  = intval($_POST['hospede_id']);
    $quarto_id   = intval($_POST['quarto_id']);
    $data_entrada = $_POST['data_entrada'];
    $data_saida   = $_POST['data_saida'];
    $status       = $_POST['status'];
    $observacoes  = trim($_POST['observacoes'] ?? '');

    if (!$hospede_id || !$quarto_id || empty($data_entrada) || empty($data_saida)) {
        setMensagem('erro', 'Preencha todos os campos obrigatórios.');
    } elseif ($data_saida <= $data_entrada) {
        setMensagem('erro', 'Data de saída deve ser após a data de entrada.');
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE reservas SET hospede_id=?,quarto_id=?,data_entrada=?,data_saida=?,status=?,observacoes=? WHERE id=?");
            $stmt->bind_param("iissssi", $hospede_id,$quarto_id,$data_entrada,$data_saida,$status,$observacoes,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO reservas (hospede_id,quarto_id,data_entrada,data_saida,status,observacoes) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("iissss", $hospede_id,$quarto_id,$data_entrada,$data_saida,$status,$observacoes);
        }
        $stmt->execute();
        setMensagem('sucesso', $id>0?'Reserva atualizada!':'Reserva criada!');
    }
    header('Location: reservas.php');
    exit;
}

// CANCELAR
if ($acao === 'cancelar' && $id > 0) {
    $conn->query("UPDATE reservas SET status='cancelado' WHERE id=$id");
    setMensagem('sucesso','Reserva cancelada.');
    header('Location: reservas.php'); exit;
}

$reserva = null;
if (($acao==='editar'||$acao==='novo') && $id>0) {
    $r = $conn->query("SELECT * FROM reservas WHERE id=$id");
    $reserva = $r->fetch_assoc();
}

$hospedes = $conn->query("SELECT id,nome FROM hospedes ORDER BY nome");
$quartos  = $conn->query("SELECT id,numero,tipo,diaria FROM quartos WHERE status='disponivel' ORDER BY numero");

$reservas = $conn->query("
    SELECT r.*, h.nome as hospede_nome, q.numero as quarto_num, q.tipo, q.diaria
    FROM reservas r
    JOIN hospedes h ON h.id=r.hospede_id
    JOIN quartos q ON q.id=r.quarto_id
    ORDER BY r.data_entrada DESC
    LIMIT 50
");
$conn->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">📅 Reservas</h1>
    <a href="?acao=novo" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-4 py-2 rounded-lg font-medium">+ Nova Reserva</a>
</div>

<!-- Formulário -->
<?php if ($acao==='novo'||$acao==='editar'): ?>
<div class="card p-6 mb-6">
    <h2 class="font-semibold text-gray-700 mb-4"><?= $acao==='editar'?'Editar Reserva':'Nova Reserva' ?></h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Hóspede *</label>
            <select name="hospede_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">Selecione...</option>
                <?php while($h=$hospedes->fetch_assoc()): ?>
                <option value="<?= $h['id'] ?>" <?= ($reserva['hospede_id']??0)==$h['id']?'selected':'' ?>>
                    <?= htmlspecialchars($h['nome']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Quarto *</label>
            <select name="quarto_id" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">Selecione...</option>
                <?php while($q=$quartos->fetch_assoc()): ?>
                <option value="<?= $q['id'] ?>" <?= ($reserva['quarto_id']??0)==$q['id']?'selected':'' ?>>
                    Quarto <?= $q['numero'] ?> (<?= ucfirst($q['tipo']) ?>) — R$ <?= number_format($q['diaria'],2,',','.') ?>/dia
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Data de Entrada *</label>
            <input type="date" name="data_entrada" required value="<?= $reserva['data_entrada']??date('Y-m-d') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Data de Saída *</label>
            <input type="date" name="data_saida" required value="<?= $reserva['data_saida']??'' ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Status</label>
            <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="reservado"  <?= ($reserva['status']??'')==='reservado'?'selected':''?>>Reservado</option>
                <option value="confirmado" <?= ($reserva['status']??'')==='confirmado'?'selected':''?>>Confirmado</option>
                <option value="cancelado"  <?= ($reserva['status']??'')==='cancelado'?'selected':''?>>Cancelado</option>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Observações</label>
            <input type="text" name="observacoes" value="<?= htmlspecialchars($reserva['observacoes']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div class="md:col-span-2 flex gap-3">
            <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium">Salvar</button>
            <a href="reservas.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2 rounded-lg font-medium">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Lista -->
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">#</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Hóspede</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Quarto</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Entrada</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Saída</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Status</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php while($r=$reservas->fetch_assoc()):
            $isHoje = $r['data_entrada'] === date('Y-m-d');
        ?>
            <tr class="hover:bg-gray-50 <?= $isHoje&&$r['status']!='cancelado'?'bg-orange-50':'' ?>">
                <td class="px-4 py-3 text-gray-400">#<?= $r['id'] ?></td>
                <td class="px-4 py-3 font-medium text-gray-800">
                    <?= htmlspecialchars($r['hospede_nome']) ?>
                    <?php if($isHoje&&$r['status']!='cancelado'): ?>
                    <span class="ml-1 text-orange-500 text-xs font-bold">HOJE</span>
                    <?php endif; ?>
                </td>
                <td class="px-4 py-3 text-gray-600">Quarto <?= $r['quarto_num'] ?> (<?= ucfirst($r['tipo']) ?>)</td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y',strtotime($r['data_entrada'])) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= date('d/m/Y',strtotime($r['data_saida'])) ?></td>
                <td class="px-4 py-3">
                    <span class="badge-<?= $r['status'] ?> text-xs px-2 py-1 rounded-full font-medium">
                        <?= ucfirst($r['status']) ?>
                    </span>
                </td>
                <td class="px-4 py-3 text-center text-xs space-x-2">
                    <a href="?acao=editar&id=<?= $r['id'] ?>" class="text-blue-600 hover:underline">Editar</a>
                    <?php if($r['status']!=='cancelado'): ?>
                    <a href="hospedagens.php?acao=checkin&reserva_id=<?= $r['id'] ?>" class="text-green-600 hover:underline">Check-in</a>
                    <a href="#" onclick="confirmarExclusao('?acao=cancelar&id=<?= $r['id'] ?>','Cancelar reserva #<?= $r['id'] ?>?')" class="text-red-500 hover:underline">Cancelar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
