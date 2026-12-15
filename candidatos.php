<?php
/* Lista de candidatos da seleção */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
$ano = sel_ano(); $cursos = sel_cursos();
$fc = (string)($_GET['curso'] ?? ''); $fb = trim((string)($_GET['b'] ?? '')); $ft = (string)($_GET['tipo'] ?? '');
$lixeira = $ft === 'lixeira' && eh_admin();
/* lixeira: restaurar ou apagar de vez (só administrador) */
if (eh_post() && eh_admin()) {
    csrf_verificar();
    $id = (int)($_POST['id'] ?? 0); $x = q_um("SELECT id, nome, cpf, inscricao FROM sel_candidatos WHERE id = ? AND situacao = 'excluido'", [$id]);
    if ($x && ($_POST['acao'] ?? '') === 'restaurar') {
        if ($x['cpf'] && q_valor("SELECT id FROM sel_candidatos WHERE ano = ? AND cpf = ? AND situacao = 'ativo' AND id <> ?", [$ano, $x['cpf'], $id])) flash('erro', 'Não dá para restaurar: já existe outro candidato ativo com o CPF ' . $x['cpf'] . '.');
        else { q("UPDATE sel_candidatos SET situacao = 'ativo', atualizado_por = ?, atualizado_em = ? WHERE id = ?", [$u['id'], agora(), $id]); registrar('restaurou', $x['nome'] . ' · ' . $x['inscricao']); flash('ok', $x['nome'] . ' voltou para a lista de candidatos.'); }
    } elseif ($x && ($_POST['acao'] ?? '') === 'apagar') {
        q('DELETE FROM sel_candidatos WHERE id = ?', [$id]); registrar('apagou de vez', $x['nome'] . ' · ' . $x['inscricao'] . ($x['cpf'] ? ' · CPF ' . $x['cpf'] : '')); flash('ok', $x['nome'] . ' foi apagado(a) definitivamente.');
    }
    redirecionar('candidatos.php?tipo=lixeira');
}
$w = ['ano = ?', $lixeira ? "situacao = 'excluido'" : "situacao <> 'excluido'"]; $p = [$ano];
if (isset($cursos[$fc])) { $w[] = 'curso = ?'; $p[] = $fc; }
if ($ft === 'pcd') $w[] = 'concorre_pcd = 1'; elseif ($ft === 'bairro') $w[] = 'cota_bairro = 1'; elseif ($ft === 'sem_notas') $w[] = 'media IS NULL'; elseif ($ft === 'impressas') $w[] = 'impresso_em IS NOT NULL'; elseif ($ft === 'nao_impressas') $w[] = 'impresso_em IS NULL';
if ($fb !== '') { $w[] = '(nome LIKE ? OR cpf LIKE ? OR mae LIKE ? OR inscricao LIKE ?)'; $l = '%' . $fb . '%'; array_push($p, $l, '%' . (strlen(so_digitos($fb)) >= 6 ? cpf_fmt($fb) : $fb) . '%', $l, $l); }
$lista = q_todos('SELECT id, inscricao, nome, cpf, nascimento, mae, curso, cota_bairro, pcd, concorre_pcd, media, bairro, criado_em, impresso_em, (SELECT nome FROM sel_usuarios WHERE sel_usuarios.id = sel_candidatos.criado_por) AS inscrito_por FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY criado_em DESC, id DESC', $p);

if (($_GET['baixar'] ?? '') === 'csv') {
    registrar('baixou', 'lista de candidatos');
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="candidatos_' . $ano . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Inscrição', 'Nome', 'CPF', 'Nascimento', 'Mãe', 'Pai', 'Telefone do responsável', 'Telefone do estudante', 'E-mail', 'Endereço', 'Bairro', 'Cidade', 'Escola de origem', 'Curso', 'Cota bairro', 'PCD', 'Média'], ';');
    foreach (q_todos('SELECT * FROM sel_candidatos WHERE ' . implode(' AND ', $w) . ' ORDER BY curso, inscricao_seq', $p) as $x)
        fputcsv($o, [$x['inscricao'], $x['nome'], $x['cpf'], $x['nascimento'] ? date('d/m/Y', strtotime($x['nascimento'])) : '', $x['mae'], $x['pai'], $x['telefone_resp'] ?? '', $x['telefone'], $x['email'], $x['endereco'], $x['bairro'], $x['cidade'], $x['escola_origem'], $x['curso'], $x['cota_bairro'] ? 'Sim' : 'Não', $x['pcd'] ? 'Sim' : 'Não', $x['media'] === null ? '' : number_format((float)$x['media'], 5, ',', '')], ';');
    exit;
}

$tot = q_um("SELECT COUNT(*) t, SUM(concorre_pcd) pcd, SUM(cota_bairro) bairro, SUM(CASE WHEN media IS NULL THEN 1 ELSE 0 END) sem FROM sel_candidatos WHERE ano = ? AND situacao <> 'excluido'", [$ano]);
$naLixeira = (int)q_valor("SELECT COUNT(*) FROM sel_candidatos WHERE ano = ? AND situacao = 'excluido'", [$ano]);
$porCurso = []; foreach (q_todos("SELECT curso, COUNT(*) n FROM sel_candidatos WHERE ano = ? AND situacao <> 'excluido' GROUP BY curso", [$ano]) as $r) $porCurso[$r['curso']] = (int)$r['n'];
$titulo = 'Candidatos';
$subtitulo = 'Seleção ' . $ano . ' · ' . count($cursos) . ' cursos';
$acoes_cab = '<a class="btn btn-light" href="?' . e(http_build_query(array_merge($_GET, ['baixar' => 'csv']))) . '"><i class="bi bi-download me-1"></i>Planilha</a><a class="btn btn-primary" href="candidato.php"><i class="bi bi-person-plus me-1"></i>Novo candidato</a>';
require __DIR__ . '/includes/topo.php';
$ver = (int)($_GET['ver'] ?? 0);
?>
<?php
$ini = fn($n) => mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($n)), 0, 2))));
$link = fn(array $mudar) => '?' . http_build_query(array_filter(array_merge(['b' => $fb, 'curso' => $fc, 'tipo' => $ft], $mudar), fn($v) => $v !== '' && $v !== null));
?>
<div class="sl-kpis">
    <?php foreach ([['', 'people-fill', 'Inscritos', (int)$tot['t'], 'verde', 'em todos os cursos'],
                    ['bairro', 'geo-alt-fill', 'Residência na região da escola', (int)$tot['bairro'], 'laranja', 'cota regional'],
                    ['pcd', 'universal-access-circle', 'Cota PcD', (int)$tot['pcd'], 'azul', 'pessoa com deficiência'],
                    ['sem_notas', 'hourglass-split', 'Sem notas', (int)$tot['sem'], $tot['sem'] ? 'vermelho' : 'cinza', $tot['sem'] ? 'fora da classificação' : 'tudo em dia']] as [$tp, $ic, $rot, $n, $cor, $dica]):
        $at = $tp === '' ? ($ft === '' && $fc === '' && $fb === '') : $ft === $tp; ?>
    <a class="sl-kpi <?= $cor ?><?= $at ? ' ativo' : '' ?>" href="<?= e($tp === '' ? 'candidatos.php' : $link(['tipo' => $at ? '' : $tp])) ?>"><span class="sl-kpi-ic"><i class="bi bi-<?= $ic ?>"></i></span><div><small><?= $rot ?></small><b><?= $n ?></b><em><?= $dica ?></em></div><i class="bi bi-<?= $at && $tp !== '' ? 'x-lg' : 'arrow-up-right' ?> sl-kpi-seta"></i></a>
    <?php endforeach; ?>
</div>
<div class="sl-kpis sl-kpis-cursos">
    <?php foreach ($cursos as $c => $v): $n = $porCurso[$c] ?? 0; $vg = max(1, (int)$v[0]); [$cor, $fundo] = sel_cor_curso($c); $at = $fc === $c; ?>
    <a class="sl-kpi-curso<?= $at ? ' ativo' : '' ?>" href="<?= e($link(['curso' => $at ? '' : $c])) ?>" style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>" title="<?= $at ? 'Mostrar todos os cursos' : 'Ver só ' . e($c) ?>">
        <div class="sl-kpi-curso-topo"><span class="sl-kpi-curso-sig"><?= e(sel_sigla($c)) ?></span><small><?= e($c) ?></small><?php if ($at): ?><i class="bi bi-x-lg ms-auto"></i><?php endif; ?></div>
        <b><?= $n ?></b><span class="sl-kpi-curso-sub"><?= $n === 1 ? 'inscrição' : 'inscrições' ?> · <?= (int)$v[0] ?> vagas<?= $n > $vg ? ' · ' . number_format($n / $vg, 1, ',', '') . ' por vaga' : '' ?></span>
        <span class="sl-kpi-curso-barra"><i style="width:<?= min(100, round(100 * $n / $vg)) ?>%"></i></span>
    </a>
    <?php endforeach; ?>
</div>
<div class="sl-card sl-lista">
    <form class="sl-lista-filtros" method="get">
        <div class="sl-lista-busca"><i class="bi bi-search"></i><input type="search" name="b" value="<?= e($fb) ?>" placeholder="Buscar por nome, CPF, mãe ou inscrição" aria-label="Buscar candidato"></div>
        <div class="sl-lista-sel"><i class="bi bi-mortarboard"></i><select class="form-select" name="curso" onchange="this.form.submit()" aria-label="Curso"><option value="">Todos os cursos</option><?php foreach (array_keys($cursos) as $c): ?><option<?= $fc === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="sl-lista-sel"><i class="bi bi-funnel"></i><select class="form-select" name="tipo" onchange="this.form.submit()" aria-label="Filtro"><option value="">Todos</option><option value="bairro"<?= $ft === 'bairro' ? ' selected' : '' ?>>Residência na região da escola</option><option value="pcd"<?= $ft === 'pcd' ? ' selected' : '' ?>>Cota PcD</option><option value="sem_notas"<?= $ft === 'sem_notas' ? ' selected' : '' ?>>Sem notas</option><option value="nao_impressas"<?= $ft === 'nao_impressas' ? ' selected' : '' ?>>Ficha não impressa</option><option value="impressas"<?= $ft === 'impressas' ? ' selected' : '' ?>>Ficha impressa</option><?php if (eh_admin()): ?><option value="lixeira"<?= $lixeira ? ' selected' : '' ?>>Lixeira (<?= $naLixeira ?>)</option><?php endif; ?></select></div>
        <button class="btn btn-primary sl-lista-ir" aria-label="Buscar"><i class="bi bi-search"></i><span>Buscar</span></button>
    </form>
    <div class="sl-lista-info">
        <span><b><?= count($lista) ?></b> <?= count($lista) === 1 ? 'candidato' : 'candidatos' ?><?= $lixeira ? ' na lixeira' : '' ?></span>
        <?php if ($fb !== '' || $fc !== '' || $ft !== ''): ?><a class="sl-lista-limpar" href="candidatos.php"><i class="bi bi-x-circle"></i>Limpar filtros</a><?php endif; ?>
    </div>
    <?php if (!$lista): ?>
    <div class="sl-vazio"><i class="bi bi-people"></i><?= $tot['t'] ? 'Ninguém encontrado com esse filtro.' : 'Nenhum candidato cadastrado ainda.' ?><br><a class="btn btn-primary mt-3" href="candidato.php"><i class="bi bi-person-plus me-1"></i>Cadastrar o primeiro</a></div>
    <?php else: ?>
    <div class="sl-tab-rolar"><table class="sl-tab cartoes sl-tab-cand sl-tab-cands">
        <thead><tr><th>Inscrição</th><th>Candidato</th><th>CPF</th><th>Curso</th><th>Concorre</th><th class="num">Média</th><th class="num"><?= $lixeira ? 'Lixeira' : 'Ficha' ?></th></tr></thead>
        <tbody>
        <?php foreach ($lista as $x): [$cor, $fundo] = sel_cor_curso((string)$x['curso']); ?>
            <tr style="--cc:<?= $cor ?>;--cf:<?= $fundo ?>"<?= $x['id'] == $ver ? ' class="sl-novo"' : '' ?>>
                <td data-c="Inscrição"><span class="sl-insc-cor"><?= e($x['inscricao'] ?: '—') ?></span></td>
                <td><a class="sl-cand" href="candidato.php?id=<?= $x['id'] ?>"><span class="sl-cand-txt"><b><?= e($x['nome']) ?></b><small><?= $x['nascimento'] ? 'Nasc. ' . date('d/m/Y', strtotime($x['nascimento'])) : '' ?><?= $x['nascimento'] && $x['mae'] ? ' · ' : '' ?><?= $x['mae'] ? 'Mãe: ' . e(mb_convert_case(mb_strtolower($x['mae']), MB_CASE_TITLE)) : '' ?></small><small class="sl-quem"><i class="bi bi-person-check"></i>Inscrito por <?= e($x['inscrito_por'] ?: 'não registrado') ?><?= $x['criado_em'] ? ' · ' . date('d/m/Y \à\s H:i', strtotime($x['criado_em'])) : '' ?></small></span></a></td>
                <td data-c="CPF"><span class="sl-cpf"><?= $x['cpf'] ? e($x['cpf']) : '<em>sem CPF</em>' ?></span></td>
                <td data-c="Curso"><span class="sl-curso-chip"><?= e($x['curso']) ?></span></td>
                <td><span class="sl-selo ampla">Ampla</span> <?= $x['cota_bairro'] ? '<span class="sl-selo bairro">Região da escola</span>' : '' ?> <?= $x['concorre_pcd'] ? '<span class="sl-selo pcd">PcD</span>' : '' ?></td>
                <td class="num"><?= $x['media'] === null ? '<span class="sl-selo espera">sem notas</span>' : '<span class="sl-media-pill">' . nota_fmt($x['media'], 5) . '</span>' ?></td>
                <td class="num text-nowrap"><?php if ($lixeira): ?><form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="sl-acao" name="acao" value="restaurar" title="Restaurar" aria-label="Restaurar"><i class="bi bi-arrow-counterclockwise"></i></button> <button class="sl-acao perigo" name="acao" value="apagar" title="Apagar de vez" aria-label="Apagar de vez" data-titulo="Apagar de vez?" data-botao="Apagar de vez" data-confirmar="<?= e($x['nome']) ?> será apagado(a) definitivamente, com notas e dados. Isso não pode ser desfeito."><i class="bi bi-trash3"></i></button></form><?php else: ?><?php $imp = $x['impresso_em'] ? 'Ficha impressa em ' . date('d/m/Y \à\s H:i', strtotime($x['impresso_em'])) : ''; ?><span class="sl-imp-grupo<?= $imp ? ' impresso' : '' ?>" data-imp="<?= $x['id'] ?>"><a class="sl-imprimir" href="ficha.php?id=<?= $x['id'] ?>" data-baixar title="<?= $imp ? e($imp) . ' · baixar de novo' : 'Baixar a ficha de ' . e($x['nome']) . ' (PDF)' ?>" aria-label="Baixar a ficha em PDF"><i class="bi bi-printer"></i></a></span><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/rodape.php';
