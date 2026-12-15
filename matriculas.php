<?php
/* Matrículas: todos os inscritos com os dados principais e a impressora que gera, num PDF só, os documentos da
   matrícula preenchidos com o que o sistema tem (requerimento, ficha de saúde, perfil socioeconômico e termo de compromisso) */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$ano = sel_ano(); $cursos = sel_cursos();
$fc = (string)($_GET['curso'] ?? ''); $fb = trim((string)($_GET['b'] ?? '')); $ft = (string)($_GET['tipo'] ?? '');

/* situação de cada um na classificação (classificado na vaga X ou lista de espera) */
$sit = [];
foreach (array_keys($cursos) as $cu) foreach (sel_classificar($cu)['lista'] as $x) $sit[$x['id']] = $x['vaga'] ? 'classificado' : 'espera';

$w = ['ano = ?', "situacao <> 'excluido'"]; $p = [$ano];
if (isset($cursos[$fc])) { $w[] = 'curso = ?'; $p[] = $fc; }
if ($ft === 'impressas') $w[] = 'matricula_impressa_em IS NOT NULL'; elseif ($ft === 'nao_impressas') $w[] = 'matricula_impressa_em IS NULL';
if ($fb !== '') { $w[] = '(nome LIKE ? OR cpf LIKE ? OR mae LIKE ? OR inscricao LIKE ?)'; $l = '%' . $fb . '%'; array_push($p, $l, '%' . (strlen(so_digitos($fb)) >= 6 ? cpf_fmt($fb) : $fb) . '%', $l, $l); }
$lista = q_todos('SELECT id, inscricao, nome, cpf, nascimento, mae, curso, media, matricula_impressa_em FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY nome', $p);
if ($ft === 'classificados') $lista = array_values(array_filter($lista, fn($x) => ($sit[$x['id']] ?? '') === 'classificado'));
elseif ($ft === 'espera') $lista = array_values(array_filter($lista, fn($x) => ($sit[$x['id']] ?? '') === 'espera'));

$titulo = 'Matrículas';
$subtitulo = 'Seleção ' . $ano . ' · documentos da matrícula preenchidos com os dados do sistema';
$acoes_cab = '';
require __DIR__ . '/includes/topo.php';
?>
<div class="sl-card sl-lista">
    <form class="sl-lista-filtros" method="get">
        <div class="sl-lista-busca"><i class="bi bi-search"></i><input type="search" name="b" value="<?= e($fb) ?>" placeholder="Buscar por nome, CPF, mãe ou inscrição" aria-label="Buscar estudante"></div>
        <div class="sl-lista-sel"><i class="bi bi-mortarboard"></i><select class="form-select" name="curso" onchange="this.form.submit()" aria-label="Curso"><option value="">Todos os cursos</option><?php foreach (array_keys($cursos) as $c): ?><option<?= $fc === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="sl-lista-sel"><i class="bi bi-funnel"></i><select class="form-select" name="tipo" onchange="this.form.submit()" aria-label="Filtro"><option value="">Todos os inscritos</option><?php foreach (['classificados' => 'Só classificados', 'espera' => 'Só lista de espera', 'nao_impressas' => 'Matrícula não impressa', 'impressas' => 'Matrícula impressa'] as $k => $r): ?><option value="<?= $k ?>"<?= $ft === $k ? ' selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-primary sl-lista-ir" aria-label="Buscar"><i class="bi bi-search"></i><span>Buscar</span></button>
    </form>
    <div class="sl-lista-info">
        <span><b><?= count($lista) ?></b> <?= count($lista) === 1 ? 'estudante' : 'estudantes' ?></span>
        <?php if ($fb !== '' || $fc !== '' || $ft !== ''): ?><a class="sl-lista-limpar" href="matriculas.php"><i class="bi bi-x-circle"></i>Limpar filtros</a><?php endif; ?>
    </div>
    <?php if (!$lista): ?>
    <div class="sl-vazio"><i class="bi bi-file-earmark-check"></i>Ninguém encontrado com esse filtro.</div>
    <?php else: ?>
    <div class="sl-tab-rolar"><table class="sl-tab cartoes sl-tab-cand">
        <thead><tr><th>Inscrição</th><th>Estudante</th><th>CPF</th><th>Curso</th><th>Resultado</th><th class="num">Média</th><th class="num">Matrícula</th></tr></thead>
        <tbody>
        <?php foreach ($lista as $x): [$cor, $fundo] = sel_cor_curso((string)$x['curso']); $s = $sit[$x['id']] ?? '';
            $imp = $x['matricula_impressa_em'] ? 'Matrícula impressa em ' . date('d/m/Y \à\s H:i', strtotime($x['matricula_impressa_em'])) : ''; ?>
            <tr style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>">
                <td data-c="Inscrição"><span class="sl-insc-cor"><?= e($x['inscricao'] ?: '—') ?></span></td>
                <td><a class="sl-cand" href="candidato.php?id=<?= $x['id'] ?>"><span class="sl-cand-txt"><b><?= e($x['nome']) ?></b><small><?= $x['nascimento'] ? 'Nasc. ' . date('d/m/Y', strtotime($x['nascimento'])) : '' ?><?= $x['nascimento'] && $x['mae'] ? ' · ' : '' ?><?= $x['mae'] ? 'Mãe: ' . e(mb_convert_case(mb_strtolower($x['mae']), MB_CASE_TITLE)) : '' ?></small></span></a></td>
                <td data-c="CPF"><span class="sl-cpf"><?= $x['cpf'] ? e($x['cpf']) : '<em>sem CPF</em>' ?></span></td>
                <td data-c="Curso"><span class="sl-curso-chip"><?= e($x['curso']) ?></span></td>
                <td data-c="Resultado"><?= $s === 'classificado' ? '<span class="sl-res-ok"><i class="bi bi-check-circle-fill"></i>Classificado</span>' : ($s === 'espera' ? '<span class="sl-res-esp"><i class="bi bi-hourglass-split"></i>Lista de espera</span>' : '<span class="sl-selo espera">sem notas</span>') ?></td>
                <td class="num"><?= $x['media'] === null ? '—' : '<span class="sl-media-pill">' . nota_fmt($x['media'], 5) . '</span>' ?></td>
                <td class="num text-nowrap"><span class="sl-imp-grupo<?= $imp ? ' impresso' : '' ?>" data-imp="<?= $x['id'] ?>" data-tipo="matricula"><a class="sl-imprimir" href="matricula.php?id=<?= $x['id'] ?>" data-baixar title="<?= $imp ? e($imp) . ' · baixar de novo' : 'Baixar os documentos de matrícula de ' . e($x['nome']) . ' (PDF)' ?>" aria-label="Baixar os documentos de matrícula em PDF"><i class="bi bi-printer"></i></a></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/rodape.php';
