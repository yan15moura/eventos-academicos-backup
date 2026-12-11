<?php
// Adaptado do gabarito: recebe, valida e grava com INSERT e prepared statement.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /eventos-academicos/form_evento.php');
    exit;
}

date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d');

// Validação local, seguindo a organização dos arquivos de ação do gabarito.
function campoPreenchido($valor) {
    return trim($valor) !== '';
}

$erros = [];
$dados = [];
foreach (['nome', 'data_evento', 'horario', 'local', 'responsavel', 'descricao', 'vagas', 'categoria'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $erros[] = 'Preencha os dados usando os campos do formulário.';
        $valor = '';
    }
    $dados[$campo] = trim($valor);
}

$nome = $dados['nome'];
$data_evento = $dados['data_evento'];
$horario = $dados['horario'] !== '' ? $dados['horario'] : null;
$local = $dados['local'];
$responsavel = $dados['responsavel'];
$descricao = $dados['descricao'];
$categoria = $dados['categoria'];
$vagas = null;

$tiposTitulo = [
    'palestra' => 'Palestra', 'oficina' => 'Oficina',
    'mini-curso' => 'Mini-curso', 'minicurso' => 'Mini-curso',
    'mini curso' => 'Mini-curso', 'mini_curso' => 'Mini-curso',
];
$categoria = $tiposTitulo[mb_strtolower($categoria, 'UTF-8')] ?? $categoria;
// Retira prefixos conhecidos para não repetir ou manter um tipo antigo.
while (($posicao = strpos($nome, ':')) !== false) {
    $prefixo = mb_strtolower(trim(substr($nome, 0, $posicao)), 'UTF-8');
    if (!isset($tiposTitulo[$prefixo])) break;
    $nome = trim(substr($nome, $posicao + 1));
}
if ($nome !== '' && $categoria !== '') {
    $nome = $categoria . ': ' . $nome;
}
$dados['nome'] = $nome;
$dados['categoria'] = $categoria;

foreach ([
    'nome' => 'O nome do evento é obrigatório.',
    'data_evento' => 'A data do evento é obrigatória.',
    'local' => 'O local do evento é obrigatório.',
    'responsavel' => 'O responsável é obrigatório.',
    'vagas' => 'O número de vagas é obrigatório.',
] as $campo => $mensagem) {
    if (!campoPreenchido($dados[$campo])) {
        $erros[] = $mensagem;
    }
}

if ($data_evento !== '') {
    $partesData = explode('-', $data_evento);
    if (count($partesData) !== 3 || !ctype_digit(implode('', $partesData))
        || strlen($partesData[0]) !== 4 || strlen($partesData[1]) !== 2 || strlen($partesData[2]) !== 2
        || (int) $partesData[0] < 1000
        || !checkdate((int) $partesData[1], (int) $partesData[2], (int) $partesData[0])) {
        $erros[] = 'Informe uma data válida.';
    } elseif ($data_evento < $hoje) {
        $erros[] = 'A data do evento não pode ser anterior a hoje.';
    }
}
if ($horario !== null) {
    $partesHora = explode(':', $horario);
    if (!in_array(count($partesHora), [2, 3], true) || !ctype_digit(implode('', $partesHora))
        || strlen($partesHora[0]) !== 2 || strlen($partesHora[1]) !== 2
        || (int) $partesHora[0] > 23 || (int) $partesHora[1] > 59
        || (count($partesHora) === 3 && (strlen($partesHora[2]) !== 2 || (int) $partesHora[2] > 59))) {
        $erros[] = 'Informe um horário válido.';
    }
}
if ($dados['vagas'] !== '') {
    $vagas = filter_var($dados['vagas'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 2147483647],
    ]);
    if ($vagas === false) {
        $erros[] = 'O número de vagas deve ser um inteiro igual ou maior que zero.';
    }
}
foreach (['nome' => 'Nome', 'local' => 'Local', 'responsavel' => 'Responsável'] as $campo => $rotulo) {
    if (mb_strlen($dados[$campo], 'UTF-8') > 150) {
        $erros[] = "$rotulo deve ter no máximo 150 caracteres.";
    }
}
if (mb_strlen($categoria, 'UTF-8') > 50) {
    $erros[] = 'A categoria deve ter no máximo 50 caracteres.';
}
if (strlen($descricao) > 65535) {
    $erros[] = 'A descrição é muito longa. Reduza o texto e tente novamente.';
}

// Recebe o PNG pelo formulário ou usa a imagem padrão quando não há upload.
$foto = null;
$fotoTipo = 'image/png';
$limiteFoto = 3 * 1024 * 1024;
$arquivoFoto = $_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE];
if (!is_array($arquivoFoto) || !isset($arquivoFoto['error']) || !is_int($arquivoFoto['error'])) {
    $erros[] = 'Envie a foto usando o campo de imagem do formulário.';
} elseif ($arquivoFoto['error'] === UPLOAD_ERR_NO_FILE) {
    $foto = file_get_contents(dirname(__DIR__) . '/images/evento-padrao.png');
    if ($foto === false || substr($foto, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        $erros[] = 'Não foi possível carregar a imagem padrão do evento.';
    }
} elseif ($arquivoFoto['error'] !== UPLOAD_ERR_OK) {
    $erros[] = in_array($arquivoFoto['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'A foto deve ter no máximo 3 MB.'
        : 'Não foi possível receber a foto. Escolha o PNG novamente e tente enviar.';
} elseif (!isset($arquivoFoto['name'], $arquivoFoto['tmp_name'])
    || !is_string($arquivoFoto['name']) || !is_string($arquivoFoto['tmp_name'])
    || !is_uploaded_file($arquivoFoto['tmp_name'])) {
    $erros[] = 'Envie uma imagem PNG válida pelo formulário.';
} elseif (strtolower(pathinfo($arquivoFoto['name'], PATHINFO_EXTENSION)) !== 'png') {
    $erros[] = 'Somente imagens com a extensão .png são aceitas.';
} elseif (filesize($arquivoFoto['tmp_name']) > $limiteFoto) {
    $erros[] = 'A foto deve ter no máximo 3 MB.';
} else {
    $foto = file_get_contents($arquivoFoto['tmp_name']);
    $informacoes = $foto !== false ? @getimagesizefromstring($foto) : false;
    $mime = $foto !== false ? (new finfo(FILEINFO_MIME_TYPE))->buffer($foto) : false;
    if ($foto === false || substr($foto, 0, 8) !== "\x89PNG\r\n\x1a\n"
        || !$informacoes || $informacoes['mime'] !== 'image/png' || $mime !== 'image/png') {
        $erros[] = 'O arquivo enviado não é uma imagem PNG válida.';
    }
}

if (count($erros) === 0) {
    try {
        require_once dirname(__DIR__) . '/config/conexao.php';

        // O INSERT segue o gabarito, incluindo os campos adicionais da foto.
        $sql = "INSERT INTO eventos (nome, data_evento, horario, local, responsavel,
                descricao, vagas, categoria, foto, foto_tipo)
                VALUES (:nome, :data_evento, :horario, :local, :responsavel,
                :descricao, :vagas, :categoria, :foto, :foto_tipo)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nome' => $nome,
            'data_evento' => $data_evento,
            'horario' => $horario,
            'local' => $local,
            'responsavel' => $responsavel,
            'descricao' => $descricao,
            'vagas' => $vagas,
            'categoria' => $categoria,
            'foto' => $foto,
            'foto_tipo' => $fotoTipo,
        ]);

        $id = (int) $pdo->lastInsertId();
        // Redirecionar após o POST evita repetir o cadastro ao atualizar a página.
        header('Location: /eventos-academicos/pages/lista_eventos.php?cadastrado=' . $id, true, 303);
        exit;
    } catch (PDOException $e) {
        error_log('Falha ao cadastrar evento: ' . $e->getMessage());
        $erros[] = 'Não foi possível salvar o evento. Tente novamente em instantes.';
        http_response_code(503);
    }
} else {
    http_response_code(422);
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<main>
    <h2>Não foi possível cadastrar o evento</h2>
    <?php foreach (array_unique($erros) as $erro): ?>
        <p><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <p><a href="<?= $baseUrl ?>/form_evento.php">Voltar ao cadastro</a></p>
</main>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
