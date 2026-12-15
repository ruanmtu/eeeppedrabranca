<?php
/* Marca (ou desmarca) a ficha de inscrição (lista de candidatos) ou os documentos de matrícula (tela Matrículas) como impressos */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (!eh_post()) { http_response_code(405); exit('{"ok":false}'); }
csrf_verificar();
$id = (int)($_POST['id'] ?? 0); $marcar = ($_POST['marcar'] ?? '1') === '1';
$c = q_um("SELECT id, nome, inscricao FROM sel_candidatos WHERE id = ? AND situacao <> 'excluido'", [$id]);
if (!$c) { http_response_code(404); exit('{"ok":false}'); }
$mat = ($_POST['tipo'] ?? '') === 'matricula'; $col = $mat ? 'matricula_impressa' : 'impresso';
if ($marcar) q("UPDATE sel_candidatos SET {$col}_em = ?, {$col}_por = ? WHERE id = ?", [agora(), $u['id'], $id]);
else q("UPDATE sel_candidatos SET {$col}_em = NULL, {$col}_por = NULL WHERE id = ?", [$id]);
$oque = $mat ? 'matrícula impressa' : 'ficha impressa';
registrar(($marcar ? 'marcou ' : 'desmarcou ') . $oque, $c['nome'] . ' · ' . ($c['inscricao'] ?? ''));
echo json_encode(['ok' => true, 'impresso' => $marcar, 'quando' => $marcar ? date('d/m/Y \\à\\s H:i') : null], JSON_UNESCAPED_UNICODE);
