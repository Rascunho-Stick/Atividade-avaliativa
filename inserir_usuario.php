<?php
header('Content-Type: application/json'); // Garante que a resposta seja JSON
include 'conexao.php';

$response = [
    'success' => false,
    'message' => 'Erro desconhecido.'
];

// Verifica se os dados do formulário foram enviados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Pega os dados
    $nome  = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $avatar_caminho = null; // Inicializa o caminho do avatar como nulo

    // Validação básica
    if (empty($nome) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Por favor, preencha o nome e um e-mail válido.';
        echo json_encode($response);
        exit;
    }

    // 2. Processamento do Upload do Avatar
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $arquivo_tmp = $_FILES['avatar']['tmp_name'];
        $nome_original = $_FILES['avatar']['name'];
        $tamanho = $_FILES['avatar']['size'];
        $tipo = $_FILES['avatar']['type'];

        // Define a pasta de uploads
        $pasta_uploads = 'uploads/';

        // Cria a pasta de uploads se ela não existir
        if (!is_dir($pasta_uploads)) {
            mkdir($pasta_uploads, 0777, true);
        }
        
        // Validação: 2.1. Tamanho Máximo (ex: 2MB)
        $tamanho_maximo = 2 * 1024 * 1024; // 2 Megabytes
        if ($tamanho > $tamanho_maximo) {
            $response['message'] = 'O arquivo é muito grande. O tamanho máximo permitido é 2MB.';
            echo json_encode($response);
            exit;
        }

        // Validação: Tipos permitidos
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        $extensao = strtolower(pathinfo($nome_original, PATHINFO_EXTENSION));

        if (!in_array($extensao, $extensoes_permitidas)) {
            $response['message'] = 'Apenas arquivos JPG, JPEG, PNG e GIF são permitidos.';
            echo json_encode($response);
            exit;
        }

        // 2.2. Geração de nome único e seguro
        $nome_novo = uniqid() . '.' . $extensao;
        $caminho_destino = $pasta_uploads . $nome_novo;

        // Tenta mover o arquivo
        if (move_uploaded_file($arquivo_tmp, $caminho_destino)) {
            $avatar_caminho = $caminho_destino; // Caminho a ser salvo no DB
        } else {
            $response['message'] = 'Erro ao mover o arquivo para o destino.';
            echo json_encode($response);
            exit;
        }
    }

    // 3. Inserção no Banco de Dados (usando Prepared Statements por segurança)
    $sql = "INSERT INTO usuarios (nome, email, avatar) VALUES (?, ?, ?)";
    
    // Prepara a query
    $stmt = $conn->prepare($sql);
    
    // Bind dos parâmetros: 'sss' significa string, string, string
    $stmt->bind_param("sss", $nome, $email, $avatar_caminho);
    
    // Executa a query
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Usuário cadastrado com sucesso!';
    } else {
        $response['message'] = 'Erro ao cadastrar usuário no banco de dados: ' . $stmt->error;
    }

    // Fecha o statement e a conexão
    $stmt->close();
    $conn->close();

} else {
    $response['message'] = 'Requisição inválida.';
}

echo json_encode($response);
?>