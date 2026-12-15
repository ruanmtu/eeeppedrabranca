<?php
/* Documentos da matrícula de um estudante, num PDF só, no visual do sistema (timbre da escola e quadros como a ficha de
   inscrição): requerimento de matrícula, ficha de saúde, perfil socioeconômico familiar e termo de compromisso.
   As informações são as dos formulários da escola; o que o sistema tem sai preenchido e o resto fica em branco para
   preencher ou marcar à caneta. Aberto pela impressora da tela Matrículas (?id=1&baixar=1 gera o PDF). */
require __DIR__ . '/includes/base.php';
require __DIR__ . '/includes/impressao.php';
exigir_login();
$c = q_um("SELECT * FROM sel_candidatos WHERE id = ? AND situacao <> 'excluido'", [(int)($_GET['id'] ?? 0)]);
if (!$c) { http_response_code(404); exit('Estudante não encontrado.'); }
$D = doc_dados();

$nasc = $c['nascimento'] ? date('d/m/Y', strtotime($c['nascimento'])) : '';
/* endereço guardado como "Rua, número": separa o número quando dá */
$rua = trim((string)$c['endereco']); $num = '';
if (preg_match('/^(.*?)[,\s]+(?:n[º°o.]*\s*)?(\d+[a-z]?|s\/?n)\s*$/iu', $rua, $mm)) { $rua = trim($mm[1], ' ,'); $num = $mm[2]; }
$pcd = (int)$c['pcd'] === 1;
$defs = array_filter(array_map('trim', explode(';', (string)($c['deficiencias'] ?? ''))));
$rede = (string)($c['rede'] ?? '');
$curso = 'Técnico em ' . $c['curso'];
$ano = (int)$c['ano'];

/* quadrinho de marcar (com X quando o sistema sabe a resposta) e uma opção com o texto ao lado */
/* o X marcado vai de um canto ao outro da caixa */
$cx = fn(bool $sim = false) => '<span class="cx">' . ($sim ? '<svg viewBox="0 0 10 10" preserveAspectRatio="none"><path d="M0 0L10 10M10 0L0 10" stroke="#000" stroke-width="1.3"/></svg>' : '') . '</span>';
$op = fn(string $t, bool $sim = false) => '<span class="opc">' . $cx($sim) . e($t) . '</span>';
/* grupo de opções em colunas fixas: os quadradinhos de uma linha ficam exatamente embaixo dos da linha de cima */
$ops = fn(array $lista, array $marcadas = [], int $n = 0) => '<div class="ops' . (count($lista) <= 2 ? ' curto' : '') . '" style="--n:' . ($n ?: count($lista)) . '">'
    . implode('', array_map(fn($t) => $op($t, in_array($t, $marcadas, true)), $lista)) . '</div>';
/* uma linha da grade de 6 colunas: [[rótulo, valor (texto ou HTML com 'html' => true), colunas], ...] */
$linha = function (array $cels): string {
    $h = ''; $n = count($cels);
    foreach ($cels as $i => $cel) {
        [$rot, $val, $sp] = $cel + [2 => 6];
        $html = !empty($cel['html']);
        $h .= '<div class="s' . $sp . ($i === $n - 1 ? ' fim' : '') . '"><small>' . e($rot) . '</small>' . ($html ? $val : '<b>' . e(trim((string)$val)) . '</b>') . '</div>';
    }
    return $h;
};
$titulo = fn(string $t, string $sub) => '<h1 class="faixa-doc">' . e($t) . '</h1><p class="sub">' . $sub . '</p>';
$sub = e($c['nome']) . ' · Inscrição ' . e($c['inscricao'] ?: '—') . ' · Curso ' . e($curso) . ' · Matrícula ' . $ano;
$local = '<p class="loc">' . e(ESCOLA['cidade'] . '-' . ESCOLA['uf']) . ', ______ de ____________________ de ________</p>';
$assina = fn(array $quem) => '<div class="assinas">' . implode('', array_map(fn($q) => '<div><div class="l"></div>' . e($q) . '</div>', $quem)) . '</div>';

doc_inicio('Matrícula · ' . $c['nome']);
?>
<style>
.mat .cab { margin-bottom: 8pt; } .mat .cab img { height: 17mm; margin-bottom: 8pt; }
.mat h1.faixa-doc { background: #bebebe; font-size: 15pt; line-height: 1; padding: 4pt 0; margin: 2px 0 5px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }   /* nome do documento sobre a faixa cinza, de margem a margem */
.mat .sub { margin-bottom: 8px; }
.mat .grade b { display: block; min-height: 12pt; }
.mat .grade > div { min-height: 31px; }
.mat .ops { display: grid; grid-template-columns: repeat(var(--n), minmax(max-content, 1fr)); justify-items: start; gap: 3px 14px; padding: 2px 0 1px; font-size: 8.5pt; }
.mat .ops.curto { grid-template-columns: repeat(var(--n), max-content); gap: 3px 22px; }
.mat .opc { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
.mat .cx { display: inline-block; width: 9.5pt; height: 9.5pt; border: .75pt solid #000; flex: 0 0 auto; position: relative; }
.mat .cx svg { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
.mat .qual { display: flex; align-items: flex-end; gap: 4px; font-size: 8.5pt; margin-top: 3px; } .mat .qual i { flex: 1; border-bottom: .6pt solid #000; height: 11pt; font-style: normal; }
.mat table.det { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 6px; }
.mat table.det th, .mat table.det td { border: .75pt solid #000; padding: 3px 6px; text-align: center; height: 20pt; }
.mat table.det th { background: #d9d9d9; font-size: 8pt; height: auto; }
.mat .foto-linha { display: flex; gap: 6px; } .mat .foto-linha .grade { flex: 1; margin-bottom: 0; }
.mat .foto { flex: 0 0 25mm; border: .75pt solid #000; display: grid; place-items: center; font-size: 7pt; color: #555; text-align: center; }
.mat .loc { text-align: center; font-size: 10pt; margin: 16px 0 34px; }
.mat .assinas { display: flex; gap: 14mm; justify-content: center; text-align: center; font-size: 8.5pt; }
.mat .assinas > div { flex: 0 1 75mm; } .mat .assinas .l { border-top: 1pt solid #000; margin-bottom: 3px; }
.mat .termo { font-size: 9pt; line-height: 1.32; text-align: justify; }
.mat .termo p { margin: 0 0 5px; } .mat .termo .itens { margin: 4px 0 6px; }
.mat .termo .item { display: flex; gap: 8px; align-items: flex-start; padding: 2.5px 6px 2.5px 3px; border-bottom: .5pt solid #bbb; }
.mat .termo .item > div { flex: 1; } .mat .termo .num { flex: 0 0 18px; height: 15px; margin-top: 1px; background: #bebebe; font-weight: 700; font-size: 8.5pt; text-align: center; line-height: 15px; }
.mat .aviso-doc { font-size: 7.5pt; color: #333; margin: 2px 0 6px; }
/* perfil: um pouco menor que a ficha de saúde para caber nas 2 folhas */
.mat.grande.medio .grade b { font-size: 10.5pt; } .mat.grande.medio .ops { font-size: 9.8pt; gap: 3px 14px; } .mat.grande.medio .cx { width: 10.5pt; height: 10.5pt; }
.mat.grande.medio .grade > div { min-height: 31px; padding: 2px 6px; } .mat.grande.medio h2 { margin: 7px 0 4px; } .mat.grande.medio .qual { font-size: 9.8pt; }
/* ficha de saúde, perfil e termo: letra maior para ler bem impresso (ocupam a folha toda) */
.mat.grande .grade small { font-size: 7.6pt; } .mat.grande .grade b { font-size: 11.5pt; min-height: 14pt; }
.mat.grande .grade > div { min-height: 34px; padding: 3px 7px; }
.mat.grande .ops { font-size: 11pt; gap: 4px 18px; padding: 3px 0 1px; } .mat.grande .qual { font-size: 11pt; margin-top: 5px; } .mat.grande .qual i { height: 15pt; }
.mat.grande .cx { width: 12pt; height: 12pt; } .mat.grande .opc { gap: 6px; }
.mat.grande h2 { font-size: 11pt; padding: 3px 7px; margin: 9px 0 5px; }
.mat.grande .termo { font-size: 12.5pt; line-height: 1.45; } .mat.grande .termo p { margin: 0 0 8px; }
.mat.grande .termo .item { padding: 6px 6px 6px 3px; gap: 10px; } .mat.grande .termo .num { flex-basis: 22px; height: 18px; line-height: 18px; font-size: 10pt; margin-top: 2px; }
.mat.grande .termo + .loc { margin: 26px 0 56px; }
.mat.grande .loc { font-size: 11.5pt; } .mat.grande .assinas { font-size: 10pt; }
@media print { .mat { break-inside: avoid; page-break-inside: avoid; overflow: hidden; } }
</style>

<!-- 1. REQUERIMENTO DE MATRÍCULA -->
<section class="folha ficha mat"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('REQUERIMENTO DE MATRÍCULA', $sub) ?>
    <h2>INFORMAÇÕES GERAIS</h2>
    <div class="foto-linha">
        <div class="grade">
            <?= $linha([['Nome do(a) aluno(a)', $c['nome'], 4], ['Matrícula SIGE', '', 2]]) ?>
            <?= $linha([['Nome social (estudante transgênero que deseja ser tratado(a) pelo nome social)', '', 6]]) ?>
            <?= $linha([['E-mail do(a) estudante', $c['email'], 4], ['Data de nascimento', $nasc, 2]]) ?>
            <?= $linha([['CPF', $c['cpf'], 2], ['RG', '', 2], ['Telefone do(a) aluno(a)', $c['telefone'], 2]]) ?>
        </div>
        <div class="foto">FOTO<br>3 × 4</div>
    </div>
    <div class="grade" style="border-top:0">
        <?= $linha([['Responsável', '', 4], ['Telefone do responsável', $c['telefone_resp'] ?? '', 2]]) ?>
    </div>

    <h2>DADOS ADICIONAIS DO(A) ALUNO(A)</h2>
    <div class="grade">
        <?= $linha([['Sexo', mb_strtoupper((string)($c['sexo'] ?? '')), 2], ['Nacionalidade', '', 2], ['Naturalidade', mb_strtoupper((string)($c['naturalidade'] ?? '')), 2]]) ?>
        <?= $linha([['Raça/cor', $ops(['Amarela', 'Branca', 'Indígena', 'Parda', 'Preta']), 3, 'html' => true], ['Povos e comunidades tradicionais', $ops(['Cigano', 'Quilombola', 'Nenhuma das opções']), 3, 'html' => true]]) ?>
        <?= $linha([['Endereço (rua)', $rua, 4], ['Nº', $num, 1], ['CEP', $c['cep'] ?? '', 1]]) ?>
        <?= $linha([['Bairro', $c['bairro'], 2], ['Município', $c['cidade'], 2], ['Distrito', '', 2]]) ?>
    </div>

    <h2>FILIAÇÃO</h2>
    <div class="grade">
        <?= $linha([['Filiação 1 (preferencialmente a mãe)', $c['mae'], 4], ['CPF', '', 1], ['RG', '', 1]]) ?>
        <?= $linha([['Profissão', '', 4], ['Telefone', '', 2]]) ?>
        <?= $linha([['Filiação 2 (preferencialmente o pai)', $c['pai'], 4], ['CPF', '', 1], ['RG', '', 1]]) ?>
        <?= $linha([['Profissão', '', 4], ['Telefone', '', 2]]) ?>
    </div>

    <h2>DADOS COMPLEMENTARES</h2>
    <div class="grade">
        <?= $linha([['O(a) estudante possui deficiência?', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => $pcd, 'Não' => !$pcd]))), 2, 'html' => true], ['Transporte escolar: utiliza?', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => false, 'Não' => false]))), 2, 'html' => true], ['Poder público responsável pelo transporte', $ops(['Municipal', 'Estadual'], array_keys(array_filter(['Municipal' => false, 'Estadual' => false]))), 2, 'html' => true]]) ?>
        <?= $linha([['Bolsa Família', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => false, 'Não' => false]))), 2, 'html' => true], ['Número do NIS do(a) estudante', '', 4]]) ?>
    </div>

    <h2>DETALHAMENTO DA MATRÍCULA</h2>
    <table class="det"><colgroup><col style="width:15%"><col style="width:27%"><col style="width:17%"><col></colgroup>
        <tr><th>ANO LETIVO</th><th>SÉRIE/TURMA</th><th>DATA DA MATRÍCULA</th><th>ASSINATURA DOS PAIS/RESPONSÁVEL</th></tr>
        <?php foreach (['1ª', '2ª', '3ª'] as $i => $serie): /* matrícula no 1º ano e rematrícula no 2º e no 3º */ ?>
        <tr><td><?= $ano + $i ?></td><td><?= $serie ?> SÉRIE · <?= e(mb_strtoupper((string)$c['curso'])) ?></td><td></td><td></td></tr>
        <?php endforeach; ?>
    </table>
    <?= $local ?>
    <?= $assina(['Professor(a) responsável pela matrícula', 'Secretário(a) escolar']) ?>
</div></section>

<!-- 2. FICHA DE SAÚDE -->
<section class="folha ficha mat grande"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('FICHA DE SAÚDE', $sub) ?>
    <h2>IDENTIFICAÇÃO</h2>
    <div class="grade">
        <?= $linha([['Nome do(a) estudante', $c['nome'], 4], ['Data de nascimento', $nasc, 2]]) ?>
        <?= $linha([['Nome do(a) responsável legal', '', 6]]) ?>
    </div>
    <h2>INFORMAÇÕES DE SAÚDE</h2>
    <div class="grade">
        <?= $linha([['1. Tipo sanguíneo / fator RH', '', 3], ['', $ops(['Não sei informar']), 3, 'html' => true]]) ?>
        <?= $linha([['2. Possui alguma deficiência comprovada por laudo, atestado ou relatório médico? (se sim, anexar documento comprobatório)', $ops(['Não', 'Sim'], array_keys(array_filter(['Não' => !$pcd, 'Sim' => $pcd]))), 6, 'html' => true]]) ?>
        <?php $tipos = array_map(fn($d) => $d === 'Transtorno do espectro autista (TEA)' ? 'Transtorno do espectro autista – TEA' : $d, SEL_DEFICIENCIAS);
              $marc = $pcd ? array_map(fn($d) => $d === 'Transtorno do espectro autista (TEA)' ? 'Transtorno do espectro autista – TEA' : $d, $defs) : []; ?>
        <div class="s6 fim"><small>Se marcou “sim”, qual tipo?</small><?= $ops($tipos, $marc, 3) ?></div>
        <?php foreach (['3. Possui algum problema de saúde?', '4. Faz acompanhamento médico regular?', '5. Toma alguma medicação de uso contínuo?', '6. Possui alergia a medicamento?',
                        '7. Possui alguma alergia alimentar comprovada por laudo, atestado ou relatório médico? (se sim, anexar documento comprobatório)',
                        '8. Possui algum impedimento, comprovado por laudo, atestado ou relatório médico, para a prática de exercícios físicos? (se sim, anexar documento comprobatório)'] as $q): ?>
        <div class="s6 fim"><small><?= e($q) ?></small><div class="qual"><?= $ops(['Não', 'Sim']) ?> <span>Qual(is)?</span><i></i></div></div>
        <?php endforeach; ?>
        <div class="s6 fim"><small>9. Existe algum outro dado de saúde relevante do(a) estudante que deva ser informado à escola?</small><div class="qual"><?= $ops(['Não', 'Sim']) ?> <span>Qual?</span><i></i></div><div class="qual"><i></i></div><div class="qual"><i></i></div></div>
    </div>
    <?= $local ?>
    <?= $assina(['Assinatura do(a) responsável legal']) ?>
</div></section>

<!-- 3. PERFIL SOCIOECONÔMICO FAMILIAR -->
<?php $esc = ['Nenhuma', 'Fundamental incompleto', 'Fundamental completo', 'Médio incompleto', 'Médio completo', 'Superior incompleto', 'Superior completo'];
$pessoa = fn(string $rot, string $nome) => $linha([[$rot, $nome, 4], ['Data de nascimento', '', 1], ['Idade', '', 1]])
    . $linha([['Endereço (rua)', '', 3], ['Nº', '', 1], ['Bairro', '', 1], ['Cidade', '', 1]])
    . $linha([['Escolaridade', $ops($esc, [], 4), 6, 'html' => true]])
    . $linha([['Profissão', '', 2], ['Está empregado(a)?', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => false, 'Não' => false]))), 2, 'html' => true], ['Telefone', '', 2]]); ?>
<section class="folha ficha mat grande medio"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('PERFIL SOCIOECONÔMICO FAMILIAR', $sub) ?>
    <div class="grade"><?= $linha([['Nome do(a) aluno(a)', $c['nome'], 4], ['Curso técnico', $curso, 2]]) ?></div>
    <h2>1. DADOS DOS PAIS OU RESPONSÁVEIS</h2>
    <div class="grade"><?= $pessoa('Nome da mãe', (string)$c['mae']) ?></div>
    <div class="grade"><?= $pessoa('Nome do pai', (string)$c['pai']) ?></div>
    <div class="grade"><?= $pessoa('Outro responsável', '') ?></div>
    <h2>2. DADOS DO(A) ALUNO(A)</h2>
    <div class="grade">
        <?= $linha([['Escola onde concluiu o Ensino Fundamental', $c['escola_origem'], 4], ['Rede da escola', $ops(['Pública', 'Privada'], array_keys(array_filter(['Pública' => $rede === 'publica', 'Privada' => $rede === 'privada']))), 2, 'html' => true]]) ?>
        <?= $linha([['Meio de transporte para chegar à EEEP', $ops(['A pé', 'Transporte próprio (carro, moto)', 'Bicicleta', 'Transporte coletivo (ônibus escolar)'], [], 2), 3, 'html' => true], ['Distância de casa até a EEEP', $ops(['Até 1 km', 'Entre 2 e 5 km', 'Entre 5 e 10 km', 'Mais de 10 km'], [], 2), 3, 'html' => true]]) ?>
    </div>
</div></section>
<section class="folha ficha mat grande medio"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('PERFIL SOCIOECONÔMICO FAMILIAR', $sub) ?>
    <h2>3. DADOS DA FAMÍLIA · MORADIA</h2>
    <div class="grade">
        <?= $linha([['Situação da moradia', $ops(['Própria', 'Alugada', 'Outro: __________']), 3, 'html' => true], ['Tipo de moradia', $ops(['Alvenaria', 'Barro/taipa', 'Madeira', 'Outro: ________'], [], 2), 3, 'html' => true]]) ?>
        <?= $linha([['Com quem o(a) estudante mora?', $ops(['Pai', 'Mãe', 'Ambos', 'Outros. Quem? ________________________']), 6, 'html' => true]]) ?>
        <?= $linha([['Quantos irmãos o(a) aluno(a) tem?', '', 3], ['Pessoas que moram na casa (incluindo o(a) aluno(a))', '', 3]]) ?>
        <?= $linha([['Tem acesso à internet em casa?', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => false, 'Não' => false]))), 2, 'html' => true], ['Dispositivo que usa para acessar a internet', $ops(['Telefone celular', 'Computador', 'Ambos']), 4, 'html' => true]]) ?>
    </div>
    <h2>RENDA FAMILIAR</h2>
    <div class="grade">
        <?= $linha([['Renda mensal da família', $ops(['Menos de um salário mínimo', 'De um a dois salários mínimos', 'De três a quatro salários mínimos', 'De quatro a cinco salários mínimos', 'Maior que cinco salários mínimos'], [], 3), 6, 'html' => true]]) ?>
        <?= $linha([['A família recebe algum benefício concedido pelo governo?', $ops(['Sim', 'Não'], array_keys(array_filter(['Sim' => false, 'Não' => false]))), 6, 'html' => true]]) ?>
    </div>
    <h2>4. ESCOLHA DA ESCOLA E DO CURSO TÉCNICO</h2>
    <div class="grade">
        <?= $linha([['Por que razão optou pela ' . ESCOLA['nome'] . '?', $ops(['É perto da residência', 'Pela qualidade de ensino', 'Pela jornada integral', 'Para ser preparado para o vestibular', 'Por indicação de outra pessoa', 'Para fazer curso técnico', 'Para ser preparado para o mercado de trabalho'], [], 3) . '<div class="qual" style="width:100%">' . $op('Outro motivo, qual?') . '<i></i></div>', 6, 'html' => true]]) ?>
        <?= $linha([['O que sabe sobre o curso técnico que o(a) aluno(a) cursará?', $ops(['Nada sei', 'Pouco sei', 'Tenho noções básicas', 'Conheço bem o curso']), 6, 'html' => true]]) ?>
        <?= $linha([['Principal motivo da escolha do curso técnico', $ops(['Afinidade do(a) aluno(a) com o curso', 'Sugestão da família', 'Não tinha outra opção', 'Por ser um curso bem conceituado no mercado de trabalho'], [], 2) . '<div class="qual" style="width:100%">' . $op('Outro, qual?') . '<i></i></div>', 6, 'html' => true]]) ?>
        <?= $linha([['De onde obteve informações sobre o curso que o(a) aluno(a) irá cursar?', $ops(['Livros, revistas', 'Internet, TV, rádio', 'Na própria escola', 'Profissionais que já atuaram na área', 'Não tinha outra opção'], [], 3) . '<div class="qual" style="width:100%">' . $op('Outro, qual?') . '<i></i></div>', 6, 'html' => true]]) ?>
    </div>
    <?= $local ?>
    <?= $assina(['Assinatura do(a) responsável pelo(a) aluno(a)']) ?>
</div></section>

<!-- 4. TERMO DE COMPROMISSO -->
<section class="folha ficha mat grande"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('TERMO DE COMPROMISSO', $sub) ?>
    <div class="grade">
        <?= $linha([['Responsável legal', '', 4], ['CPF do responsável', '', 2]]) ?>
        <?= $linha([['Aluno(a)', $c['nome'], 4], ['Curso técnico', $curso, 2]]) ?>
    </div>
    <div class="termo">
        <p>De acordo com o Estatuto da Criança e do Adolescente – ECA: “Aos pais incumbe o dever de sustento, guarda e educação dos filhos menores, cabendo-lhes ainda, no interesse destes, a obrigação de cumprir e fazer cumprir as determinações judiciais”. Isto quer dizer que os pais têm o dever de cuidar dos filhos e acompanhar a vida escolar destes.</p>
        <p>Nestes termos, eu, responsável legal pelo(a) aluno(a) acima identificado(a), comprometo-me a aceitar <b>TODAS</b> as normas abaixo estabelecidas como meio para o bom andamento do ensino e da aprendizagem.</p>
        <h2>NORMAS DA ESCOLA</h2>
        <div class="itens">
            <div class="item"><span class="num">1</span><div><b>Respeitar os horários.</b> Entrada: às 7h10min – tolerância até as 7h20min. Após o término do tempo o portão será fechado e o(a) aluno(a) atrasado(a) voltará. Saída: depois desse horário, a escola tornar-se-á isenta de qualquer problema que possa acontecer com seu(sua) filho(a).</div></div>
            <div class="item"><span class="num">2</span><div>É obrigatório o uso do fardamento completo: blusa, calça verde e tênis, não sendo permitido, na ausência da calça verde, o uso de calça na cor preta.</div></div>
            <div class="item"><span class="num">3</span><div>É proibido o uso de telefone celular, boné, óculos escuros, aparelho eletrônico, objetos cortantes, cabendo à escola a autorização de revista em bolsas, mochilas e armários.</div></div>
            <div class="item"><span class="num">4</span><div>Proibido o consumo de alimentação no horário de aula, bem como entrada de quentinhas ou alimentos que não sejam com autorização do médico especializado.</div></div>
            <div class="item"><span class="num">5</span><div>É de responsabilidade do(a) aluno(a) e responsáveis a organização do material escolar, como caderno, livros, trabalhos e resumos semanais, conforme agenda proposta pela escola e/ou professores.</div></div>
            <div class="item"><span class="num">6</span><div>O(a) aluno(a) que danificar qualquer coisa (rabiscar paredes, livros, carteiras etc.): o responsável pelo(a) estudante será chamado à escola para providenciar a restauração do objeto danificado.</div></div>
            <div class="item"><span class="num">7</span><div>Qualquer tipo de violência física ou verbal, a escola fará ocorrência e tomará as devidas providências, que poderão acarretar termos ou suspensão.</div></div>
        </div>
    </div>
</div></section>
<section class="folha ficha mat grande"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <?= $titulo('TERMO DE COMPROMISSO', $sub) ?>
    <div class="termo">
        <h2>NORMAS DA ESCOLA (continuação)</h2>
        <div class="itens">
            <div class="item"><span class="num">8</span><div>É proibida a saída de alunos antes do término do horário das aulas, especialmente às sextas-feiras. No caso da necessidade de o(a) estudante sair antes do término do horário de aula, ele(a) só será liberado(a) mediante a presença dos responsáveis ou autorização por escrito.</div></div>
            <div class="item"><span class="num">9</span><div>Cabe aos pais a responsabilidade pela frequência escolar do(a) estudante; preocupar-se com os elevados níveis de reprovação em cada bloco semanal, devendo repensar e organizar tempo e espaços reservados ao estudo domiciliar.</div></div>
            <div class="item"><span class="num">10</span><div>Cabe aos responsáveis o comprometimento com as reuniões ordinárias e extraordinárias, solenidades e comemorações escolares, sem pressa, atrasos ou ausências.</div></div>
            <div class="item"><span class="num">11</span><div>Proibidas as saídas ao banheiro, passeios pelos corredores da escola, ausências da sala de aula e atrasos depois dos intervalos sem a prévia autorização dos professores.</div></div>
            <div class="item"><span class="num">12</span><div>O(a) estudante ausente no bloco de provas deverá apresentar atestado ou declaração médica.</div></div>
            <div class="item"><span class="num">13</span><div>Autorizo a divulgação dos resultados das avaliações externas, seleções, concursos, olimpíadas, congressos e feiras nos quais o(a) estudante tenha obtido destaque positivo, como forma de valorização da conquista e motivação aos demais estudantes.</div></div>
        </div>
        <p>Declaro que estou ciente e concordo com todas as normas escolares supracitadas e que estas precisam ser respeitadas para o bom andamento e organização escolar.</p>
    </div>
    <?= $local ?>
    <?= $assina(['Assinatura do(a) responsável', 'Assinatura do(a) estudante']) ?>
</div></section>

<?php if (isset($_GET['baixar'])): $nomeArq = 'Matricula ' . ($c['inscricao'] ?: '') . ' ' . $c['nome']; ?>
<script src="assets/vendor/pdf/html-to-image.js"></script><script src="assets/vendor/pdf/pdf-lib.min.js"></script>
<script>
/* modo baixar: cada documento vira uma página A4 (diminui um pouco se passar da folha) e o PDF vai para a tela Matrículas */
(async function () {
  const avisar = m => parent.postMessage(Object.assign({ selFicha: true }, m), location.origin);
  try {
    await document.fonts.ready; await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
    const { PDFDocument } = PDFLib, pdf = await PDFDocument.create(), MM = 72 / 25.4;
    const W = 210 * MM, H = 297 * MM, mE = 14 * MM, mD = 11.7 * MM, mT = 10 * MM, mB = 10 * MM;
    /* as folhas viram imagem ao mesmo tempo; depois entram no PDF na ordem */
    const fol = [...document.querySelectorAll('.mat .encaixe')]; fol.forEach(el => el.style.zoom = '');
    /* JPEG em 200 dpi: nítido na impressão e bem mais rápido que PNG (o PDF só guarda a imagem, sem recompactar) */
    const jpgs = await Promise.all(fol.map(el => htmlToImage.toJpeg(el, { pixelRatio: 2.2, quality: 0.9, backgroundColor: '#ffffff', skipFonts: true, cacheBust: false })));
    for (const jpg of jpgs) {
      const img = await pdf.embedJpg(jpg), maxW = W - mE - mD, maxH = H - mT - mB;
      const k = Math.min(maxW / img.width, maxH / img.height), w = img.width * k, h = img.height * k;
      pdf.addPage([W, H]).drawImage(img, { x: mE + (maxW - w) / 2, y: H - mT - h, width: w, height: h });
    }
    pdf.setTitle(<?= json_encode($nomeArq, JSON_UNESCAPED_UNICODE) ?>);
    avisar({ ok: true, bytes: await pdf.save(), nome: <?= json_encode(trim(preg_replace('/[^\pL\pN\- ]+/u', '', $nomeArq)) . '.pdf', JSON_UNESCAPED_UNICODE) ?> });
  } catch (e) { avisar({ ok: false, erro: String(e && e.message || e) }); }
})();
</script>
<?php else: ?>
<script>
/* Ctrl+P: cada documento cabe numa folha (diminui um pouco se passar da altura útil) */
(function () {
  const MM = 96 / 25.4, LIMITE = 244 * MM;
  function encaixar() { document.querySelectorAll('.mat .encaixe').forEach(el => { el.style.zoom = ''; const h = el.scrollHeight; if (h > LIMITE) el.style.zoom = (LIMITE / h).toFixed(3); }); }
  addEventListener('load', encaixar); addEventListener('beforeprint', encaixar); encaixar();
})();
</script>
<?php endif; doc_fim();
