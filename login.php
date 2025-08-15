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
<title>Login - Locação de Equipamentos</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="center">
    <div class="card auth">
        <h1>Entrar</h1>
        <?php if ($erro): ?>
            <div class="alert"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
        <form method="post" action="login_post.php" class="stack">
            <label>CPF
                <input type="text" name="cpf" placeholder="Apenas números" required>
            </label>
            <label>Senha
                <input type="password" name="senha" required>
            </label>
            <button type="submit" class="btn">Entrar</button>
        </form>
        <p class="muted">Não tem conta? <a href="registro.php">Cadastre-se</a></p>
    </div>
</body>
</html>
