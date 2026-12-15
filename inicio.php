<?php
/* Página inicial: saudação, números da seleção, inscrições de cada curso, últimos cadastros e pendências */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$ano = sel_ano(); $cursos = sel_cursos();
$at = "ano = ? AND situacao <> 'excluido'";
$tot = q_um("SELECT COUNT(*) t, SUM(concorre_pcd) pcd, SUM(cota_bairro) terr, SUM(CASE WHEN media IS NULL THEN 1 ELSE 0 END) sem, SUM(CASE WHEN rede IS NULL OR rede NOT IN ('publica','privada') THEN 1 ELSE 0 END) semrede FROM sel_candidatos WHERE $at", [$ano]);
$hoje = (int)q_valor("SELECT COUNT(*) FROM sel_candidatos WHERE $at AND criado_em >= ?", [$ano, date('Y-m-d 00:00:00')]);
$por = []; foreach (q_todos("SELECT curso, COUNT(*) n, SUM(concorre_pcd) pcd, SUM(cota_bairro) terr FROM sel_candidatos WHERE $at GROUP BY curso", [$ano]) as $r) $por[$r['curso']] = $r;
$recentes = q_todos("SELECT id, nome, curso, inscricao, criado_em FROM sel_candidatos WHERE $at ORDER BY criado_em DESC, id DESC LIMIT 6", [$ano]);
/* de onde vem o público: escolas de origem e cidades, agrupando nomes escritos de jeitos diferentes
   (maiúsculas, acentos, pontos e espaços); mostra a grafia mais usada de cada uma */
/* chave para comparar nomes de escola: tira o tipo da escola do começo do nome (E.E.F., EEFTI, EMEF, "Escola de Ensino
   Fundamental", "Colégio"...), assim "E.E.F. Álvaro de Araújo Carneiro" e "EEFTI Álvaro de Araújo Carneiro" são a mesma */
function inicio_chave_escola(string $v): string
{
    $t = preg_split('/\s+/', trim(preg_replace('/[^a-z0-9]+/', ' ', str_replace('.', '', sem_acento($v)))));
    $tipo = ['e', 'de', 'da', 'do', 'eef', 'eefti', 'eeffti', 'eeti', 'emef', 'emeif', 'emeief', 'emief', 'eeief', 'eeif', 'eeifti', 'eem', 'eemti', 'eefm', 'eep', 'eeep', 'cei', 'ceti', 'cmei', 'ef', 'ei', 'ti', 'em',
             'escola', 'escolas', 'colegio', 'estadual', 'municipal', 'ensino', 'educacao', 'fundamental', 'infantil', 'medio', 'tempo', 'integral', 'centro', 'educacional', 'unidade', 'escolar'];
    $i = 0; while ($i < count($t) - 1 && in_array($t[$i], $tipo, true)) $i++;
    $k = implode('', array_slice($t, $i));
    return $k !== '' ? $k : implode('', $t);
}
/* selecionados: quem a classificação de cada curso põe dentro das vagas (mesma regra da tela Classificação) */
$selId = [];
foreach (array_keys($cursos) as $c) foreach (sel_classificar($c)['lista'] as $x) if ($x['vaga'] !== null) $selId[$x['id']] = true;
$origem = function (string $campo) use ($at, $ano, $selId): array {
    $g = []; $sem = 0;
    foreach (q_todos("SELECT id, $campo v, rede FROM sel_candidatos WHERE $at", [$ano]) as $r) {
        $v = trim(preg_replace('/\s+/u', ' ', (string)$r['v']));
        $k = $campo === 'escola_origem' ? inicio_chave_escola($v) : preg_replace('/[^a-z0-9]+/', '', sem_acento($v));
        if ($k === '') { $sem++; continue; }
        $g[$k]['n'] = ($g[$k]['n'] ?? 0) + 1;
        $g[$k]['s'] = ($g[$k]['s'] ?? 0) + (isset($selId[$r['id']]) ? 1 : 0);
        $g[$k]['grafia'][mb_strtoupper($v)] = ($g[$k]['grafia'][mb_strtoupper($v)] ?? 0) + 1;
        if (in_array($r['rede'], ['publica', 'privada'], true)) $g[$k]['rede'][$r['rede']] = ($g[$k]['rede'][$r['rede']] ?? 0) + 1;
    }
    $lista = [];
    foreach ($g as $x) { arsort($x['grafia']); $rd = $x['rede'] ?? []; arsort($rd); $lista[] = ['nome' => array_key_first($x['grafia']), 'n' => $x['n'], 's' => $x['s'], 'rede' => array_key_first($rd)]; }
    usort($lista, fn($a, $b) => [$b['n'], $a['nome']] <=> [$a['n'], $b['nome']]);
    return [$lista, $sem];
};
[$escolas, $semEscola] = $origem('escola_origem');
[$cidades, $semCidade] = $origem('cidade');
$h = (int)date('G'); $saud = $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');
$titulo = 'Início'; $sem_cab = true;   // página inicial: sem o título "Painel" em cima
$dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$hojeTxt = ucfirst($dias[(int)date('w')] . ', ' . (int)date('j') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y'));
$corCurso = 'sel_cor_curso';
require __DIR__ . '/includes/topo.php';
$ini = fn($n) => mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($n)), 0, 2))));
?>
<section class="sl-boas2">
    <span class="sl-boas2-deco" aria-hidden="true"></span>
    <div class="sl-boas2-txt">
        <span class="sl-boas2-data"><i class="bi bi-calendar3"></i><?= e($hojeTxt) ?></span>
        <h2><?= $saud ?>, <?= e(explode(' ', trim($u['nome']))[0]) ?>!</h2>
        <p><?= $hoje ? "Hoje já foram <b>$hoje inscrição(ões)</b>. " : 'Nenhuma inscrição hoje ainda. ' ?><b><?= (int)$tot['t'] ?></b> candidato(s) inscritos em <?= count($cursos) ?> cursos na Seleção <?= $ano ?>.</p>
    </div>
    <div class="sl-boas2-hoje" title="Inscrições feitas hoje"><b><?= $hoje ?></b><small>hoje</small></div>
    <div class="sl-boas2-acoes"><a class="btn btn-light" href="classificacao.php"><i class="bi bi-trophy"></i>Classificação</a><a class="btn btn-laranja" href="candidato.php"><i class="bi bi-person-plus"></i>Novo candidato</a></div>
</section>

<div class="sl-kpis">
    <?php foreach ([['candidatos.php', 'people-fill', 'Inscritos', (int)$tot['t'], 'verde', 'em todos os cursos'],
                    ['candidatos.php?tipo=bairro', 'geo-alt-fill', 'Residência na região da escola', (int)$tot['terr'], 'laranja', 'cota regional'],
                    ['candidatos.php?tipo=pcd', 'universal-access-circle', 'Cota PcD', (int)$tot['pcd'], 'azul', 'pessoa com deficiência'],
                    ['candidatos.php?tipo=sem_notas', 'hourglass-split', 'Sem notas', (int)$tot['sem'], $tot['sem'] ? 'vermelho' : 'cinza', $tot['sem'] ? 'fora da classificação' : 'tudo em dia']] as [$h, $ic, $rot, $n, $cor, $dica]): ?>
    <a class="sl-kpi <?= $cor ?>" href="<?= $h ?>"><span class="sl-kpi-ic"><i class="bi bi-<?= $ic ?>"></i></span><div><small><?= $rot ?></small><b><?= $n ?></b><em><?= $dica ?></em></div><i class="bi bi-arrow-up-right sl-kpi-seta"></i></a>
    <?php endforeach; ?>
</div>

<div class="sl-kpis sl-kpis-cursos">
    <?php foreach ($cursos as $c => $v): $n = (int)($por[$c]['n'] ?? 0); $vg = max(1, (int)$v[0]); [$cor, $fundo] = $corCurso($c); ?>
    <a class="sl-kpi-curso" href="candidatos.php?curso=<?= urlencode($c) ?>" style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>">
        <div class="sl-kpi-curso-topo"><span class="sl-kpi-curso-sig"><?= e(sel_sigla($c)) ?></span><small><?= e($c) ?></small></div>
        <b><?= $n ?></b><span class="sl-kpi-curso-sub"><?= $n === 1 ? 'inscrição' : 'inscrições' ?> · <?= (int)$v[0] ?> vagas<?= $n > $vg ? ' · ' . number_format($n / $vg, 1, ',', '') . ' por vaga' : '' ?></span>
        <span class="sl-kpi-curso-barra"><i style="width:<?= min(100, round(100 * $n / $vg)) ?>%"></i></span>
    </a>
    <?php endforeach; ?>
</div>

<?php if ($tot['sem'] || $tot['semrede']): ?>
<div class="sl-card"><div class="sl-card-cab"><h2><i class="bi bi-list-check"></i>Pendências</h2></div><div class="sl-card-corpo vstack gap-2">
    <?php if ($tot['sem']): ?><a class="sl-aviso atencao mb-0 text-decoration-none" href="candidatos.php?tipo=sem_notas"><i class="bi bi-hourglass-split"></i><span><b><?= (int)$tot['sem'] ?></b> candidato(s) ainda sem notas não entram na classificação.</span></a><?php endif; ?>
    <?php if ($tot['semrede']): ?><a class="sl-aviso atencao mb-0 text-decoration-none" href="candidatos.php"><i class="bi bi-building"></i><span><b><?= (int)$tot['semrede'] ?></b> candidato(s) sem a rede (pública ou privada) marcada: abra a ficha e complete.</span></a><?php endif; ?>
</div></div>
<?php endif; ?>

<div class="row g-3 sl-meio">
    <div class="col-lg-6">
        <div class="sl-card h-100">
            <div class="sl-card-cab"><h2><i class="bi bi-clock-history"></i>Últimos cadastros</h2><a class="ms-auto small fw-semibold text-decoration-none" href="candidatos.php">Ver todos</a></div>
            <?php if (!$recentes): ?><div class="sl-vazio"><i class="bi bi-person-plus"></i><b>Nenhum candidato ainda</b>Comece pelo primeiro cadastro.</div><?php endif; ?>
            <?php foreach ($recentes as $x): ?>
            <a class="sl-recente" href="candidato.php?id=<?= $x['id'] ?>"><span class="sl-av"><?= e($ini($x['nome'])) ?></span><div><b><?= e($x['nome']) ?></b><small><?= e($x['curso']) ?> · <?= date('d/m H:i', strtotime($x['criado_em'])) ?></small></div><span class="sl-insc-tag"><?= e($x['inscricao'] ?: '—') ?></span></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="sl-card h-100">
            <div class="sl-card-cab"><h2><i class="bi bi-mortarboard"></i>Inscrições por curso</h2><div class="sl-legenda ms-auto"><span>Ampla</span><span>Região da escola</span><span>PcD</span></div></div>
            <?php foreach ($cursos as $c => $v): $r = $por[$c] ?? ['n' => 0, 'pcd' => 0, 'terr' => 0]; $n = (int)$r['n']; $base = max($n, (int)$v[0], 1);
                $amp = $n - (int)$r['pcd'] - (int)$r['terr']; ?>
            <a class="sl-curso-linha" href="candidatos.php?curso=<?= urlencode($c) ?>">
                <div><b><?= e($c) ?></b><br><small><?= $n ?> inscrito(s) · <?= (int)$v[0] ?> vagas<?= $n > (int)$v[0] ? ' · ' . number_format($n / max(1, (int)$v[0]), 1, ',', '') . ' por vaga' : '' ?></small></div>
                <span class="sl-insc-tag align-self-center"><?= sel_sigla($c) ?></span>
                <div class="sl-barra-p" title="Ampla <?= $amp ?> · Região da escola <?= (int)$r['terr'] ?> · PcD <?= (int)$r['pcd'] ?>"><i style="width:<?= 100 * $amp / $base ?>%"></i><i style="width:<?= 100 * (int)$r['terr'] / $base ?>%"></i><i style="width:<?= 100 * (int)$r['pcd'] / $base ?>%"></i></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
/* ranking de escolas ou cidades: as 8 primeiras aparecem, o resto abre em "ver todas" */
/* $m = 'n' (inscritos) ou 's' (selecionados): ordena e mede por esse número */
$ranking = function (array $lista, int $sem, string $vazio, bool $rede, string $m = 'n') use ($tot, $selId) {
    if ($m === 's') { $lista = array_values(array_filter($lista, fn($x) => $x['s'] > 0)); usort($lista, fn($a, $b) => [$b['s'], $b['n'], $a['nome']] <=> [$a['s'], $a['n'], $b['nome']]); }
    $total = max(1, $m === 's' ? count($selId) : (int)$tot['t']); $max = max(1, $lista[0][$m] ?? 1);
    if (!$lista) { echo '<div class="sl-vazio"><i class="bi bi-inbox"></i>' . e($m === 's' ? 'Nenhum selecionado ainda (a classificação aparece quando houver candidatos com notas).' : $vazio) . '</div>'; return; }
    $linha = function ($x, $i) use ($total, $max, $rede, $m) { ?>
        <div class="sl-orig-linha"><span class="sl-orig-pos"><?= $i + 1 ?>º</span>
            <div class="sl-orig-txt"><b><?= e($x['nome']) ?></b><?php if ($rede && $x['rede']): ?><span class="sl-rede <?= e($x['rede']) ?>"><?= e(SEL_REDES[$x['rede']] ?? '') ?></span><?php endif; ?>
                <span class="sl-orig-barra"><i style="width:<?= round(100 * $x[$m] / $max) ?>%"></i></span>
                <small class="sl-orig-extra"><?= $m === 's' ? 'de ' . $x['n'] . ' ' . ($x['n'] === 1 ? 'inscrito' : 'inscritos') . ' (' . round(100 * $x['s'] / max(1, $x['n'])) . '% aprovados)' : ($x['s'] ? $x['s'] . ' ' . ($x['s'] === 1 ? 'selecionado' : 'selecionados') : 'nenhum selecionado') ?></small></div>
            <span class="sl-orig-n"><b><?= $x[$m] ?></b><small><?= number_format(100 * $x[$m] / $total, 1, ',', '') ?>%</small></span></div>
    <?php };
    foreach (array_slice($lista, 0, 8) as $i => $x) $linha($x, $i);
    if (count($lista) > 8): ?><details class="sl-orig-mais"><summary>Ver todas (<?= count($lista) ?>)</summary><?php foreach (array_slice($lista, 8) as $i => $x) $linha($x, $i + 8); ?></details><?php endif;
    if ($sem && $m === 'n'): ?><p class="sl-orig-sem"><i class="bi bi-info-circle"></i><?= $sem ?> inscrito(s) sem essa informação na ficha</p><?php endif;
};
?>
<section class="sl-orig">
    <div class="sl-orig-cab">
        <span class="sl-orig-deco" aria-hidden="true"></span>
        <span class="sl-orig-ic"><i class="bi bi-geo-alt-fill"></i></span>
        <div class="sl-orig-tit"><span class="sl-orig-sel">Seleção <?= $ano ?></span><h2>De onde vem nosso público</h2><small>Escolas de origem e cidades dos inscritos e dos selecionados</small></div>
        <div class="sl-orig-nums">
            <span><i class="bi bi-building"></i><b><?= count($escolas) ?></b><small><?= count($escolas) === 1 ? 'escola' : 'escolas' ?></small></span>
            <span><i class="bi bi-pin-map"></i><b><?= count($cidades) ?></b><small><?= count($cidades) === 1 ? 'cidade' : 'cidades' ?></small></span>
            <span><i class="bi bi-people"></i><b><?= (int)$tot['t'] ?></b><small>inscritos</small></span>
            <span class="sel"><i class="bi bi-trophy-fill"></i><b><?= count($selId) ?></b><small>selecionados</small></span>
        </div>
    </div>
    <div class="sl-orig-modo" role="tablist" aria-label="Ver">
        <button type="button" class="ativo" data-modo="n" role="tab" aria-selected="true"><i class="bi bi-people"></i>Inscritos</button>
        <button type="button" data-modo="s" role="tab" aria-selected="false"><i class="bi bi-trophy"></i>Selecionados</button>
    </div>
    <div class="row g-3">
        <div class="col-lg-7"><div class="sl-card h-100 mb-0">
            <div class="sl-card-cab"><h2><i class="bi bi-building"></i><span class="m-n">Escolas que mais mandam alunos</span><span class="m-s">Selecionados por escola</span></h2><span class="ms-auto small text-secondary"><span class="m-n"><?= count($escolas) ?> escola(s)</span><span class="m-s"><?= count(array_filter($escolas, fn($x) => $x['s'] > 0)) ?> escola(s)</span></span></div>
            <div class="m-n"><?php $ranking($escolas, $semEscola, 'Nenhuma escola de origem informada ainda.', true); ?></div>
            <div class="m-s"><?php $ranking($escolas, $semEscola, '', true, 's'); ?></div>
        </div></div>
        <div class="col-lg-5"><div class="sl-card h-100 mb-0">
            <div class="sl-card-cab"><h2><i class="bi bi-pin-map"></i><span class="m-n">Cidades que mais recebemos</span><span class="m-s">Selecionados por cidade</span></h2><span class="ms-auto small text-secondary"><span class="m-n"><?= count($cidades) ?> cidade(s)</span><span class="m-s"><?= count(array_filter($cidades, fn($x) => $x['s'] > 0)) ?> cidade(s)</span></span></div>
            <div class="m-n"><?php $ranking($cidades, $semCidade, 'Nenhuma cidade informada ainda.', false); ?></div>
            <div class="m-s"><?php $ranking($cidades, $semCidade, '', false, 's'); ?></div>
        </div></div>
    </div>
</section>
<style>
.sl-orig { margin-top: 18px; }
/* Inscritos x Selecionados: troca as duas listas de cada cartão */
.sl-orig:not(.modo-s) .m-s, .sl-orig.modo-s .m-n { display: none !important; }
.sl-orig-modo { display: inline-flex; gap: 4px; padding: 4px; margin-bottom: 12px; background: #fff; border: 1px solid var(--borda); border-radius: 14px; box-shadow: var(--sombra); }
.sl-orig-modo button { display: inline-flex; align-items: center; gap: 7px; border: 0; background: none; padding: 8px 16px; border-radius: 10px; font-weight: 700; font-size: .88rem; color: var(--texto-2); }
.sl-orig-modo button.ativo { background: var(--verde); color: #fff; box-shadow: 0 6px 14px -8px var(--verde); }
.sl-orig.modo-s .sl-orig-barra i { background: linear-gradient(90deg, #c2620a, var(--laranja, #f07c12)); }
.sl-orig-extra { flex-basis: 100%; color: var(--cinza); font-size: .72rem; margin-top: -1px; }
.sl-orig-cab { position: relative; overflow: hidden; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; padding: 20px 24px; border-radius: 22px; color: #fff;
  background: radial-gradient(420px 220px at 100% 0, rgba(240,124,18,.38), transparent 70%), radial-gradient(300px 200px at 0 120%, rgba(47,164,81,.45), transparent 70%), linear-gradient(130deg, #0b4a20, #0f5a26 55%, #13692a);
  box-shadow: 0 18px 40px -26px rgba(6,42,20,.7); }
.sl-orig-deco { position: absolute; right: -40px; top: -60px; width: 220px; height: 220px; border-radius: 50%; border: 30px solid rgba(255,255,255,.05); pointer-events: none; }
.sl-orig-ic { position: relative; width: 54px; height: 54px; flex: none; border-radius: 16px; display: grid; place-items: center; font-size: 1.5rem; color: #fff; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); }
.sl-orig-tit { position: relative; min-width: 0; }
.sl-orig-sel { display: inline-block; font-size: .68rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #ffd08a; margin-bottom: 2px; }
.sl-orig-tit h2 { font-size: 1.3rem; font-weight: 800; letter-spacing: -.02em; margin: 0; color: #fff; }
.sl-orig-tit small { color: rgba(255,255,255,.75); font-size: .82rem; }
.sl-orig-nums { position: relative; margin-left: auto; display: flex; gap: 10px; flex-wrap: wrap; }
.sl-orig-nums span { display: grid; grid-template-columns: auto auto; grid-template-rows: auto auto; column-gap: 10px; align-items: center; padding: 10px 16px; border-radius: 16px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); backdrop-filter: blur(4px); min-width: 120px; }
.sl-orig-nums i { grid-row: 1 / 3; width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; background: #fff; color: var(--verde-900, #0b4a20); font-size: 1.05rem; }
.sl-orig-nums span.sel i { background: var(--laranja, #f07c12); color: #fff; }
.sl-orig-nums b { font-size: 1.5rem; font-weight: 800; line-height: 1; color: #fff; letter-spacing: -.02em; }
.sl-orig-nums small { color: rgba(255,255,255,.75); font-size: .74rem; font-weight: 600; }
.sl-orig-linha { display: grid; grid-template-columns: 34px minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 11px 20px; border-bottom: 1px solid var(--borda); }
.sl-orig-pos { font-weight: 800; color: var(--cinza); font-size: .85rem; text-align: center; }
.sl-orig-linha:nth-child(-n+3) .sl-orig-pos { color: var(--laranja-900); }
.sl-orig-txt { min-width: 0; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; }
.sl-orig-txt b { font-size: .88rem; font-weight: 700; color: var(--texto); overflow-wrap: anywhere; }
.sl-orig-txt .sl-rede { font-size: .68rem; padding: 2px 8px; }
.sl-orig-barra { flex-basis: 100%; height: 6px; border-radius: 99px; background: #f2f4f7; overflow: hidden; } .sl-orig-barra i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--verde), #2fa451); }
.sl-orig-n { text-align: right; line-height: 1.1; } .sl-orig-n b { display: block; font-size: 1.05rem; font-weight: 800; } .sl-orig-n small { color: var(--cinza); font-size: .72rem; }
.sl-orig-mais summary { padding: 11px 20px; font-weight: 700; font-size: .85rem; color: var(--verde); cursor: pointer; border-bottom: 1px solid var(--borda); }
.sl-orig-mais[open] summary { color: var(--cinza); }
.sl-orig-sem { margin: 0; padding: 10px 20px; font-size: .78rem; color: var(--cinza); display: flex; gap: 6px; align-items: center; }
@media (max-width: 767.98px) { .sl-orig-cab { padding: 18px; } .sl-orig-nums { margin-left: 0; width: 100%; display: grid; grid-template-columns: 1fr 1fr; } .sl-orig-nums span { flex: 1; min-width: 0; padding: 10px; column-gap: 8px; } .sl-orig-nums i { width: 30px; height: 30px; font-size: .9rem; } .sl-orig-nums b { font-size: 1.2rem; } .sl-orig-linha { padding: 10px 14px; gap: 10px; } }
</style>
<script>
document.querySelectorAll('.sl-orig-modo button').forEach(b => b.addEventListener('click', () => {
  const s = b.closest('.sl-orig'); s.classList.toggle('modo-s', b.dataset.modo === 's');
  s.querySelectorAll('.sl-orig-modo button').forEach(x => { x.classList.toggle('ativo', x === b); x.setAttribute('aria-selected', x === b); });
}));
</script>
<?php require __DIR__ . '/includes/rodape.php';
