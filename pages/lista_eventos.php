<?php
// Adaptado de pages/lista_eventos.php do gabarito: consulta os eventos do banco.
$eventos = [];
$erro = null;
try {
    require_once dirname(__DIR__) . '/config/conexao.php';
    $sql = "SELECT id, nome, data_evento, horario, local, responsavel, descricao, vagas, categoria,
            (foto IS NOT NULL AND OCTET_LENGTH(foto) > 0) AS tem_foto
            FROM eventos ORDER BY id DESC";
    $resultado = $pdo->query($sql);
    $eventos = $resultado->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Falha ao consultar eventos: ' . $e->getMessage());
    $erro = 'Não foi possível carregar os eventos. Tente novamente em instantes.';
    http_response_code(503);
}

$idCadastrado = filter_var($_GET['cadastrado'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$cadastroConfirmado = $idCadastrado !== false && $idCadastrado !== null
    && in_array($idCadastrado, array_column($eventos, 'id'), false);
$idAtualizado = filter_var($_GET['atualizado'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$atualizacaoConfirmada = $idAtualizado !== false && $idAtualizado !== null
    && in_array($idAtualizado, array_column($eventos, 'id'), false);
$exclusaoConfirmada = ($_GET['excluido'] ?? null) === '1';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<main>
    <h2>Eventos cadastrados</h2>
    <?php if ($cadastroConfirmado): ?>
        <p>Evento cadastrado com sucesso! Os dados foram gravados no banco.</p>
    <?php endif; ?>

    <?php if ($atualizacaoConfirmada): ?>
        <p>Evento atualizado com sucesso!</p>
    <?php endif; ?>
    <?php if ($exclusaoConfirmada): ?>
        <p>Evento excluído com sucesso!</p>
    <?php endif; ?>

    <?php if ($erro !== null): ?>
        <p><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif (count($eventos) === 0): ?>
        <p>Nenhum evento cadastrado até o momento.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table style="margin: 0 auto; border-spacing: 20px 8px;">
                <thead>
                    <tr>
                        <th scope="col">Foto</th>
                        <th scope="col">Nome</th>
                        <th scope="col">Data</th>
                        <th scope="col">Local</th>
                        <th scope="col">Responsável</th>
                        <th scope="col">Vagas</th>
                        <th scope="col">Categoria</th>
                        <th scope="col">Descrição</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($eventos as $evento): ?>
                    <tr>
                        <td>
                            <?php if ($evento['tem_foto']): ?>
                                <img class="evento-foto" src="<?= $baseUrl ?>/pages/foto_evento.php?id=<?= (int) $evento['id'] ?>"
                                     alt="Imagem de <?= htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8') ?>"
                                     width="64" height="64" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span>Sem foto</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($evento['data_evento'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($evento['local'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($evento['responsavel'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($evento['vagas'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($evento['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($evento['descricao'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="white-space: nowrap;">
                            <a href="<?= $baseUrl ?>/pages/editar_evento.php?id=<?= (int) $evento['id'] ?>">Editar</a>
                            <a href="<?= $baseUrl ?>/actions/excluir_evento.php?id=<?= (int) $evento['id'] ?>"
                               onclick="return confirm('Tem certeza que deseja excluir este evento?');">Excluir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p><a href="<?= $baseUrl ?>/form_evento.php">Cadastrar outro evento</a></p>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
