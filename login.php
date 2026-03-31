<?php
// ============================================
// LOGIN
// ============================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/sessao.php';

// Se já logado, redireciona
if (isset($_SESSION['usuario_id'])) {
    header('Location: /hotel/pages/dashboard.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos.';
    } else {
        $conn = conectar();
        $stmt = $conn->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nome'] = $user['nome'];
            header('Location: /hotel/pages/dashboard.php');
            exit;
        } else {
            $erro = 'Email ou senha incorretos.';
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Belle Vue Hotel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-display { font-family: 'Playfair Display', serif; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center" style="background: linear-gradient(135deg,#0f4c81 0%,#1e6fa8 50%,#38bdf8 100%);">

<div class="w-full max-w-md mx-4">
    <!-- Logo -->
    <div class="text-center mb-8">
        <div class="text-5xl mb-3">🏨</div>
        <h1 class="font-display text-white text-3xl font-bold">Belle Vue</h1>
        <p class="text-sky-200 text-sm mt-1">Sistema de Gerenciamento</p>
    </div>

    <!-- Card de login -->
    <div class="bg-white rounded-2xl shadow-2xl p-8">
        <h2 class="text-gray-800 font-semibold text-lg mb-6">Acesso ao Sistema</h2>

        <?php if ($erro): ?>
        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
            ❌ <?= htmlspecialchars($erro) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-600 text-sm font-medium mb-1">E-mail</label>
                <input type="email" name="email" required
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
                    placeholder="admin@hotel.com">
            </div>
            <div class="mb-6">
                <label class="block text-gray-600 text-sm font-medium mb-1">Senha</label>
                <input type="password" name="senha" required
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
                    placeholder="••••••••">
            </div>
            <button type="submit"
                class="w-full py-2.5 rounded-lg text-white font-medium text-sm transition"
                style="background: linear-gradient(90deg,#0f4c81,#1e6fa8);">
                Entrar no Sistema
            </button>
        </form>

        <p class="text-center text-gray-400 text-xs mt-5">
            Credenciais padrão: admin@hotel.com / admin123
        </p>
    </div>
</div>
</body>
</html>
