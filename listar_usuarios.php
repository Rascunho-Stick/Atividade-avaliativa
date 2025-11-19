<?php
header('Content-Type: application/json');
include 'conexao.php';

// SQL para selecionar todos os usuários
// ORDER BY id DESC para mostrar os mais recentes primeiro
$sql = "SELECT id, nome, email, avatar FROM usuarios ORDER BY id DESC";
$resultado = $conn->query($sql);

$usuarios = [];

if ($resultado->num_rows > 0) {
    // Loop para buscar cada linha
    while($row = $resultado->fetch_assoc()) {
        // Adiciona o usuário ao array
        $usuarios[] = $row;
    }
}

// Fecha a conexão
$conn->close();

// Retorna o array de usuários como JSON
echo json_encode($usuarios);
?>