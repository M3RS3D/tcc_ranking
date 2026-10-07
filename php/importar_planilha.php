<?php
// Endpoint antigo desativado: mantinha um segundo importador sem o escopo
// de turma e limites aplicados pelo importar_notas.php.
require_once 'autorizacao.php';
iniciar_sessao_segura();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../pages/acesso.html');
} elseif (in_array($_SESSION['usuario_tipo'] ?? '', ['professor', 'admin'], true)) {
    header('Location: professores.php');
} else {
    header('Location: ../pages/dashboard.html');
}
exit;
