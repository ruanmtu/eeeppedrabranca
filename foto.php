<?php
/* Foto da conta de um usuário (só para quem está logado). ?v= muda quando a foto é trocada, então pode ficar em cache. */
require __DIR__ . '/includes/base.php';
exigir_login();
$f = q_um('SELECT foto FROM sel_usuarios WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
$bin = $f && $f['foto'] ? base64_decode((string)$f['foto'], true) : false;
$info = $bin ? @getimagesizefromstring($bin) : false;
if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) { http_response_code(404); exit; }
header('Content-Type: ' . $info['mime']);
header('Content-Length: ' . strlen($bin));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=31536000, immutable');
echo $bin;
