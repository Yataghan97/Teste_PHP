<?php
$dsn = 'pgsql:host=localhost;port=5432;dbname=ecompleto';
$user = 'postgres';
$password = '1';

try {
    $pdo = new PDO($dsn, $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo 'Erro ao conectar: ' . $e->getMessage();
    exit;
}
