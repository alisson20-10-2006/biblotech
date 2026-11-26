
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1
];

$mensagem = '';
$tipoMensagem = '';

// Processa o formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $anoPublicacao = trim($_POST['ano_publicacao'] ?? '');
    $quantidadeTotal = filter_input(
        INPUT_POST,
        'quantidade_total',
        FILTER_VALIDATE_INT
    );

    // Mantém os dados preenchidos
    $livro = [
        'titulo' => $titulo,
        'autor' => $autor,
        'ano_publicacao' => $anoPublicacao,
        'quantidade_total' => $_POST['quantidade_total'] ?? 1
    ];

    // Valida os campos obrigatórios
    if (empty($titulo) || empty($autor) || empty($anoPublicacao) || $quantidadeTotal === false || $quantidadeTotal === null) {

        $mensagem = 'Preencha todos os campos corretamente.';
        $tipoMensagem = 'erro';

    } elseif ($quantidadeTotal < 1) {

        $mensagem = 'A quantidade total deve ser maior que zero.';
        $tipoMensagem = 'erro';

    } elseif (!ctype_digit($anoPublicacao) || (int) $anoPublicacao < 1 || (int) $anoPublicacao > (int) date('Y')) {

        $mensagem = 'Informe um ano de publicação válido.';
        $tipoMensagem = 'erro';

    } else {

        // A quantidade disponível começa igual à quantidade total
        $quantidadeDisponivel = $quantidadeTotal;

        // Insere o livro no banco de dados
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
                'quantidade_total' => 1
            ];

        } else {

            $mensagem = 'Não foi possível cadastrar o livro.';
            $tipoMensagem = 'erro';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo livro</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Novo livro</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert <?= htmlspecialchars($tipoMensagem) ?>">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label for="titulo">Título</label>
            <input
                type="text"
                id="titulo"
                name="titulo"
                value="<?= htmlspecialchars($livro['titulo']) ?>"
                required
            >

            <label for="autor">Autor</label>
            <input
                type="text"
                id="autor"
                name="autor"
                value="<?= htmlspecialchars($livro['autor']) ?>"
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

            <button type="submit">Cadastrar livro</button>

        </form>

    </div>

</main>

</body>
</html>
