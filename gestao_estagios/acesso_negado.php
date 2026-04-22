<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Negado</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: white; border-radius: 16px; padding: 50px 40px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.1); max-width: 400px; }
        .icon { font-size: 72px; margin-bottom: 20px; }
        h1 { color: #e74c3c; font-size: 24px; margin-bottom: 10px; }
        p { color: #7f8c8d; font-size: 14px; margin-bottom: 25px; }
        a { display: inline-block; padding: 12px 30px; background: #3498db; color: white; border-radius: 8px; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"></div>
        <h1>Acesso Negado</h1>
        <p>Não tem permissão para aceder a esta página.<br>Por favor, verifique as suas credenciais.</p>
        <a href="login.php">← Voltar ao Login</a>
    </div>
<?php include 'cookie_consent.php'; ?>
<?php include 'cookie_banner.php'; ?>
</body>
</html>
