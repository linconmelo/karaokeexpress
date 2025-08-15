<?php
require_once __DIR__ . '/funcoes.php';

$cpf = digits(post_str('cpf', 20));
$senha = post_str('senha', 200);

$users = users_read_all();
if (!isset($users[$cpf])) {
    header('Location: login.php?erro=' . urlencode('CPF não encontrado'));
    exit;
}
$u = $users[$cpf];
if (!password_verify($senha, $u['senha_hash'])) {
    header('Location: login.php?erro=' . urlencode('Senha incorreta'));
    exit;
}
$_SESSION['user'] = [
    'cpf' => $cpf,
    'nome' => $u['nome'],
    'email' => $u['email'],
    'celular' => $u['celular'],
];
header('Location: agendar.php');
