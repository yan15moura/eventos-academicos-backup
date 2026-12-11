<?php
// Adaptado do gabarito: SELECT pelo ID e formulário com os dados atuais.
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d');
function escaparEvento($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 2147483647],
]);
$evento = false;
$erro = null;
if ($id === false || $id === null) {
    $erro = 'Evento não identificado.';
    http_response_code(400);
} else {
    try {
        require_once dirname(__DIR__) . '/config/conexao.php';
        $sql = "SELECT * FROM eventos WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $evento = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($evento === false) {
            $erro = 'Evento não encontrado.';
            http_response_code(404);
        }
    } catch (PDOException $e) {
        error_log('Falha ao abrir edição: ' . $e->getMessage());
        $erro = 'Não foi possível carregar o evento. Tente novamente em instantes.';
        http_response_code(503);
    }
}

if ($evento !== false) {
    $locais = ['Auditório', 'Laboratório de Informática', 'Biblioteca'];
    if (!in_array($evento['local'], $locais, true)) {
        array_unshift($locais, $evento['local']);
    }
    $categoriaAtual = (string) ($evento['categoria'] ?? '');
    $categorias = ['Palestra', 'Mini-curso', 'Oficina'];
    if (!in_array($categoriaAtual, $categorias, true)) {
        array_unshift($categorias, $categoriaAtual);
    }
}
require_once dirname(__DIR__) . '/includes/header.php';
?>

<main class="pagina-cadastro">
    <?php if ($erro !== null): ?>
        <h2>Editar Evento</h2>
        <p><?= escaparEvento($erro) ?></p>
    <?php else: ?>
    <section class="cadastro-painel" aria-labelledby="cadastro-titulo">
        <div class="cadastro-barra">
            <h2 id="cadastro-titulo">Editar Evento</h2>
        </div>

        <form class="form-evento" action="<?= $baseUrl ?>/actions/atualizar_evento.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int) $evento['id'] ?>">
            <div class="campo-imagem">
                <label class="upload-imagem" for="foto">
                    <span class="upload-texto" hidden>Imagem do evento</span>
                    <img id="foto-previa" src="<?= !empty($evento['foto']) ? $baseUrl . '/pages/foto_evento.php?id=' . (int) $evento['id'] : $baseUrl . '/images/evento-padrao.png' ?>" alt="Imagem atual do evento" onerror="this.onerror=null; this.src='<?= $baseUrl ?>/images/evento-padrao.png';">
                    <input type="file" id="foto" name="foto" accept=".png,image/png" aria-label="Escolher imagem PNG do evento" aria-describedby="foto-ajuda foto-erro">
                </label>
                <p id="foto-ajuda" class="campo-ajuda">Somente imagens .png, até 3 MB.</p>
                <p id="foto-erro" class="campo-erro" role="alert" hidden></p>
            </div>

            <div class="form-campo">
                <label for="nome">Nome do Evento</label>
                <input type="text" id="nome" name="nome" placeholder="Ex.: Semana Acadêmica" maxlength="150" value="<?= escaparEvento($evento['nome']) ?>" required>
            </div>

            <div class="form-linha">
                <div class="form-campo">
                    <label for="data_evento">Data</label>
                    <input type="date" id="data_evento" name="data_evento" min="<?= $hoje ?>" value="<?= escaparEvento($evento['data_evento']) ?>" required>
                </div>
                <div class="form-campo">
                    <label for="horario">Horário <span class="campo-opcional">(opcional)</span></label>
                    <input type="time" id="horario" name="horario" step="1" value="<?= escaparEvento($evento['horario'] ?? '') ?>">
                </div>
            </div>

            <div class="form-campo">
                <label for="local">Local</label>
                <select id="local" name="local">
                    <?php foreach ($locais as $local): ?>
                        <option value="<?= escaparEvento($local) ?>"<?= $evento['local'] === $local ? ' selected' : '' ?>><?= escaparEvento($local) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-campo">
                <label for="responsavel">Responsável</label>
                <input type="text" id="responsavel" name="responsavel" maxlength="150" value="<?= escaparEvento($evento['responsavel'] ?? '') ?>" required>
            </div>

            <div class="form-campo">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="3"><?= escaparEvento($evento['descricao'] ?? '') ?></textarea>
            </div>

            <div class="form-campo">
                <label for="vagas">Número de vagas</label>
                <input type="number" id="vagas" name="vagas" min="0" max="2147483647" value="<?= escaparEvento($evento['vagas'] ?? '') ?>" required>
            </div>

            <fieldset class="form-categorias">
                <legend>Categoria</legend>
                <div class="categoria-opcoes">
                    <?php foreach ($categorias as $indice => $categoria): ?>
                        <label><input type="radio" name="categoria" id="categoria-<?= $indice ?>" value="<?= escaparEvento($categoria) ?>"<?= $categoriaAtual === $categoria ? ' checked' : '' ?>> <?= escaparEvento($categoria !== '' ? $categoria : 'Sem categoria') ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <button class="cadastro-enviar" type="submit">Salvar alterações</button>
        </form>
    </section>
    <?php endif; ?>
    <p><a href="<?= $baseUrl ?>/pages/lista_eventos.php">Voltar para a lista de eventos</a></p>
</main>

<?php if ($evento !== false): ?>
<script>
const campoFoto = document.getElementById('foto');
const previaFoto = document.getElementById('foto-previa');
const erroFoto = document.getElementById('foto-erro');
const fotoPadrao = previaFoto.src;
let leitorFoto = null;

function usarFotoPadrao() {
    if (leitorFoto && leitorFoto.readyState === FileReader.LOADING) {
        leitorFoto.abort();
    }
    previaFoto.src = fotoPadrao;
    previaFoto.alt = 'Imagem atual do evento';
    erroFoto.hidden = true;
    erroFoto.textContent = '';
    campoFoto.removeAttribute('aria-invalid');
}

function mostrarErroFoto(mensagem) {
    usarFotoPadrao();
    campoFoto.value = '';
    campoFoto.setAttribute('aria-invalid', 'true');
    erroFoto.textContent = mensagem;
    erroFoto.hidden = false;
}

campoFoto.addEventListener('change', function () {
    usarFotoPadrao();
    const foto = campoFoto.files[0];
    if (!foto) return;

    if (!foto.name.toLowerCase().endsWith('.png')) {
        mostrarErroFoto('Somente imagens .png são aceitas.');
        return;
    }
    if (foto.size > 3 * 1024 * 1024) {
        mostrarErroFoto('A foto deve ter no máximo 3 MB.');
        return;
    }

    leitorFoto = new FileReader();
    leitorFoto.onload = function (evento) {
        previaFoto.src = evento.target.result;
        previaFoto.alt = 'Prévia da imagem do evento';
    };
    leitorFoto.onerror = function () {
        mostrarErroFoto('Não foi possível ler a imagem. Escolha o PNG novamente.');
    };
    leitorFoto.readAsDataURL(foto);
});

previaFoto.onerror = function () {
    if (previaFoto.src !== fotoPadrao) {
        mostrarErroFoto('Escolha uma imagem PNG válida.');
    }
};
campoFoto.form.addEventListener('reset', usarFotoPadrao);

</script>
<?php endif; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
