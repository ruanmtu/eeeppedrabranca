<?php
/* O sistema não lê documentos: a leitura é feita fora, na IA da escola, e o modelo (JSON) é colado no cadastro.
 * Este arquivo continua existindo só para substituir a versão antiga no servidor (a publicação por FTP não apaga arquivos). */
header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode(['erro' => 'A leitura de documentos foi retirada do sistema. Recarregue a página (Ctrl+F5) e use o Preencher com a IA.'], JSON_UNESCAPED_UNICODE);
