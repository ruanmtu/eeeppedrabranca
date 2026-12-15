<?php
/* Sem tela de primeiro acesso: os usuários são cadastrados direto no banco (tabela sel_usuarios).
 * O arquivo continua existindo só para substituir a versão antiga no servidor (a publicação não apaga arquivos). */
header('Location: index.php', true, 302);
exit;
