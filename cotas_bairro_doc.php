<?php
/* Conferência dos cotistas da região da escola (bairro), para imprimir e ir pasta por pasta:
   nome, curso, inscrição, CPF, bairro, de quem é o comprovante de residência (mãe, pai ou outra pessoa, com o nome)
   e caixinhas para marcar com X se a declaração de residência do responsável está na pasta.
   Folha deitada (A4 paisagem). Filtros iguais aos da tela Cotas (?curso= &comp=) */
require __DIR__ . '/includes/base.php';
require __DIR__ . '/includes/impressao.php';
exigir_login();
$cursos = sel_cursos();
$fc = isset($cursos[$_GET['curso'] ?? '']) ? (string)$_GET['curso'] : '';
$fp = in_array($_GET['comp'] ?? '', ['pais', 'outro'], true) ? (string)$_GET['comp'] : '';
$w = ['ano = ?', "situacao <> 'excluido'", 'cota_bairro = 1', 'concorre_pcd = 0']; $p = [sel_ano()];
if ($fc !== '') { $w[] = 'curso = ?'; $p[] = $fc; }
$ordem = array_flip(array_keys($cursos));
$lista = [];
foreach (q_todos('SELECT inscricao, inscricao_seq, nome, curso, cpf, rede, bairro, mae, pai, titular FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY nome', $p) as $x) {
    $x['comp'] = sel_comprovante($x);
    if ($fp === 'pais' && !in_array($x['comp'], ['mae', 'pai'], true)) continue;
    if ($fp === 'outro' && !in_array($x['comp'], ['outro', 'sem'], true)) continue;
    $lista[] = $x;
}
usort($lista, fn($a, $b) => [($ordem[$a['curso']] ?? 99), $a['nome']] <=> [($ordem[$b['curso']] ?? 99), $b['nome']]);
$conta = ['mae' => 0, 'pai' => 0, 'outro' => 0, 'sem' => 0];
foreach ($lista as $x) $conta[$x['comp']]++;

$D = doc_dados();
registrar('gerou documento', 'conferência da região da escola' . ($fc ? ' · ' . $fc : '') . ($fp ? ' · comprovante ' . $fp : ''));
doc_inicio('Conferência da região da escola - ' . ($fc ?: 'Todas as turmas') . ' - Seleção ' . sel_ano());
?>
<style>
@page { size: A4 landscape; margin: 8mm 10mm 10mm; }
.folha { width: 297mm; min-height: 210mm; padding: 8mm 10mm 10mm; }
@media print { .folha { width: auto; min-height: 0; padding: 0; } }
.cab { margin-bottom: 8pt; } .cab img { height: 13mm; margin-bottom: 4pt; }
.doc-tit { text-align: center; font-weight: 700; font-size: 14pt; background: #bebebe; padding: 3pt 0; margin: 2pt 0 2pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.doc-sub { text-align: center; font-size: 9pt; margin: 0 0 10pt; }
table.conf { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.conf th, table.conf td { border: .75pt solid #000; padding: 3pt 4pt; font-size: 9.5pt; text-align: center; vertical-align: middle; overflow-wrap: anywhere; }
table.conf th { background: #d9d9d9; font-size: 8pt; line-height: 1.15; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
table.conf td.esq { text-align: left; } table.conf td.curso { font-size: 8.5pt; overflow-wrap: normal; }
table.conf tr { break-inside: avoid; page-break-inside: avoid; } table.conf thead { display: table-header-group; }
table.conf td.comp b { display: block; font-size: 8.5pt; }
table.conf td.comp span { display: block; font-size: 8.5pt; }
table.conf tr.dec td.comp b { text-decoration: underline; }
/* caixinhas para marcar com X na conferência das pastas */
/* caixinhas uma embaixo da outra, sempre na mesma posição em todas as linhas */
.cxs { display: inline-grid; row-gap: 3pt; width: 78pt; text-align: left; }
.cx { display: flex; align-items: center; gap: 5pt; font-size: 8pt; white-space: nowrap; }
.cx i { flex: none; display: inline-block; width: 11pt; height: 11pt; border: 1pt solid #000; background: #fff; }
/* linhas alternadas: uma com sombreamento fino, outra sem, para facilitar a conferência */
table.conf:not(.resumo) tbody tr:nth-child(even) td { background: #ededed; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
table.conf td.insc small { display: block; font-size: 8pt; font-weight: 700; margin-top: 1pt; white-space: nowrap; }
.obs { margin: 8pt 0 0; font-size: 8.5pt; }
table.conf.resumo { margin-top: 10pt; break-inside: avoid; page-break-inside: avoid; }
table.conf.resumo td { font-size: 12pt; font-weight: 700; }
.vazio { text-align: center; font-size: 11pt; margin-top: 30pt; }
</style>
<section class="folha">
    <?php doc_cabecalho($D); ?>
    <p class="doc-tit">CONFERÊNCIA DOS COTISTAS DE RESIDÊNCIA NA REGIÃO DA ESCOLA · SELEÇÃO <?= sel_ano() ?></p>
    <p class="doc-sub">Comprovante de residência e declaração de residência do responsável · <?= $fc !== '' ? 'Curso Técnico em ' . e($fc) : 'Todas as turmas' ?> · Rede pública e rede privada<?= $fp === 'pais' ? ' · só comprovante no nome da mãe ou do pai' : ($fp === 'outro' ? ' · só comprovante em nome de outra pessoa' : '') ?> · Gerado em <?= date('d/m/Y \à\s H:i') ?></p>
    <?php if (!$lista): ?>
    <p class="vazio">Nenhum cotista da região da escola com esse filtro.</p>
    <?php else: ?>
    <table class="conf">
        <colgroup><col style="width:4%"><col style="width:20.5%"><col style="width:13%"><col style="width:7%"><col style="width:10%"><col style="width:10.5%"><col style="width:20.5%"><col style="width:14.5%"></colgroup>
        <thead><tr><th>Nº</th><th>NOME DO(A) ALUNO(A)</th><th>CURSO</th><th>Nº INSC.</th><th>CPF</th><th>BAIRRO</th><th>COMPROVANTE DE RESIDÊNCIA</th><th>DECLARAÇÃO NA PASTA</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $i => $x): $dec = in_array($x['comp'], ['outro', 'sem'], true); ?>
            <tr<?= $dec ? ' class="dec"' : '' ?>><td><?= sprintf('%02d', $i + 1) ?></td>
                <td class="esq"><?= e(mb_strtoupper($x['nome'])) ?></td>
                <td class="curso"><?= e(mb_strtoupper($x['curso'])) ?></td>
                <td class="insc"><?php if ($x['inscricao_seq']): ?><?= sprintf('%02d', $x['inscricao_seq']) ?><small><?= e(sel_sigla((string)$x['curso']) . '-' . sprintf('%03d', $x['inscricao_seq'])) ?></small><?php else: ?><?= e($x['inscricao'] ?: '—') ?><?php endif; ?></td>
                <td><?= e($x['cpf'] ?: '—') ?></td>
                <td><?= e(mb_strtoupper((string)$x['bairro']) ?: '—') ?></td>
                <td class="comp esq"><b><?= ['mae' => 'NOME DA MÃE', 'pai' => 'NOME DO PAI', 'outro' => 'NOME DE OUTRA PESSOA', 'sem' => 'TITULAR NÃO INFORMADO'][$x['comp']] ?></b><span><?= e(mb_strtoupper((string)$x['titular']) ?: 'conferir o comprovante na pasta') ?></span></td>
                <td><span class="cxs"><?php if ($dec): ?><span class="cx"><i></i>TEM</span><span class="cx"><i></i>NÃO TEM</span><?php else: ?><span class="cx"><i></i>NÃO PRECISA</span><span class="cx"><i></i>CONFERIDO</span><?php endif; ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="obs"><b>Declaração de residência:</b> exigida quando o comprovante não está no nome da mãe ou do pai. Deve ser preenchida à mão pelo responsável, declarando que o(a) estudante reside no endereço. Marque <b>NÃO TEM</b> para entrar em contato com a família.</p>
    <table class="conf resumo">
        <thead><tr><th>TOTAL DE COTISTAS DA REGIÃO DA ESCOLA</th><th>NOME DA MÃE</th><th>NOME DO PAI</th><th>NOME DE OUTRA PESSOA</th><th>TITULAR NÃO INFORMADO</th></tr></thead>
        <tbody><tr><td><?= count($lista) ?></td><td><?= $conta['mae'] ?></td><td><?= $conta['pai'] ?></td><td><?= $conta['outro'] ?></td><td><?= $conta['sem'] ?></td></tr></tbody>
    </table>
    <?php endif; ?>
</section>
<?php doc_fim();
