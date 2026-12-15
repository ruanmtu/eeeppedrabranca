<?php
/* Classificação por curso: ampla concorrência, PCD, cota de bairro e lista de espera */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$cursos = sel_cursos(); $nomes = array_keys($cursos);
$curso = in_array($_GET['curso'] ?? '', $nomes, true) ? $_GET['curso'] : $nomes[0];
$r = sel_classificar($curso);
$rot = SEL_MODALIDADES; $curtos = ['pcd' => 'PcD', 'reg_pub' => 'Reg. pública', 'reg_priv' => 'Reg. privada', 'ampla_pub' => 'Ampla pública', 'ampla_priv' => 'Ampla privada'];
if (($_GET['baixar'] ?? '') === 'csv') {
    registrar('baixou', 'classificação ' . $curso);
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="classificacao_' . preg_replace('/\W+/', '_', sem_acento($curso)) . '_' . sel_ano() . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Posição geral', 'Inscrição', 'Nome', 'CPF', 'Nascimento', 'Rede', 'PcD', 'Região da escola', 'Média', 'Situação', 'Modalidade', 'Posição na lista da modalidade', 'Listas (posição)', 'Empate p/ comissão'], ';');
    foreach ($r['lista'] as $x) fputcsv($o, [$x['pos_geral'], $x['inscricao'] ?? '', $x['nome'], $x['cpf'], $x['nascimento'] ? date('d/m/Y', strtotime($x['nascimento'])) : '', SEL_REDES[$x['rede'] ?? ''] ?? '—', (int)$x['pcd'] ? 'Sim' : 'Não', (int)$x['cota_bairro'] ? 'Sim' : 'Não', number_format((float)$x['media'], 5, ',', ''), $x['vaga'] ? 'Selecionado' : 'Classificável (' . $x['espera'] . 'º)', $x['vaga'] ? $rot[$x['vaga']] : '', $x['vaga'] ? $x['pos_vaga'] . 'º' : '', implode(' · ', array_map(fn($m, $p) => $curtos[$m] . ' ' . $p . 'º', array_keys($x['listas']), $x['listas'])), $x['empate'] ? 'Sim' : ''], ';');
    exit;
}
$sem = (int)q_valor("SELECT COUNT(*) FROM sel_candidatos WHERE ano = ? AND curso = ? AND media IS NULL AND situacao <> 'excluido'", [sel_ano(), $curso]);
$titulo = 'Classificação';
$subtitulo = 'Edital 001/2026 · média geral do 6º ao 9º ano · desempate: idade, Português, Matemática';
$acoes_cab = '';
$docCfg = json_decode((string)cfg('documento', ''), true) ?: []; require_once __DIR__ . '/includes/impressao.php'; $Dd = doc_dados();
require __DIR__ . '/includes/topo.php';
$cl = array_filter($r['lista'], fn($x) => $x['vaga']); $esp = array_filter($r['lista'], fn($x) => !$x['vaga']);
?>
<?php if ($sem): ?><div class="sl-aviso atencao nao-imprimir"><i class="bi bi-exclamation-triangle"></i><span><?= $sem ?> candidato(s) deste curso ainda sem notas não entram na classificação.</span></div><?php endif; ?>
<form class="sl-gerar sl-gerar2" method="post" action="resultado.php" target="_blank">
    <?= csrf_campo() ?>
    <div class="sl-gerar2-topo">
        <span class="sl-gerar2-ic"><i class="bi bi-file-earmark-richtext"></i></span>
        <div><h2>Resultado para divulgar</h2><p>Gera o resultado preliminar ou final no modelo da escola. Abre numa aba nova só com o documento: Ctrl+P imprime ou salva em PDF.</p></div>
    </div>
    <div class="sl-gerar2-corpo">
        <div class="sl-gerar2-grade">
            <div class="g-curso"><label class="form-label" for="gCurso"><i class="bi bi-mortarboard"></i>Curso</label><select class="form-select" id="gCurso" name="curso"><?php foreach ($nomes as $n): ?><option<?= $n === $curso ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?><option value="todos">Todos os cursos</option></select></div>
            <div class="g-tipo"><label class="form-label"><i class="bi bi-flag"></i>Resultado</label>
                <div class="sl-seg"><input type="radio" name="tipo" id="gTipoP" value="preliminar" checked onchange="const a=document.getElementById('gAviso');a.value=a.dataset.preliminar"><label for="gTipoP">Preliminar</label><input type="radio" name="tipo" id="gTipoF" value="final" onchange="const a=document.getElementById('gAviso');a.value=a.dataset.final"><label for="gTipoF">Final</label></div></div>
            <div class="g-data"><label class="form-label" for="gData"><i class="bi bi-calendar3"></i>Data</label><input class="form-control" type="date" id="gData" name="data" value="<?= e(preg_match('/^\d{4}-\d\d-\d\d$/', (string)($docCfg['data'] ?? '')) ? $docCfg['data'] : date('Y-m-d')) ?>"></div>
            <div class="g-aviso"><label class="form-label" for="gAviso"><i class="bi bi-megaphone"></i>Aviso abaixo do título</label><input class="form-control" id="gAviso" name="aviso" value="<?= e($docCfg['aviso_preliminar'] ?? 'PRAZO RECURSAL (Presencial na EEEP): 14 a 18/12/2026') ?>" data-preliminar="<?= e($docCfg['aviso_preliminar'] ?? 'PRAZO RECURSAL (Presencial na EEEP): 14 a 18/12/2026') ?>" data-final="<?= e($docCfg['aviso_final'] ?? 'MATRÍCULA DOS CLASSIFICADOS (na EEEP): 04 a 07/01/2027') ?>"></div>
            <div class="g-assina"><label class="form-label" for="gAssina"><i class="bi bi-pen"></i>Quem assina</label><input class="form-control" id="gAssina" name="assinante" value="<?= e($Dd['assinante']) ?>"></div>
            <div class="g-cargo"><label class="form-label" for="gCargo"><i class="bi bi-person-badge"></i>Cargo</label><input class="form-control" id="gCargo" name="cargo" value="<?= e($Dd['cargo']) ?>"></div>
        </div>
        <div class="sl-gerar2-acoes"><button class="btn btn-primary sl-gerar2-btn" type="submit"><i class="bi bi-file-earmark-arrow-down"></i>Gerar documento</button><small><i class="bi bi-info-circle"></i>A data, o aviso e quem assina ficam guardados para a próxima vez.</small></div>
    </div>
</form>

<nav class="sl-cl-abas" aria-label="Curso da classificação">
    <?php foreach ($nomes as $n): [$cor, $fundo] = sel_cor_curso($n); $qn = (int)q_valor("SELECT COUNT(*) FROM sel_candidatos WHERE ano = ? AND curso = ? AND situacao <> 'excluido'", [sel_ano(), $n]); ?>
    <a href="?curso=<?= urlencode($n) ?>" class="<?= $n === $curso ? 'ativo' : '' ?>" style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>"<?= $n === $curso ? ' aria-current="page"' : '' ?>><span class="sl-cl-sig"><?= e(sel_sigla($n)) ?></span><span class="sl-cl-nome"><?= e($n) ?><small><?= $qn ?> inscrito(s) · <?= (int)$cursos[$n][0] ?> vagas</small></span></a>
    <?php endforeach; ?>
</nav>

<?php [$cc, $cf] = sel_cor_curso($curso); ?>
<div class="sl-imprimir-cab"><h2><?= e(ESCOLA['nome']) ?> · Seleção <?= sel_ano() ?></h2><h3><?= e($curso) ?></h3></div>
<div class="sl-cl-vagas" style="--cc:<?= $cc ?>;--cf:<?= $cf ?>">
    <div class="sl-cl-vaga total"><small>Vagas preenchidas</small><b><?= array_sum($r['usados']) ?><span>/<?= $r['vagas']['total'] ?></span></b><i style="width:<?= $r['vagas']['total'] ? min(100, round(100 * array_sum($r['usados']) / $r['vagas']['total'])) : 0 ?>%"></i></div>
    <?php foreach ($curtos as $m => $rm): $tv = (int)$r['vagas'][$m]; $uv = (int)$r['usados'][$m]; ?>
    <div class="sl-cl-vaga"><small><?= e($rm) ?></small><b><?= $uv ?><span>/<?= $tv ?></span></b><i style="width:<?= $tv ? min(100, round(100 * $uv / $tv)) : 0 ?>%"></i></div>
    <?php endforeach; ?>
    <div class="sl-cl-vaga espera"><small>Classificáveis</small><b><?= count($esp) ?></b><em>lista de espera</em></div>
</div>

<div class="sl-card sl-lista" style="--cc:<?= $cc ?>;--cf:<?= $cf ?>">
    <div class="sl-lista-info"><span><i class="bi bi-trophy-fill" style="color:var(--cc)"></i> <b><?= e($curso) ?></b> · <?= count($r['lista']) ?> candidato(s) com notas · <?= count($cl) ?> selecionado(s)</span><a class="sl-lista-limpar" style="color:var(--verde)" href="?curso=<?= urlencode($curso) ?>&amp;baixar=csv"><i class="bi bi-download"></i>Planilha</a></div>
    <?php if (!$r['lista']): ?><div class="sl-vazio"><i class="bi bi-trophy"></i>Nenhum candidato com notas neste curso ainda.</div><?php else: ?>
    <div class="sl-tab-rolar"><table class="sl-tab sl-tab-cand sl-tab-cl">
        <thead><tr><th class="num">Pos.</th><th>Inscrição</th><th>Candidato</th><th>Rede</th><th>Listas (posição)</th><th class="num">Média</th><th>Resultado</th></tr></thead>
        <tbody>
        <?php $ult = count($cl); $i = 0; foreach ($r['lista'] as $x): $i++; ?>
            <?php if (!$x['vaga'] && $i === $ult + 1 && $ult): ?><tr class="sl-cl-sep"><td colspan="7"><span><i class="bi bi-hourglass-split"></i>Classificáveis · lista de espera</span></td></tr><?php endif; ?>
            <tr class="<?= $x['vaga'] ? 'sel' : 'esp' ?>">
                <td class="num"><span class="sl-pos<?= $x['pos_geral'] <= 3 ? ' p' . $x['pos_geral'] : '' ?>"><?= $x['pos_geral'] ?>º</span></td>
                <td><span class="sl-insc-cor"><?= e($x['inscricao'] ?? '—') ?></span></td>
                <td><a class="sl-cand" href="candidato.php?id=<?= $x['id'] ?>"><span class="sl-cand-txt"><b><?= e($x['nome']) ?></b><small><?= $x['nascimento'] ? 'Nasc. ' . date('d/m/Y', strtotime($x['nascimento'])) : 'sem data de nascimento' ?></small></span></a></td>
                <td><span class="sl-rede <?= e($x['rede'] ?? '') ?>"><?= e(SEL_REDES[$x['rede'] ?? ''] ?? '—') ?></span></td>
                <td><?php foreach ($x['listas'] as $m => $p): ?><span class="sl-selo <?= $m === 'pcd' ? 'pcd' : (str_starts_with($m, 'reg') ? 'bairro' : 'ampla') ?>"><?= e($curtos[$m]) ?> <?= $p ?>º</span> <?php endforeach; ?><?= !$x['listas'] ? '<span class="text-secondary small">sem lista (falta a rede)</span>' : '' ?></td>
                <td class="num"><span class="sl-media-pill"><?= nota_fmt($x['media'], 5) ?></span><?= $x['empate'] ? ' <span class="sl-empate" title="Empate mesmo depois de Matemática: decisão da comissão"><i class="bi bi-exclamation-triangle-fill"></i></span>' : '' ?></td>
                <td><?= $x['vaga'] ? '<span class="sl-res-ok"><i class="bi bi-check-circle-fill"></i>' . e($rot[$x['vaga']]) . ' · ' . $x['pos_vaga'] . 'º</span>' : '<span class="sl-res-esp"><i class="bi bi-hourglass-split"></i>Classificável · ' . $x['espera'] . 'º</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<div class="sl-cl-nota"><i class="bi bi-info-circle-fill"></i><div><b>Como funciona</b> (Edital 001/2026, item 4 — fluxo proposto para validação da comissão): todos são ordenados pela média geral, depois idade, Português e Matemática. Primeiro a reserva PcD (lista única das duas redes), depois as reservas regionais da rede pública e da privada (residência na região da escola), depois a ampla de cada rede — incluindo quem ficou fora das reservas. Cada estudante ocupa uma vaga só; quem não entrou continua classificável para as próximas chamadas.</div></div>
<?php require __DIR__ . '/includes/rodape.php';
