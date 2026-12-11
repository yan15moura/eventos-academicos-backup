<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d');
require_once __DIR__ . '/includes/header.php';
?>

<main class="pagina-cadastro">
    <section class="cadastro-painel" aria-labelledby="cadastro-titulo">
        <div class="cadastro-barra">
            <h2 id="cadastro-titulo">Cadastro de Evento</h2>
        </div>

        <form class="form-evento" action="<?= $baseUrl ?>/actions/salvar_evento.php" method="post" enctype="multipart/form-data">
            <div class="campo-imagem">
                <label class="upload-imagem" for="foto">
                    <span class="upload-texto" hidden>Imagem do evento</span>
                    <img id="foto-previa" src="<?= $baseUrl ?>/images/evento-padrao.png" alt="Imagem padrão do evento">
                    <input type="file" id="foto" name="foto" accept=".png,image/png" aria-label="Escolher imagem PNG do evento" aria-describedby="foto-ajuda foto-erro">
                </label>
                <p id="foto-ajuda" class="campo-ajuda">Somente imagens .png, até 3 MB.</p>
                <p id="foto-erro" class="campo-erro" role="alert" hidden></p>
            </div>

            <div class="form-campo">
                <label for="nome">Nome do Evento</label>
                <input type="text" id="nome" name="nome" placeholder="Ex.: Semana Acadêmica" maxlength="150" required>
            </div>

            <div class="form-linha">
                <div class="form-campo">
                    <label for="data_evento">Data</label>
                    <input type="date" id="data_evento" name="data_evento" min="<?= $hoje ?>" required>
                </div>
                <div class="form-campo">
                    <label for="horario">Horário <span class="campo-opcional">(opcional)</span></label>
                    <input type="time" id="horario" name="horario">
                </div>
            </div>

            <div class="form-campo">
                <label for="local">Local</label>
                <select id="local" name="local">
                    <option value="Auditório">Auditório</option>
                    <option value="Laboratório de Informática">Laboratório de Informática</option>
                    <option value="Biblioteca">Biblioteca</option>
                </select>
            </div>

            <div class="form-campo">
                <label for="responsavel">Responsável</label>
                <input type="text" id="responsavel" name="responsavel" maxlength="150" required>
            </div>

            <div class="form-campo">
                <label for="descricao">Descrição</label>
                <textarea id="descricao" name="descricao" rows="3"></textarea>
            </div>

            <div class="form-campo">
                <label for="vagas">Número de vagas</label>
                <input type="number" id="vagas" name="vagas" min="0" max="2147483647" required>
            </div>

            <fieldset class="form-categorias">
                <legend>Categoria</legend>
                <div class="categoria-opcoes">
                    <label><input type="radio" name="categoria" id="categoria-palestra" value="Palestra" checked> Palestra</label>
                    <label><input type="radio" name="categoria" id="categoria-minicurso" value="Mini-curso"> Mini-curso</label>
                    <label><input type="radio" name="categoria" id="categoria-oficina" value="Oficina"> Oficina</label>
                </div>
            </fieldset>

            <button class="cadastro-enviar" type="submit">Cadastrar Evento</button>
        </form>
    </section>
</main>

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
    previaFoto.alt = 'Imagem padrão do evento';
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
<?php require_once __DIR__ . '/includes/footer.php'; ?>
