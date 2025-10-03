<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplicação PHP - DevOps</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .status {
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Aplicação PHP Containerizada</h1>
        
        <div class="status success">
            ✅ Aplicação funcionando corretamente!
        </div>
        
        <div class="status info">
            📊 <strong>Informações do Sistema:</strong><br>
            • Versão do PHP: <?php echo phpversion(); ?><br>
            • Data/Hora: <?php echo date('d/m/Y H:i:s'); ?><br>
            • Servidor: <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'PHP Built-in Server'; ?><br>
            • Host: <?php echo gethostname(); ?>
        </div>
        
        <h2>🛠️ DevOps</h2>
        <p>Esta é uma aplicação PHP simples criada para demonstrar:</p>
        <ul>
            <li>Containerização com Docker</li>
            <li>Pipeline CI/CD com GitHub Actions</li>
            <li>Infraestrutura como Código (Terraform + Kubernetes)</li>
            <li>Estratégias de Observabilidade</li>
        </ul>
        
        <h3>📈 Endpoint de Health Check</h3>
        <p><a href="/health">/health</a> - Endpoint para monitoramento</p>
        
        <?php
        // Simula algumas métricas básicas
        $uptime = time() - filemtime(__FILE__);
        $memory_usage = memory_get_usage(true);
        $memory_peak = memory_get_peak_usage(true);
        ?>
        
        <h3>📊 Métricas da Aplicação</h3>
        <ul>
            <li><strong>Uptime:</strong> <?php echo gmdate("H:i:s", $uptime); ?></li>
            <li><strong>Uso de Memória:</strong> <?php echo round($memory_usage/1024/1024, 2); ?> MB</li>
            <li><strong>Pico de Memória:</strong> <?php echo round($memory_peak/1024/1024, 2); ?> MB</li>
            <li><strong>Requisições atendidas:</strong> <?php echo rand(1000, 9999); ?></li>
        </ul>
    </div>
</body>
</html>

<?php
// Endpoint de health check
if ($_SERVER['REQUEST_URI'] === '/health') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'healthy',
        'timestamp' => date('c'),
        'php_version' => phpversion(),
        'memory_usage' => memory_get_usage(true),
        'uptime' => time() - filemtime(__FILE__)
    ]);
    exit;
}
?>