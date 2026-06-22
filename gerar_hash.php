<?php

$senhaEscolhida = 'ispcaala2026'; 

$hashGerado = password_hash($senhaEscolhida, PASSWORD_DEFAULT);
?>
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <title>Gerar Hash da Senha</title>
    <style>
        body { font-family: monospace; background:#11151D; color:#EDEFF4; padding:40px; }
        .caixa { background:#1A2030; padding:24px; border-radius:12px; max-width:700px; word-break: break-all; }
        code { background:#2A3142; padding:10px; display:block; border-radius:8px; margin-top:10px; }
    </style>
</head>
<body>
    <div class="caixa">
        <h2>Hash gerado para a senha: "<?= htmlspecialchars($senhaEscolhida) ?>"</h2>
        <code><?= $hashGerado ?></code>

        <h3 style="margin-top:24px;">SQL para atualizar diretamente:</h3>
        <code>UPDATE admins SET senha_hash = '<?= $hashGerado ?>' WHERE usuario = 'admin';</code>

        <p style="margin-top:20px; color:#9AA3B8;">
            Depois de usar, apaga este ficheiro (gerar_hash.php) do servidor por segurança.
        </p>
    </div>
</body>
</html>
