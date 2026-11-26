
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$tipoMensagem = '';

$usuarios = $pdo->query(
    "SELECT id, nome
     FROM usuarios
     WHERE tipo = 'aluno'
     AND status = 'ativo'
     ORDER BY nome"
)->fetchAll(PDO::FETCH_ASSOC);

$livros = $pdo->query(
    "SELECT id, titulo, quantidade_disponivel
     FROM livros
     WHERE quantidade_disponivel > 0
     ORDER BY titulo"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario_id = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
    $livro_id = filter_input(INPUT_POST, 'livro_id', FILTER_VALIDATE_INT);
    $data_devolucao_prevista = $_POST['data_devolucao_prevista'] ?? '';

    try {

        // Valida os dados recebidos
        if (!$usuario_id || !$livro_id || empty($data_devolucao_prevista)) {
            throw new Exception('Preencha todos os campos corretamente.');
        }

        // Verifica se a data de devolução é válida
        $data = DateTime::createFromFormat('Y-m-d', $data_devolucao_prevista);

        if (!$data || $data->format('Y-m-d') !== $data_devolucao_prevista) {
            throw new Exception('Informe uma data de devolução válida.');
        }

        if ($data_devolucao_prevista < date('Y-m-d')) {
            throw new Exception('A data de devolução não pode ser anterior à data atual.');
        }

        // Inicia a transação
        $pdo->beginTransaction();

        // Verifica se o aluno existe e está ativo
        $stmt = $pdo->prepare(
            "SELECT id
             FROM usuarios
             WHERE id = ?
             AND tipo = 'aluno'
             AND status = 'ativo'"
        );

        $stmt->execute([$usuario_id]);

        if (!$stmt->fetch()) {
            throw new Exception('Aluno não encontrado ou inativo.');
        }

        // Verifica a disponibilidade do livro e bloqueia sua linha
        $stmt = $pdo->prepare(
            "SELECT id, quantidade_disponivel
             FROM livros
             WHERE id = ?
             FOR UPDATE"
        );

        $stmt->execute([$livro_id]);

        $livro = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$livro) {
            throw new Exception('Livro não encontrado.');
        }

        if ($livro['quantidade_disponivel'] <= 0) {
            throw new Exception('Empréstimo não permitido. Livro indisponível.');
        }

        // Registra o empréstimo
        $stmt = $pdo->prepare(
            "INSERT INTO emprestimos
            (usuario_id, livro_id, data_retirada, data_devolucao_prevista, status)
            VALUES (?, ?, CURDATE(), ?, 'ativo')"
        );

        $stmt->execute([
            $usuario_id,
            $livro_id,
            $data_devolucao_prevista
        ]);

        // Diminui a quantidade disponível do livro
        $stmt = $pdo->prepare(
            "UPDATE livros
             SET quantidade_disponivel = quantidade_disponivel - 1
             WHERE id = ?
             AND quantidade_disponivel > 0"
        );

        $stmt->execute([$livro_id]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Não foi possível atualizar a quantidade do livro.');
        }

        // Confirma a operação
        $pdo->commit();

        $mensagem = 'Empréstimo registrado com sucesso!';
        $tipoMensagem = 'sucesso';

        // Atualiza a lista de livros disponíveis
        $livros = $pdo->query(
            "SELECT id, titulo, quantidade_disponivel
             FROM livros
             WHERE quantidade_disponivel > 0
             ORDER BY titulo"
        )->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {

        // Desfaz as operações em caso de erro
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $mensagem = $e->getMessage();
        $tipoMensagem = 'erro';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo empréstimo</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">

        <h1>Novo empréstimo</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label for="usuario_id">Aluno</label>

            <select name="usuario_id" id="usuario_id" required>
                <option value="">Selecione</option>

                <?php foreach ($usuarios as $usuario): ?>
                    <option value="<?= $usuario['id'] ?>"
                        <?= (isset($usuario_id) && $usuario_id == $usuario['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="livro_id">Livro</label>

            <select name="livro_id" id="livro_id" required>
                <option value="">Selecione</option>

                <?php foreach ($livros as $livro): ?>
                    <option value="<?= $livro['id'] ?>"
                        <?= (isset($livro_id) && $livro_id == $livro['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        — <?= $livro['quantidade_disponivel'] ?> disponível(is)
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="data_devolucao_prevista">
                Data prevista para devolução
            </label>

            <input
                type="date"
                name="data_devolucao_prevista"
                id="data_devolucao_prevista"
                min="<?= date('Y-m-d') ?>"
                value="<?= htmlspecialchars($data_devolucao_prevista ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">
                Registrar empréstimo
            </button>

        </form>

    </div>
</main>

</body>
</html>
