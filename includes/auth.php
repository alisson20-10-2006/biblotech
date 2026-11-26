
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verifica se o usuário está autenticado
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

// Verifica se o perfil possui autorização
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    if (!in_array($_SESSION['tipo'] ?? '', $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}

// Verifica se o usuário é administrador
function ehAdmin(): bool
{
    return ($_SESSION['tipo'] ?? '') === 'admin';
}

// Verifica se o usuário é professor
function ehProfessor(): bool
{
    return ($_SESSION['tipo'] ?? '') === 'professor';
}

// Verifica se o usuário é aluno
function ehAluno(): bool
{
    return ($_SESSION['tipo'] ?? '') === 'aluno';
}

// Verifica se pode gerenciar usuários
function podeGerenciarUsuarios(): bool
{
    return ehAdmin() || ehProfessor();
}

// Verifica se pode gerenciar livros e empréstimos
function podeGerenciarSistema(): bool
{
    return ehAdmin() || ehProfessor();
}
