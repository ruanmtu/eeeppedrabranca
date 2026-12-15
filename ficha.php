<?php
/* Ficha de inscrição para imprimir e conferir os dados e as notas do estudante (uma ou várias: ?id=1 ou ?ids=1,2,3) */
require __DIR__ . '/includes/base.php';
require __DIR__ . '/includes/impressao.php';
exigir_login();
$ids = array_values(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? $_GET['id'] ?? '')))));
$cands = $ids ? q_todos('SELECT * FROM sel_candidatos WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY curso, inscricao_seq', $ids) : [];
if (!$cands) { http_response_code(404); exit('Inscrição não encontrada.'); }
$D = doc_dados();
$fmtN = fn($v) => $v === null || $v === '' ? '' : number_format((float)$v, (fmod((float)$v * 100, 10) == 0 ? 1 : 2), ',', '');
$dt = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '';
doc_inicio(count($cands) === 1 ? 'Ficha de inscrição · ' . $cands[0]['nome'] : 'Fichas de inscrição');
?>
<?php foreach ($cands as $c):
    $n = json_decode((string)$c['notas'], true) ?: [];
    $m = notas_media($n);
    /* disciplinas: as do padrão primeiro, depois as outras que tiverem nota */
    $disc = SEL_DISC_PADRAO;
    foreach (['6', '7', '8', '9'] as $a) foreach (array_keys((array)($n[$a] ?? [])) as $d) if (!in_array($d, $disc, true)) $disc[] = $d;
    $val = function ($a, $d) use ($n) { $v = $n[$a][$d] ?? null; if (is_array($v)) { $v = array_filter($v, fn($x) => $x !== null && $x !== '' && is_numeric($x)); $v = $v ? array_sum($v) / count($v) : null; } return is_numeric($v) ? (float)$v : null; };
    $concorre = (int)($c['concorre_pcd'] ?? 0) ? 'Cota PcD + ampla da rede' : ((int)$c['cota_bairro'] ? 'Residência na região da escola + ampla da rede' : 'Ampla concorrência'); ?>
<section class="folha ficha"><div class="encaixe">
    <?php doc_cabecalho($D); ?>
    <h1>FICHA DE INSCRIÇÃO · SELEÇÃO <?= (int)$c['ano'] ?></h1>
    <p class="sub">Dados e notas cadastrados no sistema</p>

    <div class="grade">
        <div class="s2"><small>Nº de inscrição</small><b><?= e($c['inscricao'] ?: '—') ?></b></div>
        <div class="s2"><small>Curso técnico</small><b><?= e($c['curso']) ?></b></div>
        <div class="s2 fim"><small>Cadastrado em</small><b><?= $c['criado_em'] ? date('d/m/Y H:i', strtotime($c['criado_em'])) : '' ?></b></div>
    </div>

    <h2>DADOS DO(A) ESTUDANTE</h2>
    <div class="grade">
        <div class="s6"><small>Nome completo</small><b><?= e($c['nome']) ?></b></div>
        <div class="s2"><small>CPF</small><b><?= e($c['cpf']) ?></b></div>
        <div class="s2"><small>Data de nascimento</small><b><?= $dt($c['nascimento']) ?></b></div>
        <div class="s2 fim"><small>Sexo</small><b><?= e($c['sexo'] ?? '') ?></b></div>
        <div class="s3"><small>Naturalidade</small><b><?= e($c['naturalidade'] ?? '') ?></b></div>
        <div class="s3 fim"><small>Escola de origem</small><b><?= e($c['escola_origem']) ?></b></div>
        <div class="s4"><small>Endereço</small><b><?= e(implode(' · ', array_filter([trim((string)$c['endereco']), trim((string)$c['bairro']), trim((string)$c['cidade'])]))) ?></b></div>
        <div class="s2 fim"><small>Telefone do estudante</small><b><?= e($c['telefone']) ?></b></div>
    </div>

    <h2>DADOS DOS RESPONSÁVEIS</h2>
    <div class="grade">
        <div class="s3"><small>Nome da mãe</small><b><?= e($c['mae']) ?></b></div>
        <div class="s3 fim"><small>Nome do pai</small><b><?= e($c['pai']) ?></b></div>
        <div class="s6"><small>Telefone do responsável (contato principal)</small><b><?= e($c['telefone_resp'] ?? '') ?></b></div>
    </div>

    <h2>DEFICIÊNCIA, REDE E CONCORRÊNCIA</h2>
    <div class="grade">
        <div class="s2"><small>Estudante com deficiência</small><b><?= (int)$c['pcd'] ? 'Sim' : 'Não' ?></b></div>
        <div class="s4 fim"><small>Tipo de deficiência</small><b><?= e($c['deficiencias'] ?? '') ?: '—' ?></b></div>
        <div class="s2"><small>Tipo de rede</small><b><?= e(SEL_REDES[$c['rede'] ?? ''] ?? '—') ?></b></div>
        <div class="s4 fim"><small>Concorrência</small><b><?= e($concorre) ?></b></div>
    </div>

    <h2>NOTAS (BASE NACIONAL COMUM) · 6º AO 9º ANO</h2>
    <table class="notas"><colgroup><col class="cn"><col class="ca"><col class="ca"><col class="ca"><col class="ca"><col class="cm"></colgroup>
        <thead><tr><th>Componente curricular</th><th>6º ano</th><th>7º ano</th><th>8º ano</th><th>9º ano</th><th>Média</th></tr></thead>
        <tbody>
        <?php foreach ($disc as $d): $vs = array_map(fn($a) => $val($a, $d), ['6', '7', '8', '9']); $ok = array_filter($vs, fn($v) => $v !== null); ?>
            <tr><td><?= e($d) ?></td><?php foreach ($vs as $v): ?><td><?= $fmtN($v) ?></td><?php endforeach; ?><td><?= $ok ? number_format(array_sum($ok) / 4, 5, ',', '') : '' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Média do ano</td><?php foreach (['6', '7', '8', '9'] as $a): ?><td><?= $m['anos'][$a] === null ? '' : number_format($m['anos'][$a], 5, ',', '') ?></td><?php endforeach; ?>
            <td><?= $m['media'] === null ? '—' : number_format($m['media'], 5, ',', '') ?></td></tr>
            <tr><td colspan="5" style="text-align:right">MÉDIA GERAL</td><td><?= $m['media'] === null ? '—' : number_format($m['media'], 5, ',', '') ?></td></tr></tfoot>
    </table>
    <?php if (trim((string)$c['obs']) !== ''): ?><h2>OBSERVAÇÕES</h2><p style="font-size:9pt;margin:0"><?= nl2br(e($c['obs'])) ?></p><?php endif; ?>

</div></section>
<?php endforeach; ?>
<style>
.ficha .cab { margin-bottom: 8pt; } .ficha .cab img { height: 13mm; margin-bottom: 4pt; }
@media print { .ficha { break-inside: avoid; page-break-inside: avoid; overflow: hidden; } }
</style>
<?php if (isset($_GET['baixar'])): $nomeArq = count($cands) === 1 ? 'Ficha ' . ($cands[0]['inscricao'] ?: 'inscricao') . ' ' . $cands[0]['nome'] : 'Fichas de inscricao'; ?>
<script src="assets/vendor/pdf/html-to-image.js"></script><script src="assets/vendor/pdf/pdf-lib.min.js"></script>
<script>
/* modo baixar: a página (aberta escondida pela lista) vira um PDF A4, uma ficha por folha, e entrega o arquivo à lista */
(async function () {
  const avisar = m => parent.postMessage(Object.assign({ selFicha: true }, m), location.origin);
  try {
    await document.fonts.ready; await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
    const { PDFDocument } = PDFLib, pdf = await PDFDocument.create(), MM = 72 / 25.4;
    const W = 210 * MM, H = 297 * MM, mE = 14 * MM, mD = 11.7 * MM, mT = 8 * MM, mB = 10 * MM;
    for (const el of document.querySelectorAll('.ficha .encaixe')) {
      el.style.zoom = '';
      const jpg = await htmlToImage.toJpeg(el, { pixelRatio: 2.2, quality: 0.9, backgroundColor: '#ffffff', skipFonts: true, cacheBust: false });   // JPEG 200 dpi: bem mais rápido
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
/* cada ficha cabe numa folha só: se o conteúdo passar da altura útil (calculada para A4 e também para Carta,
   com folga para as margens da impressora), diminui um pouco o tamanho até caber */
(function () {
  const MM = 96 / 25.4, LIMITE = 244 * MM;   // altura útil segura: Carta 279 mm − margens − folga
  function encaixar() {
    document.querySelectorAll('.ficha .encaixe').forEach(el => {
      el.style.zoom = ''; const h = el.scrollHeight;
      if (h > LIMITE) el.style.zoom = (LIMITE / h).toFixed(3);
    });
  }
  addEventListener('load', encaixar); addEventListener('beforeprint', encaixar); encaixar();
})();
</script>
<?php endif; doc_fim();