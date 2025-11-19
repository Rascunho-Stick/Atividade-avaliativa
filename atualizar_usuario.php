<?php
header('Content-Type: application/json');
include 'conexao.php';

$response = [
    'success' => false,
    'message' => 'Erro desconhecido.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    
    // 1. Pega os dados
    $id    = intval($_POST['id']);
    $nome  = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    // Validação básica
    if (empty($nome) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Por favor, preencha o nome e um e-mail válido.';
        echo json_encode($response);
        exit;
    }

    // Variáveis para o update
    $avatar_caminho_novo = null;
    $atualizar_avatar = false;
    $caminho_avatar_antigo = null;

    // 2. Busca o avatar antigo (necessário para deletá-lo se um novo for enviado)
    $sql_select = "SELECT avatar FROM usuarios WHERE id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $resultado = $stmt_select->get_result();
    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        $caminho_avatar_antigo = $usuario['avatar'];
    }
    $stmt_select->close();

    // 3. Processamento do Upload do Novo Avatar (se houver)
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        // O código de validação e upload é o mesmo do inserir_usuario.php (simplificado aqui)
        
        $pasta_uploads = 'uploads/';
        $extensao = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $nome_novo = uniqid() . '.' . $extensao;
        $caminho_destino = $pasta_uploads . $nome_novo;

        // ** VALIDAR TAMANHO E TIPO AQUI (como no inserir_usuario.php) **

        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $caminho_destino)) {
            $avatar_caminho_novo = $caminho_destino; 
            $atualizar_avatar = true; // Sinaliza que o campo avatar será atualizado
        } else {
            $response['message'] = 'Erro ao mover o novo arquivo de avatar.';
            echo json_encode($response);
            exit;
        }
    }

    // 4. Montagem da Query de Atualização (UPDATE)
    if ($atualizar_avatar) {
        // Se um novo avatar foi enviado, atualiza todos os campos, incluindo o avatar
        $sql = "UPDATE usuarios SET nome = ?, email = ?, avatar = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $nome, $email, $avatar_caminho_novo, $id);
    } else {
        // Se nenhum novo avatar foi enviado, atualiza apenas nome e email
        $sql = "UPDATE usuarios SET nome = ?, email = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $nome, $email, $id);
    }
    
    // 5. Executa a atualização
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Usuário atualizado com sucesso!';
        
        // 6. Deleta o arquivo antigo se um novo foi salvo e existia um anterior
        if ($atualizar_avatar && $caminho_avatar_antigo && file_exists($caminho_avatar_antigo) && !is_dir($caminho_avatar_antigo)) {
            unlink($caminho_avatar_antigo);
        }

    } else {
        $response['message'] = 'Erro ao atualizar usuário: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();

} else {
    $response['message'] = 'Requisição inválida.';
}

echo json_encode($response);
?>