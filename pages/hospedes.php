<?php
// ============================================
// HÓSPEDES
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Hóspedes';
$acao = $_GET['acao'] ?? 'listar';
$id   = intval($_GET['id'] ?? 0);

// SALVAR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome']);
    $cpf      = trim($_POST['cpf'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email    = trim($_POST['email'] ?? '');

    if (empty($nome)) {
        setMensagem('erro', 'Nome é obrigatório.');
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hospedes SET nome=?,cpf=?,telefone=?,email=? WHERE id=?");
            $stmt->bind_param("ssssi", $nome,$cpf,$telefone,$email,$id);
        } else {
            $stmt = $conn->prepare("INSERT INTO hospedes (nome,cpf,telefone,email) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss", $nome,$cpf,$telefone,$email);
        }
        $stmt->execute();
        setMensagem('sucesso', $id>0 ? 'Hóspede atualizado!' : 'Hóspede cadastrado!');
    }
    header('Location: hospedes.php');
    exit;
}

// EXCLUIR
if ($acao === 'excluir' && $id > 0) {
    $conn->query("DELETE FROM hospedes WHERE id=$id");
    setMensagem('sucesso', 'Hóspede excluído.');
    header('Location: hospedes.php');
    exit;
}

$hospede = null;
if ($acao === 'editar' && $id > 0) {
    $r = $conn->query("SELECT * FROM hospedes WHERE id=$id");
    $hospede = $r->fetch_assoc();
}

// Busca
$busca = trim($_GET['busca'] ?? '');
$where = $busca ? "WHERE nome LIKE '%$busca%' OR cpf LIKE '%$busca%'" : '';
$hospedes = $conn->query("SELECT * FROM hospedes $where ORDER BY nome");
$conn->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">👤 Hóspedes</h1>
    <a href="?acao=novo" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-4 py-2 rounded-lg font-medium">+ Novo Hóspede</a>
</div>

<!-- Formulário -->
<?php if ($acao === 'novo' || $acao === 'editar'): ?>
<div class="card p-6 mb-6">
    <h2 class="font-semibold text-gray-700 mb-4"><?= $acao==='editar'?'Editar Hóspede':'Novo Hóspede' ?></h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 font-medium mb-1">Nome Completo *</label>
            <input type="text" name="nome" required value="<?= htmlspecialchars($hospede['nome']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">CPF / Documento</label>
            <input type="text" name="cpf" value="<?= htmlspecialchars($hospede['cpf']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Telefone</label>
            <input type="text" name="telefone" value="<?= htmlspecialchars($hospede['telefone']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 font-medium mb-1">E-mail</label>
            <input type="email" name="email" value="<?= htmlspecialchars($hospede['email']??'') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div class="md:col-span-2 flex gap-3">
            <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium">Salvar</button>
            <a href="hospedes.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2 rounded-lg font-medium">Cancelar</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Busca -->
<form method="GET" class="mb-4 flex gap-2">
    <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Buscar por nome ou CPF..."
        class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg">Buscar</button>
    <?php if($busca): ?><a href="hospedes.php" class="bg-gray-100 text-gray-500 text-sm px-4 py-2 rounded-lg">Limpar</a><?php endif; ?>
</form>

<!-- Lista -->
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Nome</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">CPF/Doc</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">Telefone</th>
                <th class="px-4 py-3 text-left text-gray-500 font-medium">E-mail</th>
                <th class="px-4 py-3 text-center text-gray-500 font-medium">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
        <?php while($h=$hospedes->fetch_assoc()): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($h['nome']) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($h['cpf']) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($h['telefone']) ?></td>
                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($h['email']) ?></td>
                <td class="px-4 py-3 text-center">
                    <a href="?acao=editar&id=<?= $h['id'] ?>" class="text-blue-600 hover:underline mr-3">Editar</a>
                    <a href="#" onclick="confirmarExclusao('?acao=excluir&id=<?= $h['id'] ?>','Excluir hóspede <?= addslashes($h['nome']) ?>?')" class="text-red-500 hover:underline">Excluir</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
