<?php
require_once 'autorizacao.php';
iniciar_sessao_segura();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['usuario_id'])) { http_response_code(401); exit; }
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || !validar_csrf($payload['csrf_token'] ?? null)) { http_response_code(403); echo json_encode(['erro'=>'csrf_invalido']); exit; }
$allowed = ['sexo'=>['feminino','masculino'], 'cabelo'=>['liso','curto','raspado','ondulado','cacheado','afro','trancas','coque','longo','longo_liso','longo_ondulado'], 'acessorio'=>['nenhum','oculos','oculos_redondo','oculos_sol','bone','coroa','tiara'], 'roupa'=>['camiseta','uniforme','moletom','jaqueta','vestido','esportiva','fantasia']];
$avatar = [];
foreach ($allowed as $field => $options) { $value = $payload[$field] ?? ''; if (!in_array($value, $options, true)) { http_response_code(422); echo json_encode(['erro'=>'avatar_invalido']); exit; } $avatar[$field] = $value; }
foreach (['cor_pele','cor_olhos','cor_roupa','cor_roupa_secundaria','cor_cabelo'] as $field) { $value = $payload[$field] ?? ''; if (!preg_match('/^#[0-9a-f]{6}$/i', $value)) { http_response_code(422); echo json_encode(['erro'=>'cor_invalida']); exit; } $avatar[$field] = $value; }
if (!in_array(($_SESSION['usuario_tipo'] ?? ''), ['aluno','professor','admin'], true)) { http_response_code(403); echo json_encode(['erro'=>'tipo_invalido']); exit; }
require_once 'conexao.php';
$id = (int) $_SESSION['usuario_id'];
$stmt = $conexao->prepare('UPDATE usuarios SET avatar = ? WHERE id = ?');
if (!$stmt) { http_response_code(500); echo json_encode(['erro'=>'falha_ao_salvar']); exit; }
$json = json_encode($avatar, JSON_UNESCAPED_UNICODE);
$stmt->bind_param('si', $json, $id);
if (!$stmt->execute()) { http_response_code(500); echo json_encode(['erro'=>'falha_ao_salvar']); exit; }
echo json_encode(['salvo'=>true]);
