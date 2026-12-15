# Seleção de Estudantes · EEEP Antonio Rodrigues de Oliveira

Cópia do sistema de seleção (o mesmo usado na EEEP Venceslau Vieira Batista), com os dados desta escola.
Sistema interno (só com login): cadastro dos candidatos, notas do 6º ao 9º ano, média e classificação
por curso (ampla concorrência, cota de residência na região da escola e PcD), resultados, cotas e matrículas.

**Tudo o que é desta escola fica em `includes/escola.php`** (nome, timbragem, contatos, cidade, bairros da cota).
Logos em `assets/img/`: `logo-escola.png` (brasão), `logo-ceara.png` (Governo do Ceará, à direita na timbragem),
`logo-branca.png` / `logo-escola-2026.png` (marca do sistema) e `favicon.png`.

## Colocar no ar
1. Crie um banco MySQL na hospedagem do site da seleção.
2. No GitHub (Settings › Secrets and variables › Actions) cadastre `FTP_SERVIDOR`, `FTP_USUARIO`, `FTP_SENHA`
   (`FTP_PASTA` é opcional: sem ela, envia para `public_html/` na raiz do FTP) e os do banco: `DB_HOST`, `DB_NOME`,
   `DB_USUARIO`, `DB_SENHA` e `SEL_CHAVE_INSTALACAO` (frase longa). A publicação monta o `includes/config.php`
   com eles; as tabelas são criadas sozinhas no primeiro acesso. Cada envio para a branch `main` publica sozinho.
3. Abra o site: ele pede a chave de instalação e cria o administrador. Depois cadastre a equipe em **Usuários**
   e confira cursos, vagas e bairros em **Configurações**.

## Leitura dos documentos (no aparelho, sem serviços externos)
Tudo roda no navegador do professor, sem custo e sem limite:
- `assets/js/leitura.js` — o leitor: Tesseract em português, carregado assim que a tela do candidato abre;
  2 leitores em paralelo em aparelhos bons. PDF com texto não passa no OCR (o texto sai direto do arquivo).
- `assets/js/imagem.js` — tratamento da foto: endireita (até 20°), contraste e preto e branco adaptativo.
- `assets/js/interpretar.js` — as regras de cada documento ("onde fica cada informação"):
  RG antigo, CIN (inclusive a zona MRZ do verso), certidão e comprovante de residência (Enel, Cagece,
  internet, declaração). No comprovante, pega o titular e o endereço do cliente, nunca o da empresa,
  e marca a cota de bairro mesmo com 1 letra lida errada.

Ordem da leitura: 1ª passada em cinza; se faltar campo, 2ª em preto e branco adaptativo; se a confiança vier
muito baixa (foto deitada ou de cabeça para baixo), tenta girando 90°/180° e fica com o giro de maior confiança.
O arquivo `ler.php` só existe para desativar a versão antiga no servidor (a publicação não apaga arquivos).
