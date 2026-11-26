
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$tipoMensagem = '';

// Verifica se o ID foi informado
if (!$id) {
    $mensagem = 'ID do usuário não informado.';
    $tipoMensagem = 'erro';
} else {

    // Localiza o usuário no banco de dados
    $stmt = $pdo->prepare(
        'SELECT id, nome, email, tipo, status
         FROM usuarios
         WHERE id = :id'
    );

    $stmt->execute(['id' => $id]);

    $usuarioEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuarioEncontrado) {
        $usuario = $usuarioEncontrado;
    } else {
        $mensagem = 'Usuário não encontrado.';
        $tipoMensagem = 'erro';
        $id = null;
    }
}

// Processa o formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    // Mantém os dados preenchidos no formulário
    $usuario = [
        'nome' => $nome,
        'email' => $email,
        'tipo' => $tipo,
        'status' => $status
    ];

    // Validação dos campos obrigatórios
    if (empty($nome) || empty($email)) {

        $mensagem = 'Preencha todos os campos obrigatórios.';
        $tipoMensagem = 'erro';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensagem = 'Informe um endereço de e-mail válido.';
        $tipoMensagem = 'erro';

    } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {

        $mensagem = 'Tipo de usuário inválido.';
        $tipoMensagem = 'erro';

    } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {

        $mensagem = 'Status de usuário inválido.';
        $tipoMensagem = 'erro';

    } else {

        // Verifica se o e-mail pertence a outro usuário
        $stmt = $pdo->prepare(
            'SELECT id
             FROM usuarios
             WHERE email = :email
             AND id <> :id'
        );

        $stmt->execute([
            'email' => $email,
            'id' => $id
        ]);

        if ($stmt->fetch()) {

            $mensagem = 'Este e-mail já está cadastrado por outro usuário.';
            $tipoMensagem = 'erro';

        } else {

            // Verifica se uma nova senha foi informada
            if (!empty($senha)) {

                // Protege a nova senha
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                // Atualiza os dados incluindo a senha
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET nome = :nome,
                         email = :email,
                         tipo = :tipo,
                         status = :status,
                         senha = :senha
                     WHERE id = :id'
                );

                $resultado = $stmt->execute([
                    'nome' => $nome,
                    'email' => $email,
                    'tipo' => $tipo,
                    'status' => $status,
                    'senha' => $senhaHash,
                    'id' => $id
                ]);

            } else {

                // Atualiza os dados sem modificar a senha
                $stmt = $pdo->prepare(
                    'UPDATE usuarios
                     SET nome = :nome,
                         email = :email,
                         tipo = :tipo,
                         status = :status
                     WHERE id = :id'
                );

                $resultado = $stmt->execute([
                    'nome' => $nome,
                    'email' => $email,
                    'tipo' => $tipo,
                    'status' => $status,
                    'id' => $id
                ]);
            }

            if ($resultado) {

                $mensagem = 'Usuário atualizado com sucesso!';
                $tipoMensagem = 'sucesso';

                // Atualiza os dados exibidos no formulário
                $usuario['nome'] = $nome;
                $usuario['email'] = $email;
                $usuario['tipo'] = $tipo;
                $usuario['status'] = $status;

            } else {

                $mensagem = 'Não foi possível atualizar o usuário.';
                $tipoMensagem = 'erro';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuário</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Editar usuário</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php if ($id): ?>

            <form method="post">

                <label for="nome">Nome</label>
                <input
                    type="text"
                    id="nome"
                    name="nome"
                    value="<?= htmlspecialchars($usuario['nome']) ?>"
                    required
                >

                <label for="email">E-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($usuario['email']) ?>"
                    required
                >

                <label for="senha">Nova senha</label>
                <input
                    type="password"
                    id="senha"
                    name="senha"
                    placeholder="Deixe em branco para manter a senha atual"
                >

                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">

                    <option value="aluno"
                        <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                        Aluno
                    </option>

                    <option value="professor"
                        <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                        Professor
                    </option>

                    <option value="admin"
                        <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                        Administrador
                    </option>

                </select>

                <label for="status">Status</label>
                <select id="status" name="status">

                    <option value="ativo"
                        <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                        Ativo
                    </option>

                    <option value="bloqueado"
                        <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                        Bloqueado
                    </option>

                </select>

                <button type="submit">Salvar alterações</button>

            </form>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
