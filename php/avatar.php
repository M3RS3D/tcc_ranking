<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['usuario_id'])) { http_response_code(401); exit; }
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || !validar_csrf($payload['csrf_token'] ?? null)) { http_response_code(403); echo json_encode(['erro'=>'csrf_invalido']); exit; }
$allowed = ['personagem' => ['🙂','🧑','👩','👨','🧙','🦸','🐱','🐼'], 'cabelo' => ['curto','longo','cacheado','liso'], 'acessorio' => ['nenhum','óculos','boné','coroa'], 'roupa' => ['camiseta','uniforme','moletom','fantasia']];
$avatar = [];
foreach ($allowed as $field => $options) { $value = $payload[$field] ?? ''; if (!in_array($value, $options, true)) { http_response_code(422); echo json_encode(['erro'=>'avatar_invalido']); exit; } $avatar[$field] = $value; }
foreach (['fundo','cor_personagem','cor_acessorios','cor_roupa','cor_cabelo'] as $field) { $value = $payload[$field] ?? ''; if (!preg_match('/^#[0-9a-f]{6}$/i', $value)) { http_response_code(422); echo json_encode(['erro'=>'cor_invalida']); exit; } $avatar[$field] = $value; }
if (($_SESSION['usuario_tipo'] ?? '') !== 'aluno') { http_response_code(403); echo json_encode(['erro'=>'somente_aluno']); exit; }
require_once 'conexao.php';
$id = (int) $_SESSION['usuario_id'];
$stmt = $conexao->prepare('UPDATE usuarios SET avatar = ? WHERE id = ? AND tipo = \'aluno\'');
$json = json_encode($avatar, JSON_UNESCAPED_UNICODE);
$stmt->bind_param('si', $json, $id);
if (!$stmt->execute() || $stmt->affected_rows === -1) { http_response_code(500); echo json_encode(['erro'=>'falha_ao_salvar']); exit; }
echo json_encode(['salvo'=>true]);
