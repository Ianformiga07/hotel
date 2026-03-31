<?php
require_once __DIR__ . '/config/sessao.php';
session_destroy();
header('Location: /hotel/login.php');
exit;
