
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$tipoMensagem = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$id) {
    die('Empréstimo inválido.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        // Inicia a transação
        $pdo->beginTransaction();

        // Busca o empréstimo e bloqueia o registro
        $stmt = $pdo->prepare(
            "SELECT id, livro_id, status
             FROM emprestimos
             WHERE id = ?
             FOR UPDATE"
        );

        $stmt->execute([$id]);

        $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$emprestimo) {
            throw new Exception('Empréstimo não encontrado.');
        }

        // Verifica se o empréstimo ainda está ativo
        if ($emprestimo['status'] !== 'ativo') {
            throw new Exception('Este empréstimo já foi devolvido.');
        }

        // Atualiza o status do empréstimo
        $stmt = $pdo->prepare(
            "UPDATE emprestimos
             SET status = 'devolvido'
             WHERE id = ?
             AND status = 'ativo'"
        );

        $stmt->execute([$id]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Não foi possível registrar a devolução.');
        }

        // Devolve uma unidade ao estoque do livro
        $stmt = $pdo->prepare(
            "UPDATE livros
             SET quantidade_disponivel = quantidade_disponivel + 1
             WHERE id = ?"
        );

        $stmt->execute([$emprestimo['livro_id']]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Não foi possível atualizar a quantidade do livro.');
        }

        // Confirma a transação
        $pdo->commit();

        $mensagem = 'Devolução registrada com sucesso!';
        $tipoMensagem = 'sucesso';

    } catch (Exception $e) {

        // Desfaz as alterações em caso de erro
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $mensagem = $e->getMessage();
        $tipoMensagem = 'erro';
    }
}

// Consulta os dados do empréstimo
$stmt = $pdo->prepare(
    "SELECT
        e.id,
        e.status,
        e.data_retirada,
        e.data_devolucao_prevista,
        u.nome AS usuario_nome,
        l.titulo AS livro_titulo
     FROM emprestimos e
     INNER JOIN usuarios u ON e.usuario_id = u.id
     INNER JOIN livros l ON e.livro_id = l.id
     WHERE e.id = ?"
);

$stmt->execute([$id]);

$emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emprestimo) {
    die('Empréstimo não encontrado.');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrar devolução</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Registrar devolução</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <p>
            <strong>Aluno:</strong>
            <?= htmlspecialchars($emprestimo['usuario_nome'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Livro:</strong>
            <?= htmlspecialchars($emprestimo['livro_titulo'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Data da retirada:</strong>
            <?= htmlspecialchars($emprestimo['data_retirada'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Devolução prevista:</strong>
            <?= htmlspecialchars($emprestimo['data_devolucao_prevista'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Status:</strong>
            <?= htmlspecialchars($emprestimo['status'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <?php if ($emprestimo['status'] === 'ativo'): ?>

            <form method="post">

                <input
                    type="hidden"
                    name="id"
                    value="<?= $emprestimo['id'] ?>"
                >

                <button type="submit">
                    Confirmar devolução
                </button>

            </form>

        <?php else: ?>

            <p>Este livro já foi devolvido.</p>

        <?php endif; ?>

        <a href="index.php" class="btn">
            Voltar
        </a>

    </div>

</main>

</body>
</html>
