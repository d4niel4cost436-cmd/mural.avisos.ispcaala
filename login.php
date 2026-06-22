<?php
/**
 * ============================================================
 * LOGIN.PHP - Autenticação do Administrador
 * ============================================================
 * REQUISITO DA PROVA: password_hash() / password_verify()
 * A senha NUNCA é guardada ou comparada em texto puro.
 * ============================================================
 */

session_start();
require_once __DIR__ . '/config/conexao.php';

// Se já está autenticado, vai direto para o painel
if (!empty($_SESSION['admin_logado'])) {
    header('Location: admin.php');
    exit;
}

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // REQUISITO DA PROVA: trim() para limpar espaços dos inputs
    // REQUISITO DA PROVA: operador ?? para evitar erro de índice indefinido
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = trim($_POST['senha'] ?? '');

    if ($usuario === '' || $senha === '') {
        $mensagemErro = 'Por favor, preenche o usuário e a senha.';
    } else {
        // Busca o admin pelo usuário usando Prepared Statement (PDO)
        $stmt = $pdo->prepare("SELECT id, usuario, senha_hash FROM admins WHERE usuario = :usuario");
        $stmt->bindValue(':usuario', $usuario, PDO::PARAM_STR);
        $stmt->execute();
        $admin = $stmt->fetch();

        // REQUISITO DA PROVA: password_verify() compara a senha digitada
        // com o hash guardado na base de dados, sem nunca expor a senha real
        if ($admin && password_verify($senha, $admin['senha_hash'])) {
            $_SESSION['admin_logado'] = true;
            $_SESSION['admin_usuario'] = $admin['usuario'];
            header('Location: admin.php');
            exit;
        } else {
            $mensagemErro = 'Usuário ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrativo | ISPCAALA</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="pagina-login">
        <div class="caixa-login">
            <div class="caixa-login__logo">IS</div>
            <h1 class="caixa-login__titulo">Área Administrativa</h1>
            <p class="caixa-login__subtitulo">Mural de Avisos ISPCAALA</p>

            <?php if ($mensagemErro): ?>
                <div class="alerta alerta--erro">⚠️ <?= htmlspecialchars($mensagemErro, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="campo">
                    <label for="usuario">Usuário</label>
                    <input type="text" id="usuario" name="usuario" placeholder="admin" required autofocus>
                </div>
                <div class="campo">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-primario">Entrar</button>
            </form>

            <p style="margin-top:20px;">
                <a href="index.php" style="font-size:13px; color: var(--cor-texto-suave);">← Voltar ao Mural Público</a>
            </p>
        </div>
    </div>
</body>
</html>
