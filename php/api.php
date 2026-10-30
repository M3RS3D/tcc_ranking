<?php
// Funcoes comuns das APIs JSON (atividades, respostas, relatorios).
require_once __DIR__ . '/autorizacao.php';
require_once __DIR__ . '/calculos.php';
iniciar_sessao_segura();
header('Content-Type: application/json; charset=utf-8');

function api_responder($dados, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function api_erro(string $mensagem, int $codigo = 400): void
{
    api_responder(['erro' => $mensagem], $codigo);
}

function api_usuario(): array
{
    if (empty($_SESSION['usuario_id'])) {
        api_erro('Faça login para continuar.', 401);
    }
    return ['id' => (int) $_SESSION['usuario_id'], 'tipo' => $_SESSION['usuario_tipo'] ?? 'aluno'];
}

function api_exigir_aluno(): int
{
    $u = api_usuario();
    if ($u['tipo'] !== 'aluno') {
        api_erro('Área exclusiva para alunos.', 403);
    }
    return $u['id'];
}

function api_exigir_professor(): int
{
    $u = api_usuario();
    if (!in_array($u['tipo'], ['professor', 'admin'], true)) {
        api_erro('Área exclusiva para professores.', 403);
    }
    return $u['id'];
}

/** Le o corpo JSON de um POST e confere o token CSRF. */
function api_corpo_post(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        api_erro('Método não permitido.', 405);
    }
    $corpo = json_decode(file_get_contents('php://input'), true);
    if (!is_array($corpo)) {
        api_erro('Requisição inválida.', 400);
    }
    if (!validar_csrf($corpo['csrf_token'] ?? null)) {
        api_erro('Sessão expirada. Recarregue a página.', 403);
    }
    return $corpo;
}

function api_hoje_vencido(?string $dataEntrega): bool
{
    return $dataEntrega !== null && $dataEntrega < date('Y-m-d');
}
