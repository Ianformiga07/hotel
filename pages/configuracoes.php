<?php
// ============================================
// CONFIGURAÇÕES
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Configurações';
$aba = $_GET['aba'] ?? 'hotel';

// SALVAR DADOS DO HOTEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'hotel') {
    $campos = ['hotel_nome','hotel_endereco','hotel_telefone','hotel_email','hotel_cnpj'];
    foreach($campos as $c) {
        $v = $conn->real_escape_string(trim($_POST[$c] ?? ''));
        $conn->query("INSERT INTO configuracoes (chave,valor) VALUES ('$c','$v') ON DUPLICATE KEY UPDATE valor='$v'");
    }
    setMensagem('sucesso','Dados do hotel salvos!');
    header('Location: configuracoes.php?aba=hotel'); exit;
}

// NOVO USUÁRIO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'usuario') {
    $nome  = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);
    if (empty($nome)||empty($email)||empty($senha)) {
        setMensagem('erro','Preencha todos os campos.');
    } else {
        $hash = password_hash($senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (nome,email,senha) VALUES (?,?,?)");
        $stmt->bind_param("sss",$nome,$email,$hash);
        if($stmt->execute()) setMensagem('sucesso','Usuário criado!');
        else setMensagem('erro','E-mail já cadastrado.');
    }
    header('Location: configuracoes.php?aba=usuarios'); exit;
}

// EXCLUIR USUÁRIO
if (isset($_GET['del_usuario'])) {
    $uid = intval($_GET['del_usuario']);
    if ($uid != $_SESSION['usuario_id']) {
        $conn->query("DELETE FROM usuarios WHERE id=$uid");
        setMensagem('sucesso','Usuário removido.');
    } else {
        setMensagem('erro','Não é possível excluir o próprio usuário.');
    }
    header('Location: configuracoes.php?aba=usuarios'); exit;
}

// ALTERAR SENHA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'senha') {
    $atual = $_POST['senha_atual'];
    $nova  = $_POST['senha_nova'];
    $conf  = $_POST['senha_conf'];
    $uid   = $_SESSION['usuario_id'];
    $r = $conn->query("SELECT senha FROM usuarios WHERE id=$uid");
    $u = $r->fetch_assoc();
    if (!password_verify($atual, $u['senha'])) {
        setMensagem('erro','Senha atual incorreta.');
    } elseif ($nova !== $conf) {
        setMensagem('erro','Nova senha e confirmação não conferem.');
    } elseif (strlen($nova) < 6) {
        setMensagem('erro','A nova senha deve ter pelo menos 6 caracteres.');
    } else {
        $hash = password_hash($nova, PASSWORD_DEFAULT);
        $conn->query("UPDATE usuarios SET senha='$hash' WHERE id=$uid");
        setMensagem('sucesso','Senha alterada com sucesso!');
    }
    header('Location: configuracoes.php?aba=senha'); exit;
}

// Carregar configs do hotel
$cfgs = [];
$rc = $conn->query("SELECT chave,valor FROM configuracoes");
if ($rc) while($row=$rc->fetch_assoc()) $cfgs[$row['chave']] = $row['valor'];

// Listar usuários
$usuarios = $conn->query("SELECT id,nome,email,criado_em FROM usuarios ORDER BY nome");
$conn->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">⚙️ Configurações</h1>
</div>

<!-- Abas -->
<div class="flex gap-1 mb-6 bg-gray-100 p-1 rounded-xl w-fit no-print">
    <?php
    $abas = ['hotel'=>'🏨 Hotel','usuarios'=>'👥 Usuários','senha'=>'🔑 Minha Senha'];
    foreach($abas as $k=>$v):
    ?>
    <a href="?aba=<?= $k ?>"
       class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $aba===$k?'bg-white text-blue-700 shadow':'text-gray-500 hover:text-gray-700' ?>">
        <?= $v ?>
    </a>
    <?php endforeach; ?>
</div>

<?php if($aba==='hotel'): ?>
<!-- Dados do Hotel -->
<div class="card p-6 max-w-2xl">
    <h2 class="font-semibold text-gray-700 mb-4">Dados do Estabelecimento</h2>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="form" value="hotel">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Nome do Hotel / Pousada</label>
            <input type="text" name="hotel_nome" value="<?= htmlspecialchars($cfgs['hotel_nome'] ?? 'Belle Vue Hotel') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Endereço</label>
            <input type="text" name="hotel_endereco" value="<?= htmlspecialchars($cfgs['hotel_endereco'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm text-gray-600 font-medium mb-1">Telefone</label>
                <input type="text" name="hotel_telefone" value="<?= htmlspecialchars($cfgs['hotel_telefone'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-sm text-gray-600 font-medium mb-1">E-mail</label>
                <input type="email" name="hotel_email" value="<?= htmlspecialchars($cfgs['hotel_email'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">CNPJ</label>
            <input type="text" name="hotel_cnpj" value="<?= htmlspecialchars($cfgs['hotel_cnpj'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium">
            Salvar Dados
        </button>
    </form>
</div>

<?php elseif($aba==='usuarios'): ?>
<!-- Usuários -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="card p-6">
        <h2 class="font-semibold text-gray-700 mb-4">Novo Usuário</h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="form" value="usuario">
            <div>
                <label class="block text-sm text-gray-600 font-medium mb-1">Nome</label>
                <input type="text" name="nome" required
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-sm text-gray-600 font-medium mb-1">E-mail</label>
                <input type="email" name="email" required
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-sm text-gray-600 font-medium mb-1">Senha</label>
                <input type="password" name="senha" required minlength="6"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium">
                Criar Usuário
            </button>
        </form>
    </div>
    <div class="card overflow-hidden self-start">
        <div class="px-5 py-3 border-b border-gray-100">
            <h2 class="font-semibold text-gray-700 text-sm">Usuários Cadastrados</h2>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left text-gray-500 font-medium">Nome</th>
                    <th class="px-4 py-2 text-left text-gray-500 font-medium">E-mail</th>
                    <th class="px-4 py-2 text-center text-gray-500 font-medium">Ação</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
            <?php while($u=$usuarios->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-medium text-gray-800">
                        <?= htmlspecialchars($u['nome']) ?>
                        <?php if($u['id']==$_SESSION['usuario_id']): ?>
                        <span class="text-xs text-blue-500 ml-1">(você)</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2.5 text-gray-500 text-xs"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="px-4 py-2.5 text-center">
                        <?php if($u['id']!=$_SESSION['usuario_id']): ?>
                        <a href="#" onclick="confirmarExclusao('?del_usuario=<?= $u['id'] ?>&aba=usuarios','Remover usuário <?= addslashes($u['nome']) ?>?')"
                           class="text-red-500 hover:underline text-xs">Remover</a>
                        <?php else: ?>
                        <span class="text-gray-300 text-xs">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif($aba==='senha'): ?>
<!-- Alterar senha -->
<div class="card p-6 max-w-md">
    <h2 class="font-semibold text-gray-700 mb-4">Alterar Minha Senha</h2>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="form" value="senha">
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Senha Atual</label>
            <input type="password" name="senha_atual" required
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Nova Senha</label>
            <input type="password" name="senha_nova" required minlength="6"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-sm text-gray-600 font-medium mb-1">Confirmar Nova Senha</label>
            <input type="password" name="senha_conf" required minlength="6"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm px-5 py-2 rounded-lg font-medium">
            Alterar Senha
        </button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
