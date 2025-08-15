<?php
require_once __DIR__ . '/funcoes.php';

$nome = post_str('nome', 120);
$email = post_str('email', 200);
$celular = post_str('celular', 40);
$cpf = digits(post_str('cpf', 20));
$senha = post_str('senha', 200);

if ($nome==='' || $email==='' || $celular==='' || $cpf==='' || $senha==='') {
    header('Location: registro.php?erro=' . urlencode('Preencha todos os campos'));
    exit;
}
$users = users_read_all();
if (isset($users[$cpf])) {
    header('Location: registro.php?erro=' . urlencode('CPF já cadastrado'));
    exit;
}
$senha_hash = password_hash($senha, PASSWORD_DEFAULT);
$user = [
    'cpf' => $cpf,
    'nome' => $nome,
    'email' => $email,
    'celular' => $celular,
    'senha_hash' => $senha_hash,
    'created_at' => (new DateTimeImmutable())->format('c')
];
users_append($user);
$_SESSION['user'] = [
    'cpf' => $cpf,
    'nome' => $nome,
    'email' => $email,
    'celular' => $celular,
];
header('Location: agendar.php');
