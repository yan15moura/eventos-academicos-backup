<?php
// Entrega a imagem PNG armazenada no banco, sem incluir o HTML da página.
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if ($id === false || $id === null) {
    http_response_code(404);
    exit;
}

try {
    require_once dirname(__DIR__) . '/config/conexao.php';
    $stmt = $pdo->prepare('SELECT foto, foto_tipo FROM eventos WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $evento = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$evento || $evento['foto_tipo'] !== 'image/png'
        || !is_string($evento['foto']) || substr($evento['foto'], 0, 8) !== "\x89PNG\r\n\x1a\n") {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    echo $evento['foto'];
} catch (PDOException $e) {
    error_log('Falha ao consultar foto do evento: ' . $e->getMessage());
    http_response_code(503);
}
