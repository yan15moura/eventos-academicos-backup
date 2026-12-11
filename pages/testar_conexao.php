<?php
// Adaptado da página de teste de conexão do gabarito, com o visual do projeto.
$conectado = false;
try {
    require_once dirname(__DIR__) . '/config/conexao.php';
    $pdo->query('SELECT 1');
    $conectado = true;
} catch (PDOException $e) {
    error_log('Falha no teste de conexão: ' . $e->getMessage());
    http_response_code(503);
}

// O cabeçalho do projeto já inclui o menu.
require_once dirname(__DIR__) . '/includes/header.php';
?>

<main>
    <h2>Status da conexão com o banco de dados</h2>
    <?php if ($conectado): ?>
        <p>Conexão com o banco eventos_academicos realizada com sucesso.</p>
    <?php else: ?>
        <p>Não foi possível conectar ao banco eventos_academicos. Confira se o MySQL do XAMPP está iniciado.</p>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
