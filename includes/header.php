<?php
// Caminho do projeto dentro de htdocs, usado também pelas páginas em pages/.
$baseUrl = '/eventos-academicos';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de Eventos Acadêmicos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $baseUrl ?>/css/style.css">
</head>
<body>
    <header class="cabecalho">
        <h1>Gerenciamento de Eventos Acadêmicos</h1>
        <?php require_once __DIR__ . '/menu.php'; ?>
    </header>
