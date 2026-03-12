<?php
session_start();

$user = $_POST['user'] ?? '';
$pass = $_POST['pass'] ?? '';

if($user === 'sabuts.sa' && $pass === '12345'){
    $_SESSION['usuario'] = $user;
    $_SESSION['senha'] = $pass;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Usuário ou senha inválidos']);
}