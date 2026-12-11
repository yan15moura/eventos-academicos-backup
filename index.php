<?php
// Cada carrossel mostra até dez eventos, do último cadastrado para o primeiro.
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d');
$agora = date('H:i:s');
$inicioProximoMes = date('Y-m-01', strtotime('first day of next month'));
$fimProximoMes = date('Y-m-d', strtotime($inicioProximoMes . ' +1 month'));

$carrosseis = [
    ['id' => 'proximos', 'titulo' => 'Próximos eventos', 'filtro' => '', 'parametros' => []],
    ['id' => 'proximo-mes', 'titulo' => 'Eventos do próximo mês',
        'filtro' => ' AND data_evento >= :inicio_mes AND data_evento < :fim_mes',
        'parametros' => ['inicio_mes' => $inicioProximoMes, 'fim_mes' => $fimProximoMes]],
    ['id' => 'palestras', 'titulo' => 'Próximas palestras',
        'filtro' => " AND LOWER(TRIM(categoria)) = 'palestra'", 'parametros' => []],
    ['id' => 'oficinas', 'titulo' => 'Próximas oficinas',
        'filtro' => " AND LOWER(TRIM(categoria)) = 'oficina'", 'parametros' => []],
    ['id' => 'minicursos', 'titulo' => 'Próximos minicursos',
        'filtro' => " AND LOWER(TRIM(categoria)) IN ('mini-curso', 'minicurso', 'mini curso', 'mini_curso')", 'parametros' => []],
];
$erro = null;
try {
    require_once __DIR__ . '/config/conexao.php';
    foreach ($carrosseis as $indiceCarrossel => $carrossel) {
        $sql = "SELECT id, nome, data_evento, horario, categoria, local, responsavel, vagas,
                       (foto IS NOT NULL AND OCTET_LENGTH(foto) > 0) AS tem_foto
                FROM eventos
                WHERE (data_evento > :hoje
                   OR (data_evento = :data_hoje AND (horario IS NULL OR horario >= :agora)))"
                . $carrossel['filtro'] . " ORDER BY id DESC LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $parametros = array_merge(['hoje' => $hoje, 'data_hoje' => $hoje, 'agora' => $agora], $carrossel['parametros']);
        $stmt->execute($parametros);
        $carrosseis[$indiceCarrossel]['eventos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log('Falha ao consultar eventos da home: ' . $e->getMessage());
    $erro = 'Não foi possível carregar os eventos. Tente novamente em instantes.';
}
require_once __DIR__ . '/includes/header.php';
?>

<main class="pagina-inicial">
    <?php if ($erro !== null): ?>
        <p class="home-mensagem"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <?php foreach ($carrosseis as $indiceCarrossel => $carrossel): ?>
            <?php $eventos = $carrossel['eventos']; ?>
            <section class="proximos-eventos" id="secao-<?= $carrossel['id'] ?>" aria-labelledby="titulo-<?= $carrossel['id'] ?>">
                <h2 class="proximos-titulo" id="titulo-<?= $carrossel['id'] ?>"><?= $carrossel['titulo'] ?></h2>

                <?php if (count($eventos) === 0): ?>
                    <p class="home-mensagem">Nenhum evento previsto para esta seção no momento.</p>
                <?php else: ?>
                    <div class="carrossel" role="region" aria-roledescription="carrossel" aria-label="<?= $carrossel['titulo'] ?>">
                        <button class="carrossel-seta carrossel-anterior" type="button" aria-label="Evento anterior"
                                aria-controls="itens-<?= $carrossel['id'] ?>"<?= count($eventos) < 2 ? ' disabled' : '' ?>>&#8249;</button>

                        <div id="itens-<?= $carrossel['id'] ?>" class="carrossel-eventos" aria-live="polite">
                            <?php foreach ($eventos as $indice => $evento): ?>
                                <article class="carrossel-slide" data-evento-id="<?= (int) $evento['id'] ?>"
                                         role="group" aria-roledescription="slide"
                                         aria-label="<?= $indice + 1 ?> de <?= count($eventos) ?>"<?= $indice > 0 ? ' hidden' : '' ?>>
                                    <img class="home-evento-imagem"
                                         src="<?= $evento['tem_foto'] ? $baseUrl . '/pages/foto_evento.php?id=' . (int) $evento['id'] : $baseUrl . '/images/evento-padrao.png' ?>"
                                         alt="Imagem de <?= htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8') ?>"
                                         width="480" height="480" loading="<?= $indiceCarrossel === 0 && $indice === 0 ? 'eager' : 'lazy' ?>" decoding="async"
                                         onerror="this.onerror=null; this.src='<?= $baseUrl ?>/images/evento-padrao.png';">

                                    <div class="home-evento-conteudo">
                                        <h3><?= htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <dl class="home-evento-dados">
                                            <div class="home-dado-inteiro">
                                                <dt>Local</dt>
                                                <dd><?= htmlspecialchars($evento['local'], ENT_QUOTES, 'UTF-8') ?></dd>
                                            </div>
                                            <div>
                                                <dt>Data</dt>
                                                <dd><time datetime="<?= htmlspecialchars($evento['data_evento'], ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m/Y', strtotime($evento['data_evento'])) ?></time></dd>
                                            </div>
                                            <div>
                                                <dt>Horário</dt>
                                                <dd><?= $evento['horario'] !== null && $evento['horario'] !== '' ? htmlspecialchars(substr($evento['horario'], 0, 5), ENT_QUOTES, 'UTF-8') : 'A definir' ?></dd>
                                            </div>
                                            <div>
                                                <dt>Responsável</dt>
                                                <dd><?= htmlspecialchars($evento['responsavel'] ?: 'Não informado', ENT_QUOTES, 'UTF-8') ?></dd>
                                            </div>
                                            <div>
                                                <dt>Vagas</dt>
                                                <dd><?= $evento['vagas'] !== null ? (int) $evento['vagas'] : 'Não informado' ?></dd>
                                            </div>
                                        </dl>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <button class="carrossel-seta carrossel-proximo" type="button" aria-label="Próximo evento"
                                aria-controls="itens-<?= $carrossel['id'] ?>"<?= count($eventos) < 2 ? ' disabled' : '' ?>>&#8250;</button>
                    </div>
                    <p class="carrossel-contador">1 / <?= count($eventos) ?></p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<script>
document.querySelectorAll('.proximos-eventos').forEach(function (secao) {
    const carrossel = secao.querySelector('.carrossel');
    if (!carrossel) return;
    const slides = carrossel.querySelectorAll('.carrossel-slide');
    const contador = secao.querySelector('.carrossel-contador');
    let eventoAtual = 0;
    let trocaAutomatica;

    function mostrarEvento(indice) {
        eventoAtual = (indice + slides.length) % slides.length;
        for (let i = 0; i < slides.length; i++) {
            slides[i].hidden = i !== eventoAtual;
        }
        contador.textContent = (eventoAtual + 1) + ' / ' + slides.length;
    }

    function reiniciarTrocaAutomatica() {
        clearInterval(trocaAutomatica);
        if (slides.length > 1) {
            trocaAutomatica = setInterval(function () {
                mostrarEvento(eventoAtual + 1);
            }, 10000);
        }
    }

    carrossel.querySelector('.carrossel-anterior').addEventListener('click', function () {
        mostrarEvento(eventoAtual - 1);
        reiniciarTrocaAutomatica();
    });
    carrossel.querySelector('.carrossel-proximo').addEventListener('click', function () {
        mostrarEvento(eventoAtual + 1);
        reiniciarTrocaAutomatica();
    });
    carrossel.addEventListener('keydown', function (evento) {
        if (evento.key === 'ArrowLeft') {
            evento.preventDefault();
            mostrarEvento(eventoAtual - 1);
            reiniciarTrocaAutomatica();
        } else if (evento.key === 'ArrowRight') {
            evento.preventDefault();
            mostrarEvento(eventoAtual + 1);
            reiniciarTrocaAutomatica();
        }
    });
    reiniciarTrocaAutomatica();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
