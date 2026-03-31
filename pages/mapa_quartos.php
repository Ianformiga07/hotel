<?php
// ============================================
// MAPA DE QUARTOS — VISÃO VISUAL
// ============================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/sessao.php';
verificarLogin();

$conn = conectar();
$titulo = 'Mapa de Quartos';

// Todos os quartos com hóspede ativo, se houver
$quartos = $conn->query("
    SELECT q.*,
           hp.id as hosp_id,
           hp.checkin,
           h.nome as hospede_nome,
           hp.total_diarias,
           DATEDIFF(NOW(), hp.checkin) as dias_hospedado
    FROM quartos q
    LEFT JOIN hospedagens hp ON hp.quarto_id=q.id AND hp.status='ativo'
    LEFT JOIN hospedes h ON h.id=hp.hospede_id
    ORDER BY q.numero
");

$conn->close();
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <h1 class="font-display text-2xl text-gray-800 font-bold">🗺️ Mapa de Quartos</h1>
    <a href="quartos.php" class="text-blue-600 text-sm hover:underline">Gerenciar Quartos →</a>
</div>

<!-- Legenda -->
<div class="flex gap-4 mb-6 flex-wrap">
    <div class="flex items-center gap-2 text-sm text-gray-600">
        <div class="w-4 h-4 rounded bg-green-400"></div> Disponível
    </div>
    <div class="flex items-center gap-2 text-sm text-gray-600">
        <div class="w-4 h-4 rounded bg-red-400"></div> Ocupado
    </div>
    <div class="flex items-center gap-2 text-sm text-gray-600">
        <div class="w-4 h-4 rounded bg-yellow-400"></div> Manutenção
    </div>
</div>

<!-- Grid de quartos -->
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
<?php while($q=$quartos->fetch_assoc()):
    $cor = match($q['status']) {
        'disponivel' => 'border-green-300 bg-green-50',
        'ocupado'    => 'border-red-300 bg-red-50',
        'manutencao' => 'border-yellow-300 bg-yellow-50',
        default      => 'border-gray-200 bg-gray-50'
    };
    $icone = match($q['tipo']) {
        'casal' => '🛏️',
        'luxo'  => '👑',
        default => '🛏'
    };
    $badge_cor = match($q['status']) {
        'disponivel' => 'bg-green-100 text-green-700',
        'ocupado'    => 'bg-red-100 text-red-700',
        'manutencao' => 'bg-yellow-100 text-yellow-700',
        default      => 'bg-gray-100 text-gray-600'
    };
?>
<div class="border-2 <?= $cor ?> rounded-xl p-4 flex flex-col gap-2 transition hover:shadow-md relative">

    <!-- Número do quarto -->
    <div class="flex items-center justify-between">
        <span class="text-xl font-bold text-gray-800"><?= htmlspecialchars($q['numero']) ?></span>
        <span class="text-lg"><?= $icone ?></span>
    </div>

    <!-- Tipo + diária -->
    <div>
        <p class="text-xs text-gray-500 capitalize font-medium"><?= $q['tipo'] ?></p>
        <p class="text-sm font-semibold text-gray-700">R$ <?= number_format($q['diaria'],2,',','.') ?>/dia</p>
    </div>

    <!-- Status badge -->
    <span class="<?= $badge_cor ?> text-xs px-2 py-0.5 rounded-full font-medium w-fit capitalize">
        <?= $q['status'] ?>
    </span>

    <!-- Hóspede ativo -->
    <?php if($q['status']==='ocupado' && $q['hospede_nome']): ?>
    <div class="border-t border-red-200 pt-2 mt-1">
        <p class="text-xs font-medium text-red-800 truncate"><?= htmlspecialchars($q['hospede_nome']) ?></p>
        <p class="text-xs text-red-600">
            <?= max(1, (int)$q['dias_hospedado']) ?> dia(s) • desde <?= date('d/m',strtotime($q['checkin'])) ?>
        </p>
    </div>
    <?php endif; ?>

    <!-- Botões de ação -->
    <div class="flex gap-2 mt-1">
        <?php if($q['status']==='disponivel'): ?>
        <a href="hospedagens.php?acao=checkin" class="flex-1 text-center bg-green-600 hover:bg-green-700 text-white text-xs py-1.5 rounded-lg font-medium transition">
            Check-in
        </a>
        <a href="reservas.php?acao=novo" class="flex-1 text-center bg-blue-600 hover:bg-blue-700 text-white text-xs py-1.5 rounded-lg font-medium transition">
            Reservar
        </a>
        <?php elseif($q['status']==='ocupado' && $q['hosp_id']): ?>
        <a href="hospedagens.php?acao=checkout&id=<?= $q['hosp_id'] ?>"
           onclick="return confirm('Realizar checkout do hóspede <?= addslashes($q['hospede_nome']) ?>?')"
           class="flex-1 text-center bg-orange-500 hover:bg-orange-600 text-white text-xs py-1.5 rounded-lg font-medium transition">
            Check-out
        </a>
        <a href="comprovante.php?id=<?= $q['hosp_id'] ?>" target="_blank"
           class="flex-1 text-center bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs py-1.5 rounded-lg font-medium transition">
            Comprov.
        </a>
        <?php elseif($q['status']==='manutencao'): ?>
        <a href="quartos.php?acao=editar&id=<?= $q['id'] ?>"
           class="flex-1 text-center bg-yellow-500 hover:bg-yellow-600 text-white text-xs py-1.5 rounded-lg font-medium transition">
            Editar
        </a>
        <?php endif; ?>
    </div>
</div>
<?php endwhile; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
