<?php
require_once __DIR__ . '/funcoes.php';
if (isset($_SESSION['user'])) {
    header('Location: agendar.php');
    exit;
}
$erro = $_GET['erro'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cadastro - Locação</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="center">
    <div class="card auth">
        <h1>Criar conta</h1>
        <?php if ($erro): ?>
            <div class="alert"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <form method="post" action="registro_post.php" class="stack">
            <label>Nome
                <input type="text" name="nome" required>
            </label>
            <label>Email
                <input type="email" name="email" required>
            </label>
            <label>Celular
                <input type="text" name="celular" required>
            </label>
            <label>CPF
                <input type="text" name="cpf" placeholder="Apenas números" required>
            </label>
            <label>Senha
                <input type="password" name="senha" minlength="4" required>
            </label>
            <button type="submit" class="btn">Cadastrar</button>
        </form>
        <p class="muted">Já tem conta? <a href="login.php">Entrar</a></p>
    </div>
</body>
</html>
