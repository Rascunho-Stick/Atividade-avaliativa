<?php
// Configurações do Banco de Dados
$host = "localhost";
$usuario = "root"; // Altere se necessário
$senha = "";       // Altere se necessário
$banco = "usuarios_db";

// 1.2. Abordagem de Conexão: Orientada a Objetos
$conn = new mysqli($host, $usuario, $senha, $banco);

// Verifica a conexão
if ($conn->connect_error) {
    // Para um ambiente de produção, você pode usar 'die("Erro de Conexão")'
    // Mas para desenvolvimento, mostrar o erro é útil.
    die("Falha na conexão com o banco de dados: " . $conn->connect_error);
}

// Opcional: Define o conjunto de caracteres para UTF-8
$conn->set_charset("utf8");
?>