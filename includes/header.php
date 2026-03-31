<?php
// ============================================
// CABEÇALHO / LAYOUT SUPERIOR
// ============================================
$msg = getMensagem();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?? 'Hotel System' ?> — Pousada Belle Vue</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
        .font-display { font-family: 'Playfair Display', serif; }
        .sidebar-link { transition: all .2s; border-left: 3px solid transparent; }
        .sidebar-link:hover, .sidebar-link.active { background: rgba(255,255,255,0.12); border-left-color: #7dd3fc; }
        .card { background: white; border-radius: 16px; box-shadow: 0 1px 8px rgba(0,0,0,0.07); }
        .badge-disponivel { background:#dcfce7; color:#166534; }
        .badge-ocupado { background:#fee2e2; color:#991b1b; }
        .badge-manutencao { background:#fef9c3; color:#854d0e; }
        .badge-reservado { background:#dbeafe; color:#1e40af; }
        .badge-confirmado { background:#dcfce7; color:#166534; }
        .badge-cancelado { background:#fee2e2; color:#991b1b; }
        .badge-ativo { background:#dbeafe; color:#1e40af; }
        .badge-finalizado { background:#f3f4f6; color:#374151; }
        @media print { .no-print { display:none !important; } }
    </style>
</head>
<body class="min-h-screen flex">

<!-- SIDEBAR -->
<aside class="no-print w-64 min-h-screen flex-shrink-0" style="background: linear-gradient(160deg,#0f4c81,#1e6fa8);">
    <div class="p-6 border-b border-white/10">
        <p class="font-display text-white text-xl font-bold leading-tight">🏨 Belle Vue</p>
        <p class="text-sky-200 text-xs mt-1">Sistema de Hotelaria</p>
    </div>
    <nav class="p-4 space-y-1">
        <a href="/hotel/pages/dashboard.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'') ?>">
            <span>📊</span> Dashboard
        </a>
        <a href="/hotel/pages/quartos.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='quartos.php'?'active':'') ?>">
            <span>🛏️</span> Quartos
        </a>
        <a href="/hotel/pages/mapa_quartos.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='mapa_quartos.php'?'active':'') ?>">
            <span>🗺️</span> Mapa de Quartos
        </a>
        <a href="/hotel/pages/hospedes.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='hospedes.php'?'active':'') ?>">
            <span>👤</span> Hóspedes
        </a>
        <a href="/hotel/pages/reservas.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='reservas.php'?'active':'') ?>">
            <span>📅</span> Reservas
        </a>
        <a href="/hotel/pages/hospedagens.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='hospedagens.php'?'active':'') ?>">
            <span>🏨</span> Hospedagens
        </a>
        <a href="/hotel/pages/pagamentos.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='pagamentos.php'?'active':'') ?>">
            <span>💰</span> Pagamentos
        </a>
        <a href="/hotel/pages/relatorios.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='relatorios.php'?'active':'') ?>">
            <span>📊</span> Relatórios
        </a>
        <div class="my-2 border-t border-white/10"></div>
        <a href="/hotel/pages/configuracoes.php" class="sidebar-link flex items-center gap-3 text-sky-100 text-sm px-3 py-2.5 rounded-lg <?= (basename($_SERVER['PHP_SELF'])=='configuracoes.php'?'active':'') ?>">
            <span>⚙️</span> Configurações
        </a>
    </nav>
    <div class="absolute bottom-0 w-64 p-4 border-t border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-sky-300 flex items-center justify-center text-blue-900 font-bold text-sm">
                <?= strtoupper(substr(nomeUsuario(),0,1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-white text-xs font-medium truncate"><?= htmlspecialchars(nomeUsuario()) ?></p>
                <a href="/hotel/logout.php" class="text-sky-300 text-xs hover:text-white">Sair</a>
            </div>
        </div>
    </div>
</aside>

<!-- CONTEÚDO PRINCIPAL -->
<main class="flex-1 p-8 overflow-auto">
    <?php if ($msg): ?>
    <div class="mb-6 px-4 py-3 rounded-xl text-sm font-medium <?= $msg['tipo']=='sucesso' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-red-100 text-red-800 border border-red-200' ?>">
        <?= $msg['tipo']=='sucesso' ? '✅' : '❌' ?> <?= htmlspecialchars($msg['texto']) ?>
    </div>
    <?php endif; ?>
