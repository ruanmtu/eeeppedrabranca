<?php
/* Documento dos cotistas para conferência interna, no modelo da escola (timbre, faixa do curso, tabela, resumo):
   as turmas vêm uma embaixo da outra, sem pular folha, e sem assinatura.
   Abre numa aba só com o documento: Ctrl+P imprime ou salva em PDF. Filtros iguais aos da tela Cotas (?curso= &cota=) */
require __DIR__ . '/includes/base.php';
require __DIR__ . '/includes/impressao.php';
exigir_login();
$cursos = sel_cursos();
$fc = isset($cursos[$_GET['curso'] ?? '']) ? (string)$_GET['curso'] : '';
$ft = in_array($_GET['cota'] ?? '', ['pcd', 'bairro'], true) ? (string)$_GET['cota'] : '';
$fp = in_array($_GET['comp'] ?? '', ['pais', 'outro'], true) ? (string)$_GET['comp'] : '';   /* comprovante de residência (só região da escola) */
if ($fp !== '') $ft = 'bairro';
$w = ['ano = ?', "situacao <> 'excluido'", '(concorre_pcd = 1 OR cota_bairro = 1)']; $p = [sel_ano()];
if ($fc !== '') { $w[] = 'curso = ?'; $p[] = $fc; }
if ($ft === 'pcd') $w[] = 'concorre_pcd = 1'; elseif ($ft === 'bairro') $w[] = 'cota_bairro = 1';
$por = [];
foreach (q_todos('SELECT inscricao, inscricao_seq, nome, curso, rede, bairro, concorre_pcd, cota_bairro, deficiencias, mae, pai, titular FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY nome', $p) as $x) {
    $x['comp'] = $x['cota_bairro'] && !$x['concorre_pcd'] ? sel_comprovante($x) : '';   /* só quem concorre pela cota da região da escola */
    if ($fp === 'pais' && !in_array($x['comp'], ['mae', 'pai'], true)) continue;
    if ($fp === 'outro' && !in_array($x['comp'], ['outro', 'sem'], true)) continue;
    $por[$x['curso']][] = $x;
}
$lista = []; foreach (array_keys($cursos) as $c) if (isset($por[$c])) $lista[$c] = $por[$c];
$lista += $por;

$D = doc_dados();
if ($fp === 'pais') $tituloCota = 'RESIDÊNCIA NA REGIÃO DA ESCOLA – COMPROVANTE NO NOME DA MÃE OU DO PAI';
if ($fp === 'outro') $tituloCota = 'RESIDÊNCIA NA REGIÃO DA ESCOLA – CONFERIR DECLARAÇÃO DE RESIDÊNCIA';
/* linha do comprovante de residência na coluna de detalhes (cotistas da região da escola) */
$compTxt = fn(array $x) => match ($x['comp']) {
    'mae' => 'Comprovante no nome da mãe', 'pai' => 'Comprovante no nome do pai',
    'outro' => 'Comprovante: ' . mb_strtoupper((string)$x['titular']) . ' – conferir declaração', 'sem' => 'Titular do comprovante não informado – conferir', default => '' };
$tituloCota = $ft === 'pcd' ? 'COTISTAS – PESSOAS COM DEFICIÊNCIA (PcD)' : ($ft === 'bairro' ? 'COTISTAS – RESIDÊNCIA NA REGIÃO DA ESCOLA' : 'COTISTAS – PcD E RESIDÊNCIA NA REGIÃO DA ESCOLA');
registrar('gerou documento', 'cotistas' . ($fc ? ' · ' . $fc : '') . ($ft ? ' · ' . $ft : '') . ($fp ? ' · comprovante ' . $fp : ''));
doc_inicio('Cotistas - ' . ($fc ?: 'Todas as turmas') . ' - Seleção ' . sel_ano());
?>
<style>
.cab { padding-top: 8mm; }
.doc-tit { text-align: center; font-weight: 700; font-size: 15pt; background: #bebebe; padding: 4pt 0; margin: 4pt 0 2pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.doc-sub { text-align: center; font-size: 9.5pt; margin: 0 0 18pt; }
.cotas-tit { text-align: center; font-weight: 700; font-size: 13pt; margin: 16pt 0 4pt; }
.cotas-sub { text-align: center; font-size: 10pt; margin: 0 0 14pt; }
table.cotas { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 12pt; }
table.cotas th, table.cotas td { border: .75pt solid #000; padding: 3pt 4pt; font-size: 10.5pt; text-align: center; vertical-align: middle; }
table.cotas th { background: #d9d9d9; font-size: 9pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
table.cotas td.nome { text-align: left; } table.cotas td.cota { font-size: 9.5pt; line-height: 1.15; }
table.cotas td { overflow-wrap: anywhere; }   /* nada passa da célula: texto longo quebra dentro dela */ table.cotas td.det { text-align: left; font-size: 9pt; }
table.cotas tr { break-inside: avoid; page-break-inside: avoid; } table.cotas thead { display: table-header-group; }
/* turmas seguidas na mesma folha; a faixa e o título nunca ficam sozinhos no pé da folha */
.turma + .turma { margin-top: 26pt; }
.turma .faixa, .turma .cotas-tit, .turma .cotas-sub { break-after: avoid; page-break-after: avoid; }
/* resumo da turma: tabela de 2 linhas (títulos e números), no mesmo estilo da lista */
table.cotas.resumo { margin-top: 6pt; break-inside: avoid; page-break-inside: avoid; }
table.cotas.resumo td { font-size: 13pt; font-weight: 700; padding: 4pt; }
table.cotas td.det .comp { font-size: 8.5pt; font-style: italic; } table.cotas td.det .comp.dec { font-weight: 700; }
.vazio { text-align: center; font-size: 11pt; margin-top: 30pt; }
</style>
<?php if (!$lista): ?>
<section class="folha"><?php doc_cabecalho($D); ?><p class="cotas-tit"><?= e($tituloCota) ?></p><p class="vazio">Nenhum cotista com esse filtro.</p></section>
<?php else: ?>
<section class="folha">
    <?php doc_cabecalho($D); ?>
    <p class="doc-tit">RELATÓRIO DE COTISTAS · SELEÇÃO <?= sel_ano() ?></p>
    <p class="doc-sub">Conferência interna · <?= $fc !== '' ? 'Curso Técnico em ' . e($fc) : 'Todas as turmas' ?> · <?= $ft === 'pcd' ? 'Cota PcD' : ($ft === 'bairro' ? 'Cota de residência na região da escola' : 'Cotas PcD e residência na região da escola') ?><?= $fp === 'pais' ? ' (comprovante no nome da mãe ou do pai)' : ($fp === 'outro' ? ' (comprovante em nome de outra pessoa: conferir a declaração de residência na pasta)' : '') ?> · Gerado em <?= date('d/m/Y \à\s H:i') ?></p>
    <?php foreach ($lista as $cu => $xs): $cor = doc_cor_curso($cu); $nPcd = count(array_filter($xs, fn($x) => $x['concorre_pcd'])); ?>
    <div class="turma">
    <p class="faixa"><span style="background:<?= $cor ?>">CURSO TÉCNICO EM <?= e(mb_strtoupper($cu)) ?></span></p>
    <p class="cotas-tit"><?= e($tituloCota) ?></p>
    <p class="cotas-sub">Seleção <?= sel_ano() ?> · Edital nº 001/<?= sel_ano() - 1 ?></p>
    <table class="cotas">
        <colgroup><col style="width:6%"><col style="width:40%"><col style="width:8%"><col style="width:16%"><col style="width:30%"></colgroup>
        <thead><tr><th>Nº</th><th>NOME DO(A) ALUNO(A)</th><th>Nº INSC.</th><th>COTA</th><th>DEFICIÊNCIA / BAIRRO · REDE</th></tr></thead>
        <tbody>
        <?php foreach ($xs as $i => $x): ?>
            <tr><td><?= sprintf('%02d', $i + 1) ?></td>
                <td class="nome"><?= e(mb_strtoupper($x['nome'])) ?></td>
                <td><?= $x['inscricao_seq'] ? sprintf('%02d', $x['inscricao_seq']) : e($x['inscricao']) ?></td>
                <td class="cota"><?= $x['concorre_pcd'] ? 'PcD' : 'RESIDÊNCIA NA<br>REGIÃO DA ESCOLA' ?></td>
                <td class="det"><?= $x['concorre_pcd'] ? e(str_replace(';', ',', (string)$x['deficiencias']) ?: '—') : e(mb_strtoupper((string)$x['bairro']) ?: '—') ?><?= isset(SEL_REDES[$x['rede'] ?? '']) && $x['rede'] !== 'nao_aplica' ? ' · ' . e(SEL_REDES[$x['rede']]) : '' ?><?= $x['comp'] !== '' ? '<br><span class="comp' . (in_array($x['comp'], ['outro', 'sem'], true) ? ' dec' : '') . '">' . e($compTxt($x)) . '</span>' : '' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <table class="cotas resumo">
        <thead><tr><th>TOTAL DE COTISTAS</th><th>COTA PcD</th><th>RESIDÊNCIA NA REGIÃO DA ESCOLA</th></tr></thead>
        <tbody><tr><td><?= count($xs) ?></td><td><?= $nPcd ?></td><td><?= count($xs) - $nPcd ?></td></tr></tbody>
    </table>
    </div>
    <?php endforeach; ?>
</section>
<?php endif; doc_fim();
