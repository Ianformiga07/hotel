<?php
// ============================================
// QUARTOS
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Quartos';
$acao = $_GET['acao'] ?? 'listar';
$id   = intval($_GET['id'] ?? 0);

// SALVAR (novo ou editar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero  = trim($_POST['numero']);
    $tipo    = $_POST['tipo'];
    $diaria  = floatval($_POST['diaria']);
    $status  = $_POST['status'];
    $descricao = trim($_POST['descricao'] ?? '');

    if (empty($numero) || $diaria <= 0) {
        setMensagem('erro', 'Número do quarto e diária são obrigatórios.');
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE quartos SET numero=?,tipo=?,diaria=?,status=?,descricao=? WHERE id=?");
            $stmt->bind_param("ssdssi", $numero,$tipo,$diaria,$status,$descricao,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO quartos (numero,tipo,diaria,status,descricao) VALUES (?,?,?,?,?)");
            $stmt->bind_param("ssdss", $numero,$tipo,$diaria,$status,$descricao);
        }
        if ($stmt->execute()) {
            setMensagem('sucesso', $id>0 ? 'Quarto atualizado!' : 'Quarto cadastrado!');
        } else {
            setMensagem('erro', 'Erro: número do quarto já existe.');
        }
    }
    header('Location: quartos.php');
    exit;
}

// EXCLUIR
if ($acao === 'excluir' && $id > 0) {
    $conn->query("DELETE FROM quartos WHERE id=$id");
    setMensagem('sucesso', 'Quarto excluído.');
    header('Location: quartos.php');
    exit;
}

// Buscar quarto para edição
$quarto = null;
if ($acao === 'editar' && $id > 0) {
    $r = $conn->query("SELECT * FROM quartos WHERE id=$id");
    $quarto = $r->fetch_assoc();
}

// Listar quartos
$quartos = $conn->query("SELECT * FROM quartos ORDER BY numero");
$conn->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">🛏️ Quartos</h1>
    <a href="?acao=novo" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-4 py-2 rounded-lg font-medium transition">
        + Novo Quarto
    </a>
</div>

<!-- Formulário (novo/editar) -->
<?php if ($acao === 'novo' || $acao === 'editar'): ?>
<div class="card p-6 mb-6">
    <h2 class="font-semibold text-gray-700 mb-4"><?= $acao==='editar' ? 'Editar Quarto' : 'Novo Quarto' ?></h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="hidden" name="id" value="<?= $quarto['id'] ?? 0 ?>">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Número do Quarto *</label>
            <input type="text" name="numero" required value="<?= htmlspecialchars($quarto['numero']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Tipo *</label>
            <select name="tipo" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="simples" <?= ($quarto['tipo']??'')==='simples'?'selected':'' ?>>Simples</option>
                <option value="casal"   <?= ($quarto['tipo']??'')==='casal'?'selected':'' ?>>Casal</option>
                <option value="luxo"    <?= ($quarto['tipo']??'')==='luxo'?'selected':'' ?>>Luxo</option>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Diária (R$) *</label>
            <input type="number" name="diaria" step="0.01" min="0" required value="<?= $quarto['diaria']??'' ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Status</label>
            <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="disponivel"  <?= ($quarto['status']??'')==='disponivel'?'selected':'' ?>>Disponível</option>
                <option value="ocupado"     <?= ($quarto['status']??'')==='ocupado'?'selected':'' ?>>Ocupado</option>
                <option value="manutencao"  <?= ($quarto['status']??'')==='manutencao'?'selected':'' ?>>Manutenção</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 font-medium mb-1">Descrição</label>
            <textarea name="descricao" rows="2"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
            ><?= htmlspecialchars($quarto['descricao']??'') ?></textarea>
        </div>
        <div class="md:col-span-2 flex gap-3">
            <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium transition">Salvar</button>
            <a href="quartos.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2 rounded-lg font-medium transition">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Lista de quartos -->
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Nº</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Tipo</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Diária</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Status</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Descrição</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php while($q=$quartos->fetch_assoc()): ?>
            <tr class="hover:bg-gray-50 <?= $q['status']==='ocupado'?'bg-red-50':'' ?>">
                <td class="px-4 py-3 font-bold text-gray-800"><?= htmlspecialchars($q['numero']) ?></td>
                <td class="px-4 py-3 text-gray-600 capitalize"><?= $q['tipo'] ?></td>
                <td class="px-4 py-3 text-gray-700 font-medium">R$ <?= number_format($q['diaria'],2,',','.') ?></td>
                <td class="px-4 py-3">
                    <span class="badge-<?= $q['status'] ?> text-xs px-2 py-1 rounded-full font-medium">
                        <?= ucfirst($q['status']) ?>
                    </span>
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs"><?= htmlspecialchars($q['descricao']) ?></td>
                <td class="px-4 py-3 text-center">
                    <a href="?acao=editar&id=<?= $q['id'] ?>" class="text-blue-600 hover:underline mr-3">Editar</a>
                    <a href="#" onclick="confirmarExclusao('?acao=excluir&id=<?= $q['id'] ?>','Excluir quarto <?= $q['numero'] ?>?')" class="text-red-500 hover:underline">Excluir</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
