<?php
/* Cotas: todos os cotistas (PcD e residência na região da escola) separados por curso/turma, com filtro por cota e por curso,
   e o documento em PDF (no modelo da escola) com a lista e o tipo de cota de cada um */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$ano = sel_ano(); $cursos = sel_cursos();
$fc = isset($cursos[$_GET['curso'] ?? '']) ? (string)$_GET['curso'] : '';
$ft = in_array($_GET['cota'] ?? '', ['pcd', 'bairro'], true) ? (string)$_GET['cota'] : '';
$fb = trim((string)($_GET['b'] ?? ''));
/* comprovante de residência dos cotistas da região da escola: 'pais' = no nome da mãe ou do pai; 'outro' = outro titular
   ou não informado (exige a declaração de residência do responsável, conferida na pasta). Esse filtro vale só para a região da escola. */
$fp = in_array($_GET['comp'] ?? '', ['pais', 'outro'], true) ? (string)$_GET['comp'] : '';
if ($fp !== '') $ft = 'bairro';

/* cotistas: quem concorre pela cota PcD ou pela cota de residência na região da escola (bairro) */
function cotas_lista(string $curso, string $cota, string $busca = '', string $comp = ''): array
{
    $w = ['ano = ?', "situacao <> 'excluido'", '(concorre_pcd = 1 OR cota_bairro = 1)']; $p = [sel_ano()];
    if ($curso !== '') { $w[] = 'curso = ?'; $p[] = $curso; }
    if ($cota === 'pcd') $w[] = 'concorre_pcd = 1'; elseif ($cota === 'bairro') $w[] = 'cota_bairro = 1';
    if ($busca !== '') { $w[] = '(nome LIKE ? OR inscricao LIKE ? OR bairro LIKE ?)'; array_push($p, "%$busca%", "%$busca%", "%$busca%"); }
    $por = [];
    foreach (q_todos('SELECT id, inscricao, nome, curso, rede, bairro, concorre_pcd, cota_bairro, deficiencias, media, mae, pai, titular FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY nome', $p) as $x) {
        $x['comp'] = $x['cota_bairro'] && !$x['concorre_pcd'] ? sel_comprovante($x) : '';   /* só quem concorre pela cota da região da escola */
        if ($comp === 'pais' && !in_array($x['comp'], ['mae', 'pai'], true)) continue;
        if ($comp === 'outro' && !in_array($x['comp'], ['outro', 'sem'], true)) continue;
        $por[$x['curso']][] = $x;
    }
    $ord = []; foreach (array_keys(sel_cursos()) as $c) if (isset($por[$c])) $ord[$c] = $por[$c];
    return $ord + $por;
}
/* selo do comprovante de residência (só para quem concorre pela região da escola) */
function cotas_comp(array $x): string
{
    return match ($x['comp']) {
        'mae', 'pai' => '<span class="sl-comp ok" title="Titular: ' . e((string)$x['titular']) . '"><i class="bi bi-check-circle-fill"></i>No nome ' . ($x['comp'] === 'mae' ? 'da mãe' : 'do pai') . '</span>',
        'outro' => '<span class="sl-comp dec"><i class="bi bi-file-earmark-text"></i>Declaração<small>' . e((string)$x['titular']) . '</small></span>',
        'sem' => '<span class="sl-comp dec"><i class="bi bi-question-circle"></i>Titular não informado<small>conferir na pasta</small></span>',
        default => '<span class="text-secondary">—</span>',
    };
}
$porCurso = cotas_lista($fc, $ft, $fb, $fp);
$nDecl = 0; foreach (cotas_lista('', 'bairro') as $xs) foreach ($xs as $x) if (in_array($x['comp'], ['outro', 'sem'], true)) $nDecl++;
$total = array_sum(array_map('count', $porCurso));
$tot = q_um("SELECT SUM(concorre_pcd) pcd, SUM(CASE WHEN cota_bairro = 1 AND concorre_pcd = 0 THEN 1 ELSE 0 END) bairro FROM sel_candidatos WHERE ano = ? AND situacao <> 'excluido'", [$ano]);

/* situação na classificação: classificado pela cota, pela ampla ou lista de espera */
$sit = [];
foreach (array_keys($porCurso) as $cu) foreach (sel_classificar($cu)['lista'] as $x) $sit[$x['id']] = $x['vaga'];

$titulo = 'Cotas';
$subtitulo = 'Seleção ' . $ano . ' · cotistas PcD e de residência na região da escola, por turma';
/* links dos relatórios: seguem a turma escolhida (e a cota/comprovante, quando fizer sentido) */
$qsGeral = http_build_query(array_filter(['curso' => $fc, 'cota' => $fp !== '' ? '' : $ft], fn($v) => $v !== ''));
$qsBairro = http_build_query(array_filter(['curso' => $fc, 'comp' => $fp], fn($v) => $v !== ''));
require __DIR__ . '/includes/topo.php';
$link = fn(array $mudar) => '?' . http_build_query(array_filter(array_merge(['curso' => $fc, 'cota' => $ft, 'comp' => $fp, 'b' => $fb], $mudar), fn($v) => $v !== '' && $v !== null));
?>
<div class="sl-kpis">
    <?php foreach ([['', 'people-fill', 'Todos os cotistas', (int)$tot['pcd'] + (int)$tot['bairro'], 'verde', 'PcD + região da escola'],
                    ['pcd', 'universal-access-circle', 'Cota PcD', (int)$tot['pcd'], 'azul', 'pessoa com deficiência'],
                    ['bairro', 'geo-alt-fill', 'Residência na região da escola', (int)$tot['bairro'], 'laranja', 'cota de bairro'],
                    ['outro', 'file-earmark-text', 'Declaração a conferir', $nDecl, 'vermelho', 'comprovante fora do nome dos pais']] as [$tp, $ic, $rot, $n, $cor, $dica]):
        $ehComp = $tp === 'outro'; $at = $ehComp ? $fp === 'outro' : ($ft === $tp && $fp === ''); ?>
    <a class="sl-kpi <?= $cor ?><?= $at ? ' ativo' : '' ?>" href="<?= e($link($ehComp ? ['cota' => 'bairro', 'comp' => 'outro'] : ['cota' => $tp, 'comp' => ''])) ?>"><span class="sl-kpi-ic"><i class="bi bi-<?= $ic ?>"></i></span><div><small><?= $rot ?></small><b><?= $n ?></b><em><?= $dica ?></em></div><i class="bi bi-arrow-up-right sl-kpi-seta"></i></a>
    <?php endforeach; ?>
</div>

<div class="sl-rel">
    <div class="sl-rel-tit"><i class="bi bi-file-earmark-pdf"></i><div><b>Gerar relatório</b><small><?= $fc !== '' ? 'Turma de ' . e($fc) : 'Todas as turmas' ?> · abre numa aba para imprimir ou salvar em PDF</small></div></div>
    <a class="sl-rel-op" href="cotas_doc.php<?= $qsGeral ? '?' . e($qsGeral) : '' ?>" target="_blank" rel="noopener"><span class="sl-rel-ic verde"><i class="bi bi-people-fill"></i></span><span><b>Todos os cotistas</b><small><?= $ft === 'pcd' && $fp === '' ? 'só cota PcD' : ($ft === 'bairro' && $fp === '' ? 'só residência na região da escola' : 'PcD e região da escola, por turma') ?></small></span><i class="bi bi-box-arrow-up-right"></i></a>
    <a class="sl-rel-op" href="cotas_bairro_doc.php<?= $qsBairro ? '?' . e($qsBairro) : '' ?>" target="_blank" rel="noopener"><span class="sl-rel-ic laranja"><i class="bi bi-house-check"></i></span><span><b>Conferência da região da escola</b><small><?= $fp === 'pais' ? 'comprovante no nome dos pais' : ($fp === 'outro' ? 'só quem precisa de declaração' : 'comprovante e declaração, com caixinhas') ?></small></span><i class="bi bi-box-arrow-up-right"></i></a>
</div>

<div class="sl-card sl-lista">
    <form class="sl-lista-filtros" method="get">
        <div class="sl-lista-busca"><i class="bi bi-search"></i><input type="search" name="b" value="<?= e($fb) ?>" placeholder="Buscar por nome, inscrição ou bairro" aria-label="Buscar cotista"></div>
        <div class="sl-lista-sel"><i class="bi bi-mortarboard"></i><select class="form-select" name="curso" onchange="this.form.submit()" aria-label="Turma"><option value="">Todas as turmas</option><?php foreach (array_keys($cursos) as $c): ?><option<?= $fc === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="sl-lista-sel"><i class="bi bi-funnel"></i><select class="form-select" name="cota" onchange="if (this.value !== 'bairro') this.form.comp.value = ''; this.form.submit()" aria-label="Cota"><option value="">PcD e região da escola</option><option value="pcd"<?= $ft === 'pcd' ? ' selected' : '' ?>>Só cota PcD</option><option value="bairro"<?= $ft === 'bairro' ? ' selected' : '' ?>>Só residência na região da escola</option></select></div>
        <div class="sl-lista-sel"><i class="bi bi-house-check"></i><select class="form-select" name="comp" onchange="this.form.submit()" aria-label="Comprovante de residência (região da escola)"><option value="">Comprovante: todos</option><option value="pais"<?= $fp === 'pais' ? ' selected' : '' ?>>No nome da mãe ou do pai</option><option value="outro"<?= $fp === 'outro' ? ' selected' : '' ?>>Outro titular (declaração)</option></select></div>
        <button class="btn btn-primary sl-lista-ir" aria-label="Buscar"><i class="bi bi-search"></i><span>Buscar</span></button>
    </form>
    <div class="sl-lista-info">
        <span><b><?= $total ?></b> <?= $total === 1 ? 'cotista' : 'cotistas' ?><?= $fc ? ' em ' . e($fc) : '' ?><?= $fp === 'pais' ? ' da região da escola com comprovante no nome da mãe ou do pai' : ($fp === 'outro' ? ' da região da escola com comprovante em nome de outra pessoa: conferir na pasta a declaração de residência do responsável' : '') ?></span>
        <?php if ($fb !== '' || $fc !== '' || $ft !== '' || $fp !== ''): ?><a class="sl-lista-limpar" href="cotas.php"><i class="bi bi-x-circle"></i>Limpar filtros</a><?php endif; ?>
    </div>
    <?php if (!$porCurso): ?>
    <div class="sl-vazio"><i class="bi bi-universal-access-circle"></i>Nenhum cotista com esse filtro.</div>
    <?php else: foreach ($porCurso as $cu => $lista): [$cor, $fundo] = sel_cor_curso($cu); ?>
    <div class="sl-cota-turma" style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>"><span class="sl-kpi-curso-sig"><?= e(sel_sigla($cu)) ?></span><b><?= e($cu) ?></b><small><?= count($lista) ?> cotista(s) · <?= count(array_filter($lista, fn($x) => $x['concorre_pcd'])) ?> PcD · <?= count(array_filter($lista, fn($x) => !$x['concorre_pcd'])) ?> região da escola</small></div>
    <div class="sl-tab-rolar"><table class="sl-tab cartoes sl-tab-cand">
        <thead><tr><th>Inscrição</th><th>Candidato</th><th>Cota</th><th>Deficiência / bairro</th><th>Comprovante</th><th>Rede</th><th class="num">Média</th><th>Resultado</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $x): $v = $sit[$x['id']] ?? null; $temSit = array_key_exists($x['id'], $sit); ?>
            <tr style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>">
                <td data-c="Inscrição"><span class="sl-insc-cor"><?= e($x['inscricao'] ?: '—') ?></span></td>
                <td><a class="sl-cand" href="candidato.php?id=<?= $x['id'] ?>"><span class="sl-cand-txt"><b><?= e($x['nome']) ?></b></span></a></td>
                <td data-c="Cota"><?= $x['concorre_pcd'] ? '<span class="sl-selo pcd">PcD</span>' : '<span class="sl-selo bairro">Região da escola</span>' ?></td>
                <td data-c="Detalhe"><small><?= $x['concorre_pcd'] ? e(str_replace(';', ',', (string)$x['deficiencias']) ?: '—') : e($x['bairro'] ?: '—') ?></small></td>
                <td data-c="Comprovante"><?= cotas_comp($x) ?></td>
                <td data-c="Rede"><span class="sl-rede <?= e($x['rede'] ?? '') ?>"><?= e(SEL_REDES[$x['rede'] ?? ''] ?? '—') ?></span></td>
                <td class="num"><?= $x['media'] === null ? '<span class="sl-selo espera">sem notas</span>' : '<span class="sl-media-pill">' . nota_fmt($x['media'], 5) . '</span>' ?></td>
                <td data-c="Resultado"><?= !$temSit ? '—' : ($v === null ? '<span class="sl-res-esp"><i class="bi bi-hourglass-split"></i>Lista de espera</span>' : '<span class="sl-res-ok"><i class="bi bi-check-circle-fill"></i>' . (str_starts_with($v, 'ampla') ? 'Classificado na ampla' : 'Classificado na cota') . '</span>') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endforeach; endif; ?>
</div>
<style>
.sl-cota-turma { display: flex; align-items: center; gap: 10px; padding: 14px 20px 10px; border-top: 1px solid var(--borda); background: linear-gradient(90deg, var(--cf), #fff 60%); }
.sl-rel { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 14px 12px 20px; margin-bottom: 14px; background: #fff; border: 1px solid var(--borda); border-radius: 20px; box-shadow: var(--sombra-m); }
.sl-rel-tit { display: flex; align-items: center; gap: 12px; margin-right: auto; } .sl-rel-tit > i { font-size: 1.4rem; color: var(--verde); }
.sl-rel-tit b { display: block; font-size: 1rem; } .sl-rel-tit small { color: var(--cinza); font-size: .78rem; }
.sl-rel-op { display: flex; align-items: center; gap: 12px; padding: 9px 14px 9px 10px; border-radius: 14px; border: 1.5px solid var(--borda-2); text-decoration: none; color: var(--texto); transition: border-color .12s, background .12s, transform .12s; }
.sl-rel-op:hover { border-color: var(--verde); background: var(--verde-claro); transform: translateY(-1px); }
.sl-rel-op b { display: block; font-size: .9rem; } .sl-rel-op small { display: block; font-size: .74rem; color: var(--cinza); } .sl-rel-op > i { color: var(--cinza); font-size: .85rem; margin-left: 4px; }
.sl-rel-ic { width: 38px; height: 38px; flex: none; border-radius: 11px; display: grid; place-items: center; font-size: 1.1rem; }
.sl-rel-ic.verde { background: var(--verde-claro); color: var(--verde-900); } .sl-rel-ic.laranja { background: var(--laranja-claro); color: var(--laranja-900); }
@media (max-width: 767.98px) { .sl-rel { padding: 14px; } .sl-rel-tit { width: 100%; } .sl-rel-op { flex: 1 1 100%; } .sl-rel-op > i { margin-left: auto; } }
.sl-comp { display: inline-grid; grid-template-columns: auto auto; align-items: center; column-gap: 6px; padding: 6px 11px; border-radius: 10px; font-size: .78rem; font-weight: 800; line-height: 1.2; white-space: nowrap; }
.sl-comp small { grid-column: 2; font-weight: 600; font-size: .7rem; opacity: .85; white-space: normal; max-width: 170px; }
.sl-comp.ok { background: #ecfdf3; color: #067647; } .sl-comp.dec { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
.sl-cota-turma b { font-size: 1.02rem; } .sl-cota-turma small { color: var(--texto-2); margin-left: auto; }
</style>
<?php require __DIR__ . '/includes/rodape.php';
