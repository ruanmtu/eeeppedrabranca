<?php
/* Cadastro / edição de candidato: dados e notas do 6º ao 9º ano (preenchidos pelo modelo da IA ou à mão) */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$ano = sel_ano(); $cursos = sel_cursos();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$c = $id ? q_um('SELECT * FROM sel_candidatos WHERE id = ? AND ano = ?', [$id, $ano]) : null;
if ($id && !$c) { flash('erro', 'Candidato não encontrado.'); redirecionar('candidatos.php'); }

$nota = function ($v) {
    $v = trim(str_replace(',', '.', (string)$v)); if ($v === '' || !is_numeric($v)) return null;
    $v = (float)$v; if ($v > 10 && $v <= 100) $v /= 10;
    return $v < 0 || $v > 10 ? false : round($v, 2);
};

if (eh_post()) {
    csrf_verificar();
    if (($_POST['acao'] ?? '') === 'excluir' && $c) {
        if (!eh_admin()) { flash('erro', 'Só o administrador pode excluir candidatos.'); redirecionar('candidato.php?id=' . $id); }
        /* vai para a lixeira (dá para restaurar); apagar de vez só na lixeira */
        q("UPDATE sel_candidatos SET situacao = 'excluido', atualizado_por = ?, atualizado_em = ? WHERE id = ?", [$u['id'], agora(), $id]); registrar('excluiu', $c['nome'] . ' · ' . ($c['inscricao'] ?? ''));
        flash('ok', $c['nome'] . ' foi para a lixeira. Para desfazer: Candidatos › filtro Lixeira › Restaurar.'); redirecionar('candidatos.php');
    }
    $f = fn($k, $n = 160) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
    $M = fn($k, $n = 160) => mb_strtoupper($f($k, $n));   // nomes e endereço sempre em letra maiúscula
    $d = ['nome' => $M('nome'), 'cpf' => cpf_fmt($f('cpf', 20)), 'nascimento' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $f('nascimento')) ? $f('nascimento') : null,
          'pai' => $M('pai'), 'mae' => $M('mae'), 'email' => mb_strtolower($f('email')), 'telefone' => $f('telefone', 30), 'telefone_resp' => $f('telefone_resp', 30),
          'endereco' => $M('endereco', 255), 'bairro' => $M('bairro', 120), 'cidade' => $M('cidade', 120), 'escola_origem' => $M('escola_origem'),
          'naturalidade' => $M('naturalidade', 120), 'sexo' => in_array($f('sexo', 20), ['Feminino', 'Masculino'], true) ? $f('sexo', 20) : null,
          'titular' => $M('titular'), 'cep' => $f('cep', 10),
          'curso' => $f('curso', 60), 'cota_bairro' => ($_POST['concorrencia'] ?? '') === 'territorio' ? 1 : 0, 'concorre_pcd' => ($_POST['concorrencia'] ?? '') === 'pcd' && ($_POST['deficiente'] ?? '') === 'sim' ? 1 : 0, 'pcd' => ($_POST['deficiente'] ?? '') === 'sim' ? 1 : 0, 'obs' => $f('obs', 500)];
    /* estudante com deficiência: tipos marcados; rede e concorrência passam a "não se aplica" (concorre pela vaga PCD) */
    $d['deficiencias'] = $d['pcd'] ? implode('; ', array_values(array_intersect(SEL_DEFICIENCIAS, (array)($_POST['deficiencias'] ?? [])))) : null;
    /* todo estudante tem rede (pública ou privada) e concorrência (ampla ou região da escola); o PcD concorre também na lista PcD */
    $d['rede'] = in_array($_POST['rede'] ?? '', ['publica', 'privada'], true) ? $_POST['rede'] : null;
    $erros = [];
    if (!in_array($_POST['deficiente'] ?? '', ['sim', 'nao'], true)) $erros[] = 'Responda se o estudante tem deficiência (Sim ou Não).';
    elseif ($d['pcd'] && $d['deficiencias'] === '') $erros[] = 'Marque qual é a deficiência do estudante.';
    if (!$d['rede']) $erros[] = 'Escolha o tipo de rede: pública ou privada.';
    /* uma cota só: PcD (quem tem deficiência) ou residência na região da escola; sem cota, só a ampla da rede */
    $concOk = $d['pcd'] ? ['pcd', 'territorio'] : ['ampla', 'territorio'];
    if (!in_array($_POST['concorrencia'] ?? '', $concOk, true)) $erros[] = $d['pcd'] ? 'Escolha a cota do estudante com deficiência: PcD ou residência na região da escola.' : 'Escolha a concorrência: ampla ou residência na região da escola.';
    if (mb_strlen($d['nome']) < 5) $erros[] = 'Preencha o nome completo do candidato.';
    if (!isset($cursos[$d['curso']])) $erros[] = 'Escolha o curso.';
    if ($d['cpf'] !== '' && !cpf_valido($d['cpf'])) $erros[] = 'O CPF ' . $d['cpf'] . ' não é válido. Confira os números.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'O e-mail não parece válido.';
    if (!$erros && $d['cpf'] !== '' && ($dup = q_um('SELECT id, nome, situacao FROM sel_candidatos WHERE ano = ? AND cpf = ? AND id <> ?', [$ano, $d['cpf'], $id]))) $erros[] = 'Já existe um candidato com esse CPF: ' . $dup['nome'] . ($dup['situacao'] === 'excluido' ? ' (está na lixeira: restaure em Candidatos › Lixeira)' : '') . '.';
    // notas
    $notas = ['6' => [], '7' => [], '8' => [], '9' => []];
    foreach ((array)($_POST['d68'] ?? []) as $i => $disc) {
        $disc = sel_disc_nome(mb_substr(trim((string)$disc), 0, 60)); if ($disc === '') continue;
        foreach (['6', '7', '8'] as $a) { $v = $nota($_POST['n' . $a][$i] ?? ''); if ($v === false) $erros[] = "Nota inválida em $disc ({$a}º ano): use de 0 a 10."; elseif ($v !== null) $notas[$a][$disc] = $v; }
    }
    foreach ((array)($_POST['d9'] ?? []) as $i => $disc) {
        $disc = sel_disc_nome(mb_substr(trim((string)$disc), 0, 60)); if ($disc === '') continue;
        /* 9º ano: uma média por disciplina (a da declaração da escola) */
        $v = $nota($_POST['m9'][$i] ?? '');
        if ($v === false) $erros[] = "Nota inválida em $disc (média do 9º ano): use de 0 a 10."; elseif ($v !== null) $notas['9'][$disc] = $v;
    }
    $m = notas_media($notas);
    if ($erros) {
        foreach (array_unique($erros) as $e1) flash('erro', $e1);
        $_SESSION['sel_form'] = $_POST;
        redirecionar('candidato.php' . ($id ? '?id=' . $id : ''));
    }
    /* CPF é opcional (há estudante só com certidão de nascimento): vazio vira NULL, que não conflita com outros sem CPF */
    if ($d['cpf'] === '') $d['cpf'] = null;
    $extra = ['notas' => json_encode($notas, JSON_UNESCAPED_UNICODE), 'media' => $m['media']];
    /* número de inscrição: único por curso (001-ADM, 002-ADM…). Dado na hora de salvar; se dois professores salvarem
       juntos no mesmo curso, quem chegar depois fica com o número seguinte. Trocar de curso dá um número novo. */
    $gravar = function (array $cols, bool $novo, bool $numerar) use ($d, $ano, $id) {
        for ($t = 0; $t < 5; $t++) {
            if ($numerar) [$cols['inscricao_seq'], $cols['inscricao']] = sel_proxima_inscricao($d['curso'], $ano);
            try {
                if ($novo) { q('INSERT INTO sel_candidatos (' . implode(', ', array_keys($cols)) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($cols)); return [(int)db()->lastInsertId(), $cols['inscricao'] ?? null]; }
                q('UPDATE sel_candidatos SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($cols))) . ' WHERE id = ?', [...array_values($cols), $id]);
                return [$id, $cols['inscricao'] ?? null];
            } catch (PDOException $ex) { if (!$numerar || $ex->getCode() !== '23000' || str_contains($ex->getMessage(), 'cpf')) throw $ex; }
        }
        throw new RuntimeException('Não foi possível gerar o número de inscrição. Tente salvar de novo.');
    };
    if ($c) {
        $troca = $c['curso'] !== $d['curso'] || empty($c['inscricao']);
        [, $insc] = $gravar($d + $extra + ['atualizado_por' => $u['id'], 'atualizado_em' => agora()], false, $troca);
        $insc = $insc ?: $c['inscricao'];
        registrar($troca && $c['inscricao'] ? 'trocou de curso' : 'editou', $d['nome'] . ($troca && $c['inscricao'] ? ' · ' . $c['inscricao'] . ' (' . $c['curso'] . ') → ' . $insc . ' (' . $d['curso'] . ')' : ' · ' . $insc));
        flash('ok', $d['nome'] . ' atualizado(a). Inscrição ' . $insc . ($troca && $c['inscricao'] ? ' (novo número, curso trocado)' : '') . '. Média: ' . nota_fmt($m['media'], 5) . '.');
    } else {
        [$id, $insc] = $gravar($d + $extra + ['criado_por' => $u['id'], 'criado_em' => agora(), 'ano' => $ano, 'situacao' => 'ativo'], true, true);
        registrar('cadastrou', $d['nome'] . ' · ' . $insc);
        flash('ok', $d['nome'] . ' cadastrado(a) com a inscrição ' . $insc . '. Média: ' . nota_fmt($m['media'], 5) . '.');
    }
    if (($_POST['depois'] ?? '') === 'novo') redirecionar('candidato.php');
    redirecionar('candidatos.php?ver=' . $id);
}

/* valores do formulário (volta com o que foi digitado se deu erro) */
$v = $_SESSION['sel_form'] ?? null; unset($_SESSION['sel_form']);
$notas = $c ? (json_decode((string)$c['notas'], true) ?: []) : [];
if ($v) {
    $notas = ['6' => [], '7' => [], '8' => [], '9' => []];
    foreach ((array)($v['d68'] ?? []) as $i => $disc) if (trim($disc) !== '') foreach (['6', '7', '8'] as $a) $notas[$a][$disc] = $v['n' . $a][$i] ?? '';
    foreach ((array)($v['d9'] ?? []) as $i => $disc) if (trim($disc) !== '') $notas['9'][$disc] = $v['m9'][$i] ?? '';
}
$val = fn($k) => $v[$k] ?? ($c[$k] ?? '');
$disc68 = array_values(array_unique(array_merge(array_keys($notas['6'] ?? []), array_keys($notas['7'] ?? []), array_keys($notas['8'] ?? []))));
if (!$disc68) $disc68 = SEL_DISC_PADRAO;
$disc9 = array_keys($notas['9'] ?? []) ?: SEL_DISC_PADRAO;
$fmt = fn($x) => $x === null || $x === '' ? '' : str_replace('.', ',', (string)$x);

$titulo = $c ? 'Editar candidato' : 'Novo candidato';
/* só no sistema (não sai na ficha): quem fez a inscrição e quando, e a última alteração */
$_quem = fn($uid) => $uid ? (q_valor('SELECT nome FROM sel_usuarios WHERE id = ?', [(int)$uid]) ?: 'usuário removido') : 'não registrado';
$_quando = fn($d) => $d ? date('d/m/Y \à\s H:i', strtotime($d)) : '';
if ($c) {
    $subtitulo = $c['nome'] . ' · Inscrito por ' . $_quem($c['criado_por']) . ($c['criado_em'] ? ' em ' . $_quando($c['criado_em']) : '')
        . ($c['atualizado_em'] && $c['atualizado_por'] ? ' · Última alteração por ' . $_quem($c['atualizado_por']) . ' em ' . $_quando($c['atualizado_em']) : '');
}
$subtitulo = $c ? $subtitulo : 'Cole o modelo da IA para preencher tudo de uma vez. Depois é só conferir com os documentos.';
$acoes_cab = $c ? '<a class="btn btn-light" href="candidatos.php"><i class="bi bi-arrow-left me-1"></i>Voltar</a>' : '';
require __DIR__ . '/includes/topo.php';
?>
<form method="post" id="fCand" autocomplete="off" novalidate>
<?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">

<?php
/* instrução para a IA da escola: devolve um JSON que o sistema entende (campos e listas iguais aos do sistema) */
$_ia_cursos = implode(' | ', array_map(fn($x) => '"' . $x . '"', array_keys($cursos)));
$_ia_disc = implode(', ', SEL_DISC_PADRAO);
$_ia_def = implode(' | ', array_map(fn($x) => '"' . $x . '"', SEL_DEFICIENCIAS));
$_ia_notas = fn($ano) => '{ ' . implode(', ', array_map(fn($d) => '"' . $d . '": null', SEL_DISC_PADRAO)) . ' }';
$escolaNome = ESCOLA['nome'];
$_ia = <<<TXT
Você vai ler os documentos de um estudante para a Seleção {$ano} da {$escolaNome}: RG/CIN ou certidão de nascimento, comprovante de residência, histórico escolar do 6º ao 8º ano e declaração (ou histórico) do 9º ano.

Responda SOMENTE com o bloco JSON abaixo, preenchido, dentro de um bloco de código (```json), sem nenhum texto antes ou depois.

REGRAS
- Copie exatamente o que está escrito nos documentos. Não invente nem complete dados. Se não encontrar um dado, deixe "" (texto) ou null (nota).
- Nomes, filiação, endereço, bairro, cidade e naturalidade em LETRAS MAIÚSCULAS, com acentos.
- CPF no formato 000.000.000-00. Datas no formato DD/MM/AAAA. CEP 00000-000.
- sexo: "Masculino" ou "Feminino" (pelo documento ou pelo nome, se o documento não disser).
- naturalidade: "CIDADE - UF".
- TELEFONES (procure em todos os documentos: ficha, comprovante, histórico, declaração):
  - telefone_responsavel: o telefone do pai, da mãe ou do responsável legal. É o CONTATO PRINCIPAL da escola, então procure com atenção (pode aparecer como "telefone do responsável", "contato", "fone", "celular" junto do nome do pai/mãe/responsável).
  - telefone_estudante: o telefone do próprio estudante.
  - Se só houver um telefone e não der para saber de quem é, coloque em telefone_responsavel. Se não houver telefone do responsável, deixe telefone_responsavel "" e preencha só o do estudante. Nunca repita o mesmo número nos dois.
  - Formato: (88) 90000-0000.
- deficiente: "sim" ou "nao". deficiencias: só itens desta lista: {$_ia_def}. Se não houver, [].
- rede: "publica" ou "privada" = rede da escola onde cursou o 8º e o 9º ano. Se cursou nas duas, a rede onde estudou mais tempo do 6º ao 9º; se empatar, a rede onde terminou o 9º ano.
- curso: só se estiver escrito em algum documento ou ficha; um destes: {$_ia_cursos}. Senão, "".
- NOTAS: números de 0 a 10 com ponto decimal (ex.: 8.5). Se a escala for de 0 a 100, divida por 10. Use a nota/média FINAL ANUAL de cada disciplina. No 9º ano, use a média final da disciplina (se só houver bimestres, faça a média deles).
- Disciplinas: use estes nomes: {$_ia_disc}. Português = Língua Portuguesa.
- INGLÊS: "Língua Inglesa", "Inglês", "L. Inglesa", "Língua Estrangeira Moderna – Inglês" e qualquer variação com inglês são a MESMA disciplina: use sempre "Língua Inglesa".
- ENSINO RELIGIOSO e ÉTICA: "Ensino Religioso", "Religião", "Ética", "Ética e Cidadania" e "Ensino Religioso (Ética)" são a MESMA disciplina: use sempre "Ensino Religioso (Ética)". Se no mesmo ano aparecerem as duas (Ensino Religioso e Ética e Cidadania), use a nota de Ensino Religioso e coloque a outra em "duvidas".
- Outra disciplina da Base Nacional Comum que exista no documento pode ser acrescentada com o nome dela. Não inclua a parte diversificada.

ATENÇÃO MÁXIMA AOS DÍGITOS 8 E 9 (é o erro mais comum nesses documentos)
- O 8 tem DUAS voltas fechadas, uma em cima e outra embaixo, como dois círculos empilhados; a parte de baixo é redonda e fechada.
- O 9 tem UMA volta fechada só em cima; embaixo é uma perna reta ou curva, ABERTA, que desce sem fechar.
- Para cada nota com 8 ou 9, amplie mentalmente o dígito e verifique: a parte de baixo é fechada (8) ou aberta (9)?
- Compare com outros 8 e 9 do mesmo documento (mesma letra ou mesma fonte) que estejam bem legíveis, e decida pelo mais parecido.
- Carimbo, assinatura, linha da tabela ou mancha passando por cima do número pode fechar um 9 (parecendo 8) ou abrir um 8 (parecendo 9): olhe o traço do número, não a sujeira.
- Faça o mesmo com 3/8, 6/0, 5/6, 1/7 e com a vírgula (8,5 ≠ 85).
- Se o documento tiver média, total ou resultado final por ano ou por disciplina, recalcule com as notas que você leu: se não bater, releia os 8 e 9 dessa linha até bater.
- Não confunda as colunas/os anos: a coluna do 8º ano e a do 9º ano ficam lado a lado; confira o cabeçalho de cada coluna e o ano letivo antes de copiar.
- Se, mesmo assim, ficar em dúvida sobre algum dígito, preencha a nota mais provável e coloque essa nota em "duvidas" (ex.: {"ano": "8", "disciplina": "Matemática", "lido": 8.5, "pode_ser": 9.5}). Se não houver dúvida, deixe "duvidas": [].

- Ao final, confira cada nota com o documento mais uma vez, dígito por dígito.

{
  "curso": "",
  "nome": "",
  "cpf": "",
  "nascimento": "",
  "sexo": "",
  "naturalidade": "",
  "mae": "",
  "pai": "",
  "telefone_responsavel": "",
  "telefone_estudante": "",
  "email": "",
  "escola_origem": "",
  "titular_comprovante": "",
  "endereco": "",
  "bairro": "",
  "cidade": "",
  "cep": "",
  "deficiente": "nao",
  "deficiencias": [],
  "rede": "",
  "duvidas": [],
  "notas": {
    "6": {$_ia_notas(6)},
    "7": {$_ia_notas(7)},
    "8": {$_ia_notas(8)},
    "9": {$_ia_notas(9)}
  }
}
TXT; ?>
<section class="sl-ia" id="iaCard">
    <div class="sl-ia-topo">
        <span class="sl-ia-ic"><i class="bi bi-stars"></i></span>
        <div class="sl-ia-tit"><h2>Preencher com a IA</h2><p>Cole o modelo que a sua IA gerou e o sistema preenche dados, rede, deficiência e notas de uma vez.</p></div>
        <ol class="sl-ia-passos">
            <li><b>1</b><span><strong>Copie a instrução</strong> e mande à IA com os documentos</span></li>
            <li><b>2</b><span><strong>Cole a resposta</strong> dela aqui embaixo</span></li>
            <li><b>3</b><span><strong>Confira</strong> cada etapa com os documentos e salve</span></li>
        </ol>
    </div>
    <div class="sl-ia-corpo">
        <div class="sl-ia-cola"><i class="bi bi-clipboard2-data"></i><textarea class="form-control sl-ia-texto" id="iaTexto" rows="4" spellcheck="false" placeholder="Cole aqui a resposta da IA (começa com { e termina com })"></textarea></div>
        <div class="sl-ia-acoes">
            <button class="btn btn-primary sl-ia-preencher" type="button" id="iaPreencher"><i class="bi bi-check2-circle"></i>Preencher</button>
            <button class="btn btn-light" type="button" id="iaCopiar"><i class="bi bi-clipboard"></i>Copiar instrução para a IA</button>
            <button class="btn btn-light ms-auto" type="button" id="iaDesfazer" hidden><i class="bi bi-arrow-counterclockwise"></i>Desfazer</button>
        </div>
        <div class="sl-ler mt-3" id="iaStatus" hidden></div>
    </div>
    <textarea id="iaInstrucao" hidden><?= e($_ia) ?></textarea>
</section>

<!-- cadastro em etapas: uma janela por vez; o que já foi preenchido aparece em cima, só para ver -->
<nav class="sl-etapas" id="etapas" aria-label="Etapas do cadastro"></nav>
<div class="sl-feito" id="resumoEtapas"></div>

<!-- 1 · ficha do candidato: curso, estudante, responsáveis, deficiência, rede e concorrência -->
<?php $pcdV = $v ? (($v['deficiente'] ?? '') === 'sim' ? 'sim' : (($v['deficiente'] ?? '') === 'nao' ? 'nao' : '')) : ($c ? ((int)$c['pcd'] ? 'sim' : 'nao') : '');
      $defsV = $v ? (array)($v['deficiencias'] ?? []) : array_filter(array_map('trim', explode(';', (string)($c['deficiencias'] ?? ''))));
      $redeV = $v ? ($v['rede'] ?? '') : ($c['rede'] ?? '');
      $concV = $v ? ($v['concorrencia'] ?? '') : ($c ? ((int)($c['concorre_pcd'] ?? 0) ? 'pcd' : ((int)$c['cota_bairro'] ? 'territorio' : ((int)$c['pcd'] ? '' : 'ampla'))) : ''); ?>
<section class="sl-card sl-ficha" data-etapa="1" data-titulo="Ficha do candidato">
    <div class="sl-card-cab"><h2><i class="bi bi-person-vcard"></i>1 · Ficha do candidato</h2><small class="text-secondary">curso, dados do estudante, responsáveis, deficiência, rede e concorrência</small></div>
    <div class="sl-card-corpo">

        <div class="sl-bloco"><h3><span>1</span>Curso técnico escolhido</h3>
        <div class="sl-curso-esc">
            <div class="sl-curso-op">
                <?php foreach (array_keys($cursos) as $cu): ?>
                <label class="sl-cota"><input class="form-check-input" type="radio" name="curso" value="<?= e($cu) ?>" required<?= $val('curso') === $cu ? ' checked' : '' ?>><span><b><?= e($cu) ?></b><small><?= e(sel_sigla($cu)) ?></small></span></label>
                <?php endforeach; ?>
            </div>
            <div class="sl-insc" id="inscBox"><small>Nº de inscrição</small><b id="inscNum">—</b><span id="inscDica">escolha o curso</span></div>
        </div></div>

        <div class="sl-bloco"><h3><span>2</span>Dados do estudante</h3>
        <div class="row g-3">
            <div class="col-12"><div class="row g-3">
                <div class="col-12"><label class="form-label" for="nome">Nome completo do estudante</label><input class="form-control maiusc" id="nome" name="nome" required maxlength="160" value="<?= e($val('nome')) ?>" placeholder="Como está no documento"></div>
                <div class="col-6 col-md-4"><label class="form-label" for="cpf">CPF <small class="text-secondary fw-normal">(opcional)</small></label><input class="form-control" id="cpf" name="cpf" inputmode="numeric" maxlength="14" value="<?= e($val('cpf')) ?>" placeholder="Digite aqui o CPF do aluno"><div class="invalid-feedback">CPF inválido</div></div>
                <div class="col-6 col-md-4"><label class="form-label" for="nascimento">Data de nascimento</label><input class="form-control" id="nascimento" name="nascimento" type="date" value="<?= e($val('nascimento')) ?>"></div>
                <div class="col-12 col-md-4"><label class="form-label" for="sexo">Sexo</label><select class="form-select" id="sexo" name="sexo"><option value="">Escolha</option><?php foreach (['Feminino', 'Masculino'] as $sx): ?><option<?= $val('sexo') === $sx ? ' selected' : '' ?>><?= $sx ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label" for="naturalidade">Naturalidade</label><input class="form-control maiusc" id="naturalidade" name="naturalidade" maxlength="160" value="<?= e($val('naturalidade')) ?>" placeholder="Cidade - UF"></div>
            </div></div>
        </div></div>

        <div class="sl-bloco"><h3><span>3</span>Dados dos responsáveis</h3>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="mae">Nome da mãe</label><input class="form-control maiusc" id="mae" name="mae" maxlength="160" value="<?= e($val('mae')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="pai">Nome do pai</label><input class="form-control maiusc" id="pai" name="pai" maxlength="160" value="<?= e($val('pai')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="telefone_resp">Telefone do responsável <small class="text-secondary fw-normal">(contato principal)</small></label><input class="form-control" id="telefone_resp" name="telefone_resp" inputmode="tel" maxlength="30" value="<?= e($val('telefone_resp')) ?>" placeholder="(88) 90000-0000"></div>
            <div class="col-md-6"><label class="form-label" for="telefone">Telefone do estudante</label><input class="form-control" id="telefone" name="telefone" inputmode="tel" maxlength="30" value="<?= e($val('telefone')) ?>" placeholder="(88) 90000-0000"></div>
        </div></div>

        <div class="sl-bloco"><h3><span>4</span>Estudante com deficiência?</h3>
        <div class="sl-simnao" role="radiogroup" aria-label="Estudante com deficiência">
            <label class="sl-escolha"><input type="radio" name="deficiente" value="nao" required<?= $pcdV === 'nao' ? ' checked' : '' ?>><span><i class="bi bi-x-circle"></i><b>Não</b></span></label>
            <label class="sl-escolha"><input type="radio" name="deficiente" value="sim"<?= $pcdV === 'sim' ? ' checked' : '' ?>><span><i class="bi bi-universal-access"></i><b>Sim</b></span></label>
        </div>
        <div class="sl-def" id="tiposDef"<?= $pcdV === 'sim' ? '' : ' hidden' ?>>
            <p class="sl-def-p">Qual tipo? <small>(pode marcar mais de um)</small></p>
            <div class="sl-def-grade">
                <?php foreach (SEL_DEFICIENCIAS as $i => $df): ?>
                <label class="sl-marca"><input type="checkbox" name="deficiencias[]" value="<?= e($df) ?>"<?= in_array($df, $defsV, true) ? ' checked' : '' ?>><span><em><?= chr(97 + $i) ?></em><?= e($df) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div></div>

        <div class="sl-bloco"><h3><span>5</span>Tipo de rede</h3>
        <div class="sl-opcoes" id="opRede">
            <label class="sl-escolha"><input type="radio" name="rede" value="publica"<?= $redeV === 'publica' ? ' checked' : '' ?>><span><i class="bi bi-building"></i><b>Rede pública</b><small>Cursou pelo menos os 2 últimos anos do Fundamental (8º e 9º) na rede pública.</small></span></label>
            <label class="sl-escolha"><input type="radio" name="rede" value="privada"<?= $redeV === 'privada' ? ' checked' : '' ?>><span><i class="bi bi-buildings"></i><b>Rede privada</b><small>Cursou pelo menos os 2 últimos anos do Fundamental (8º e 9º) na rede privada.</small></span></label>
        </div>
        <p class="sl-obs"><i class="bi bi-info-circle"></i><span><b>Obs.:</b> se o estudante cursou os 2 últimos anos do Fundamental em escola pública e particular, vale a rede em que ele estudou mais tempo do 6º ao 9º ano. Se o tempo for igual, vale a rede em que terminou o 9º ano.</span></p></div>

        <div class="sl-bloco"><h3><span>6</span>Concorrência</h3>
        <p class="sl-pcd-aviso" id="concPcd"<?= $pcdV === 'sim' ? '' : ' hidden' ?>><i class="bi bi-universal-access"></i><span>Estudante com deficiência concorre por <b>uma cota só</b> — PcD <b>ou</b> residência na região da escola — e também na ampla da rede dele.</span></p>
        <div class="sl-opcoes" id="opConc">
            <label class="sl-escolha" id="opPcd"<?= $pcdV === 'sim' ? '' : ' hidden' ?>><input type="radio" name="concorrencia" value="pcd"<?= $concV === 'pcd' ? ' checked' : '' ?>><span><i class="bi bi-universal-access"></i><b>Cota PcD</b><small>Concorre às vagas de pessoa com deficiência e à ampla da rede dele.</small></span></label>
            <label class="sl-escolha" id="opAmpla"<?= $pcdV === 'sim' ? ' hidden' : '' ?>><input type="radio" name="concorrencia" value="ampla"<?= $concV === 'ampla' ? ' checked' : '' ?>><span><i class="bi bi-people"></i><b>Ampla concorrência</b><small>Mora em qualquer bairro ou localidade que não seja da região da escola.</small></span></label>
            <label class="sl-escolha"><input type="radio" name="concorrencia" value="territorio" id="cotaBairro"<?= $concV === 'territorio' ? ' checked' : '' ?>><span><i class="bi bi-geo-alt"></i><b>Residência na região da escola</b><small id="cotaDica">Só se mora em: <?= e(implode(', ', sel_bairros())) ?>. Comprova com a cópia do comprovante de residência.</small></span></label>
        </div></div>

    </div>
</section>

<!-- 2 · comprovante de residência -->
<section class="sl-card" data-etapa="2" data-titulo="Comprovante de residência">
    <div class="sl-card-cab"><h2><i class="bi bi-house-door"></i>2 · Comprovante de residência</h2><small class="text-secondary">conta de luz, água, internet ou declaração</small></div>
    <div class="sl-card-corpo"><div class="row g-3">
        <div class="col-12"><div class="row g-2">
            <div class="col-12"><label class="form-label" for="titular">Titular do comprovante de residência</label><input class="form-control maiusc" id="titular" name="titular" maxlength="160" value="<?= e($val('titular')) ?>"></div>
            <div class="col-md-8"><label class="form-label" for="endereco">Endereço</label><input class="form-control maiusc" id="endereco" name="endereco" maxlength="255" value="<?= e($val('endereco')) ?>" placeholder="Rua, número"></div>
            <div class="col-md-4"><label class="form-label" for="cep">CEP</label><input class="form-control" id="cep" name="cep" inputmode="numeric" maxlength="10" value="<?= e($val('cep')) ?>" placeholder="00000-000"></div>
            <div class="col-md-6"><label class="form-label" for="bairro">Bairro / localidade</label><input class="form-control maiusc" id="bairro" name="bairro" maxlength="120" list="listaBairros" value="<?= e($val('bairro')) ?>"><datalist id="listaBairros"><?php foreach (sel_bairros() as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?></datalist></div>
            <div class="col-md-6"><label class="form-label" for="cidade">Cidade</label><input class="form-control maiusc" id="cidade" name="cidade" maxlength="120" value="<?= e($val('cidade') ?: mb_strtoupper(ESCOLA['cidade'])) ?>"></div>
        </div></div>
    </div></div>
</section>

<!-- 3 · histórico 6º ao 8º -->
<section class="sl-card" data-etapa="3" data-titulo="Histórico 6º ao 8º">
    <div class="sl-card-cab"><h2><i class="bi bi-journal-text"></i>3 · Histórico escolar · 6º, 7º e 8º ano</h2></div>
    <div class="sl-card-corpo"><div class="row g-3">
        <div class="col-12"><div class="row g-2">
            <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" name="email" type="email" maxlength="160" value="<?= e($val('email')) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="escola_origem">Escola de origem</label><input class="form-control maiusc" id="escola_origem" name="escola_origem" maxlength="160" value="<?= e($val('escola_origem')) ?>"></div>
        </div></div>
    </div>
    <div class="sl-tab-rolar"><table class="sl-notas" id="t68"><thead><tr><th>Disciplina</th><th>6º ano</th><th>7º ano</th><th>8º ano</th><th></th></tr></thead><tbody>
            <?php foreach ($disc68 as $ds): ?><tr><td><input class="form-control" name="d68[]" value="<?= e($ds) ?>"></td><?php foreach (['6', '7', '8'] as $a): ?><td><input class="form-control nota" name="n<?= $a ?>[]" inputmode="decimal" value="<?= e($fmt($notas[$a][$ds] ?? '')) ?>"></td><?php endforeach; ?><td><button class="sl-rm" type="button" title="Tirar a disciplina" aria-label="Tirar a disciplina"><i class="bi bi-x-lg"></i></button></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <button class="btn btn-light btn-sm mt-2" type="button" data-add="t68"><i class="bi bi-plus-lg me-1"></i>Disciplina</button>
    </div>
</section>

<!-- 4 · 9º ano -->
<section class="sl-card" data-etapa="4" data-titulo="Declaração do 9º ano">
    <div class="sl-card-cab"><h2><i class="bi bi-journal-check"></i>4 · Declaração do 9º ano</h2><small class="text-secondary">média de cada disciplina até o último bimestre</small></div>
    <div class="sl-card-corpo">    <div class="sl-tab-rolar"><table class="sl-notas" id="t9"><thead><tr><th>Disciplina</th><th>Média do 9º ano</th><th></th></tr></thead><tbody>
            <?php foreach ($disc9 as $ds): $mv = $notas['9'][$ds] ?? '';
                /* cadastro antigo com bimestres: mostra a média deles (ao salvar, vira média única) */
                if (is_array($mv)) { $bs = array_filter($mv, fn($x) => $x !== null && $x !== '' && is_numeric($x)); $mv = $bs ? round(array_sum($bs) / count($bs), 2) : ''; } ?><tr><td><input class="form-control" name="d9[]" value="<?= e($ds) ?>"></td><td><input class="form-control nota" name="m9[]" inputmode="decimal" value="<?= e($fmt($mv)) ?>"></td><td><button class="sl-rm" type="button" title="Tirar a disciplina" aria-label="Tirar a disciplina"><i class="bi bi-x-lg"></i></button></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <button class="btn btn-light btn-sm mt-2" type="button" data-add="t9"><i class="bi bi-plus-lg me-1"></i>Disciplina</button>
    </div>
</section>

<div class="sl-media-viva mb-3" data-etapa="3,4">
    <div><span>Média geral (todas as disciplinas, 6º ao 9º)</span><br><b id="mGeral">—</b></div>
    <div class="sl-mv-anos"><?php foreach (['6', '7', '8', '9'] as $a): ?><div><span><?= $a ?>º ano</span><strong id="mA<?= $a ?>">—</strong></div><?php endforeach; ?><div><span>notas</span><strong id="mQtd">0</strong></div></div>
</div>
<div class="sl-card" data-etapa="4"><div class="sl-card-corpo"><label class="form-label" for="obs">Observações</label><textarea class="form-control" id="obs" name="obs" rows="2" maxlength="500"><?= e($val('obs')) ?></textarea></div></div>

<div class="sl-salvar">
    <?php if ($c && eh_admin()): ?><button class="btn btn-perigo me-auto" type="submit" name="acao" value="excluir" formnovalidate data-titulo="Excluir candidato?" data-botao="Mover para a lixeira" data-confirmar="<?= e($c['nome']) ?> sai da lista e da classificação e vai para a lixeira. Dá para restaurar depois."><i class="bi bi-trash3"></i>Excluir</button><?php endif; ?>
    <button class="btn btn-light" type="button" id="etVoltar" hidden><i class="bi bi-arrow-left me-1"></i>Voltar</button>
    <span class="sl-etapa-txt" id="etTxt"></span>
    <button class="btn btn-primary px-4" type="button" id="etAvancar">Avançar<i class="bi bi-arrow-right ms-1"></i></button>
    <?php if (!$c): ?><button class="btn btn-light sl-so-final" name="depois" value="novo"><i class="bi bi-plus-lg me-1"></i>Salvar <span class="d-none d-md-inline">e cadastrar outro</span><span class="d-md-none">e novo</span></button><?php endif; ?>
    <button class="btn btn-primary px-4<?= $c ? '' : ' sl-so-final' ?>"><i class="bi bi-check2 me-1"></i>Salvar<span class="d-none d-md-inline"> candidato</span></button>
</div>
</form>
<?php
$_prox = []; foreach (array_keys($cursos) as $cu) $_prox[$cu] = sel_proxima_inscricao($cu, $ano)[1];
$scripts = '<script>window.SEL_BAIRROS = ' . json_encode(sel_bairros(), JSON_UNESCAPED_UNICODE) . '; window.SEL_PROX = ' . json_encode($_prox, JSON_UNESCAPED_UNICODE) . '; window.SEL_INSC = ' . json_encode($c ? ['curso' => $c['curso'], 'inscricao' => $c['inscricao']] : null, JSON_UNESCAPED_UNICODE) . '; window.SEL_CSRF = ' . json_encode(csrf_token()) . ';</script><script type="module" src="assets/js/candidato.js?v=' . SEL_VERSAO . '"></script>';
require __DIR__ . '/includes/rodape.php';
