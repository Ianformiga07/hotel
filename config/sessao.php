<?php
// ============================================
// CONFIGURAÇÃO DE SESSÃO E AUTENTICAÇÃO
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o usuário está logado
function verificarLogin() {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: /hotel/login.php');
        exit;
    }
}

// Retorna nome do usuário logado
function nomeUsuario() {
    return $_SESSION['usuario_nome'] ?? 'Usuário';
}

// Mensagem flash (sucesso/erro)
function setMensagem($tipo, $texto) {
    $_SESSION['msg_tipo'] = $tipo;
    $_SESSION['msg_texto'] = $texto;
}

function getMensagem() {
    if (isset($_SESSION['msg_texto'])) {
        $msg = ['tipo' => $_SESSION['msg_tipo'], 'texto' => $_SESSION['msg_texto']];
        unset($_SESSION['msg_tipo'], $_SESSION['msg_texto']);
        return $msg;
    }
    return null;
}
