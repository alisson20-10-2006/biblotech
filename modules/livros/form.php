
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

// Identifica se é um cadastro ou uma edição
$metodo = $_SERVER['REQUEST_METHOD'];

$idRecebido = $metodo === 'POST'
    ? ($_POST['id'] ?? null)
    : ($_GET['id'] ?? null);

$id = null;
$erroId = false;

if ($idRecebido !== null && $idRecebido !== '') {
    $idValidado = filter_var($idRecebido, FILTER_VALIDATE_INT);

    if ($idValidado === false || $idValidado < 1) {
        $erroId = true;
    } else {
        $id = $idValidado;
    }
}

// Dados iniciais do formulário
$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1,
    'quantidade_disponivel' => 1
];

$mensagem = '';
$tipoMensagem = '';

// Carrega os dados do livro quando estiver editando
if ($id !== null && !$erroId && $metodo === 'GET') {

    $stmt = $pdo->prepare(
        'SELECT
            id,
            titulo,
            autor,
            ano_publicacao,
            quantidade_total,
            quantidade_disponivel
         FROM livros
         WHERE id = :id'
    );

    $stmt->execute(['id' => $id]);

    $livroEncontrado = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($livroEncontrado) {
        $livro = $livroEncontrado;
    } else {
        $mensagem = 'Livro não encontrado.';
        $tipoMensagem = 'erro';
        $erroId = true;
    }
}

// Processa o formulário
if ($metodo === 'POST' && !$erroId) {

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $anoPublicacao = trim($_POST['ano_publicacao'] ?? '');

    $quantidadeTotal = filter_var(
        $_POST['quantidade_total'] ?? '',
        FILTER_VALIDATE_INT
    );

    // Na edição, a quantidade disponível também pode ser alterada
    if ($id !== null) {
        $quantidadeDisponivel = filter_var(
            $_POST['quantidade_disponivel'] ?? '',
            FILTER_VALIDATE_INT
        );
    } else {
        // No cadastro, disponível começa igual ao total
        $quantidadeDisponivel = $quantidadeTotal;
    }

    // Mantém os dados preenchidos em caso de erro
    $livro = [
        'titulo' => $titulo,
        'autor' => $autor,
        'ano_publicacao' => $anoPublicacao,
        'quantidade_total' => $_POST['quantidade_total'] ?? '',
        'quantidade_disponivel' => $_POST['quantidade_disponivel'] ?? $quantidadeTotal
    ];

    // Valida os campos obrigatórios
    if (
        $titulo === '' ||
        $autor === '' ||
        $anoPublicacao === '' ||
        $quantidadeTotal === false ||
        $quantidadeTotal === null
    ) {
        $mensagem = 'Preencha todos os campos corretamente.';
        $tipoMensagem = 'erro';

    } elseif ($quantidadeTotal < 1) {

        $mensagem = 'A quantidade total deve ser maior que zero.';
        $tipoMensagem = 'erro';

    } elseif (
        !ctype_digit($anoPublicacao) ||
        (int) $anoPublicacao < 1 ||
        (int) $anoPublicacao > (int) date('Y')
    ) {

        $mensagem = 'Informe um ano de publicação válido.';
        $tipoMensagem = 'erro';

    } elseif (
        $id !== null &&
        ($quantidadeDisponivel === false || $quantidadeDisponivel === null)
    ) {

        $mensagem = 'Informe uma quantidade disponível válida.';
        $tipoMensagem = 'erro';

    } elseif (
        $id !== null &&
        $quantidadeDisponivel < 0
    ) {

        $mensagem = 'A quantidade disponível não pode ser menor que zero.';
        $tipoMensagem = 'erro';

    } elseif (
        $id !== null &&
        $quantidadeDisponivel > $quantidadeTotal
    ) {

        $mensagem = 'A quantidade disponível não pode ser maior que a quantidade total.';
        $tipoMensagem = 'erro';

    } else {

        if ($id !== null) {

            // Confirma se o livro existe
            $stmt = $pdo->prepare(
                'SELECT id FROM livros WHERE id = :id'
            );

            $stmt->execute(['id' => $id]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {

                $mensagem = 'Livro não encontrado.';
                $tipoMensagem = 'erro';

            } else {

                // Atualiza o livro existente
                $stmt = $pdo->prepare(
                    'UPDATE livros
                     SET
                        titulo = :titulo,
                        autor = :autor,
                        ano_publicacao = :ano_publicacao,
                        quantidade_total = :quantidade_total,
                        quantidade_disponivel = :quantidade_disponivel
                     WHERE id = :id'
                );

                $resultado = $stmt->execute([
                    'titulo' => $titulo,
                    'autor' => $autor,
                    'ano_publicacao' => (int) $anoPublicacao,
                    'quantidade_total' => $quantidadeTotal,
                    'quantidade_disponivel' => $quantidadeDisponivel,
                    'id' => $id
                ]);

                if ($resultado) {
                    $mensagem = 'Livro atualizado com sucesso!';
                    $tipoMensagem = 'sucesso';
                } else {
                    $mensagem = 'Não foi possível atualizar o livro.';
                    $tipoMensagem = 'erro';
                }
            }

        } else {

            // Cadastra um novo livro
            $stmt = $pdo->prepare(
                'INSERT INTO livros (
                    titulo,
                    autor,
                    ano_publicacao,
                    quantidade_total,
                    quantidade_disponivel
                ) VALUES (
                    :titulo,
                    :autor,
                    :ano_publicacao,
                    :quantidade_total,
                    :quantidade_disponivel
                )'
            );

            $resultado = $stmt->execute([
                'titulo' => $titulo,
                'autor' => $autor,
                'ano_publicacao' => (int) $anoPublicacao,
                'quantidade_total' => $quantidadeTotal,
                'quantidade_disponivel' => $quantidadeDisponivel
            ]);

            if ($resultado) {

                $mensagem = 'Livro cadastrado com sucesso!';
                $tipoMensagem = 'sucesso';

                // Limpa o formulário após o cadastro
                $livro = [
                    'titulo' => '',
                    'autor' => '',
                    'ano_publicacao' => '',
                    'quantidade_total' => 1,
                    'quantidade_disponivel' => 1
                ];

            } else {
                $mensagem = 'Não foi possível cadastrar o livro.';
                $tipoMensagem = 'erro';
            }
        }
    }
}

$modoEdicao = $id !== null;
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $modoEdicao ? 'Editar livro' : 'Novo livro' ?></title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1><?= $modoEdicao ? 'Editar livro' : 'Novo livro' ?></h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php if (!$erroId): ?>

            <form method="post">

                <?php if ($modoEdicao): ?>
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $id ?>"
                    >
                <?php endif; ?>

                <label for="titulo">Título</label>
                <input
                    type="text"
                    id="titulo"
                    name="titulo"
                    value="<?= htmlspecialchars((string) $livro['titulo']) ?>"
                    required
                >

                <label for="autor">Autor</label>
                <input
                    type="text"
                    id="autor"
                    name="autor"
                    value="<?= htmlspecialchars((string) $livro['autor']) ?>"
                    required
                >

                <label for="ano_publicacao">Ano de publicação</label>
                <input
                    type="number"
                    id="ano_publicacao"
                    name="ano_publicacao"
                    min="1"
                    max="<?= date('Y') ?>"
                    value="<?= htmlspecialchars((string) $livro['ano_publicacao']) ?>"
                    required
                >

                <label for="quantidade_total">Quantidade total</label>
                <input
                    type="number"
                    id="quantidade_total"
                    name="quantidade_total"
                    min="1"
                    value="<?= htmlspecialchars((string) $livro['quantidade_total']) ?>"
                    required
                >

                <?php if ($modoEdicao): ?>

                    <label for="quantidade_disponivel">Quantidade disponível</label>
                    <input
                        type="number"
                        id="quantidade_disponivel"
                        name="quantidade_disponivel"
                        min="0"
                        max="<?= (int) $livro['quantidade_total'] ?>"
                        value="<?= htmlspecialchars((string) $livro['quantidade_disponivel']) ?>"
                        required
                    >

                    <button type="submit">Salvar alterações</button>

                <?php else: ?>

                    <button type="submit">Cadastrar livro</button>

                <?php endif; ?>

            </form>

        <?php else: ?>

            <p>
                <a href="index.php">Voltar para a lista de livros</a>
            </p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
