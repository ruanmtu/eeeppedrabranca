<?php
/* Chamado pela página aberta a cada 4 minutos: mantém a sessão de quem está trabalhando */
require __DIR__ . '/includes/base.php';
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
if (usuario()) { $_SESSION['sel_visto'] = time(); echo 'ok'; } else { http_response_code(401); echo 'sair'; }
