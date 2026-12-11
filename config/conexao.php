<?php
// Adaptado de config/conexao.php do gabarito: a conexão fica disponível em $pdo.
$host = '127.0.0.1';
$porta = 3306;
$dbname = 'eventos_academicos';
$usuario = 'root';
$senha = '';

$pdo = new PDO(
    "mysql:host=$host;port=$porta;dbname=$dbname;charset=utf8mb4",
    $usuario,
    $senha
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
