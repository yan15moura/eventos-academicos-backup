<?php
// Como no gabarito: recebe o ID pela URL, executa DELETE e volta à listagem.
// A confirmação é feita no link Excluir, com confirm() do JavaScript.
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$erro = null;
if ($id === false || $id === null) {
    $erro = 'Evento não identificado.';
    http_response_code(400);
} else {
    try {
        require_once dirname(__DIR__) . '/config/conexao.php';
        $sql = "DELETE FROM eventos WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() === 1) {
            header('Location: /eventos-academicos/pages/lista_eventos.php?excluido=1', true, 303);
            exit;
        }
        $erro = 'Evento não encontrado. Ele pode já ter sido excluído.';
        http_response_code(404);
    } catch (PDOException $e) {
        error_log('Falha ao excluir evento: ' . $e->getMessage());
        $erro = 'Não foi possível concluir a exclusão. Tente novamente em instantes.';
        http_response_code(503);
    }
}
require_once dirname(__DIR__) . '/includes/header.php';
?>

<main>
    <h2>Excluir evento</h2>
    <p><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <p><a href="<?= $baseUrl ?>/pages/lista_eventos.php">Voltar para a lista de eventos</a></p>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
