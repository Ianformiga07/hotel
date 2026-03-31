<?php
// Redireciona para o dashboard ou login
require_once __DIR__ . '/config/sessao.php';
if (isset($_SESSION['usuario_id'])) {
    header('Location: /hotel/pages/dashboard.php');
} else {
    header('Location: /hotel/login.php');
}
exit;
