<?php
header('Content-Type: application/json');
include 'conexao.php';

$response = [
    'success' => false,
    'message' => 'Erro desconhecido.'
];

// 1. Verifica se o método de requisição é DELETE e se o ID foi passado
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['id'])) {
    $id = intval($_GET['id']); // Garante que é um número inteiro

    // 2. Busca o caminho do avatar antes de deletar o registro
    // Isso é feito para que possamos deletar o arquivo físico depois.
    $sql_select = "SELECT avatar FROM usuarios WHERE id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $resultado = $stmt_select->get_result();
    $usuario = $resultado->fetch_assoc();
    $stmt_select->close();

    $caminho_avatar = $usuario['avatar'] ?? null;

    // 3. Exclusão do registro do banco de dados (Usando Prepared Statement)
    $sql_delete = "DELETE FROM usuarios WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id);

    if ($stmt_delete->execute()) {
        $response['success'] = true;
        $response['message'] = 'Usuário excluído com sucesso.';

        // 4. Exclusão do arquivo físico do servidor
        // Verifica se o caminho existe e se o arquivo existe antes de deletar
        if ($caminho_avatar && file_exists($caminho_avatar) && !is_dir($caminho_avatar)) {
            unlink($caminho_avatar); // A função PHP para deletar arquivos
        }
    } else {
        $response['message'] = 'Erro ao excluir usuário: ' . $stmt_delete->error;
    }

    $stmt_delete->close();
    $conn->close();

} else {
    // Para requisições DELETE, o ID é esperado na URL
    $response['message'] = 'Requisição inválida ou ID não fornecido.';
}

echo json_encode($response);
?>