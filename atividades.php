<?php
/* Histórico de atividades: quem fez o quê e quando (só administrador) */
require __DIR__ . '/includes/base.php';
$u = exigir_admin();
$fu = (int)($_GET['u'] ?? 0); $fa = trim((string)($_GET['a'] ?? '')); $pg = max(1, (int)($_GET['p'] ?? 1)); $por = 50;
$w = ['1 = 1']; $p = [];
if ($fu) { $w[] = 'l.usuario_id = ?'; $p[] = $fu; }
if ($fa !== '') { $w[] = '(l.acao LIKE ? OR l.detalhe LIKE ?)'; array_push($p, "%$fa%", "%$fa%"); }
$total = (int)q_valor('SELECT COUNT(*) FROM sel_log l WHERE ' . implode(' AND ', $w), $p);
$lista = q_todos('SELECT l.*, s.nome FROM sel_log l LEFT JOIN sel_usuarios s ON s.id = l.usuario_id WHERE ' . implode(' AND ', $w) . ' ORDER BY l.id DESC LIMIT ' . $por . ' OFFSET ' . (($pg - 1) * $por), $p);
$pessoas = q_todos('SELECT id, nome FROM sel_usuarios ORDER BY nome');
/* ícone e cor por tipo de ação */
$ic = function (string $a): array {
    if (preg_match('/exclu|apag/i', $a)) return ['trash3', 'perigo'];
    if (preg_match('/cadastr|criou|restaur|instal/i', $a)) return ['person-plus', 'ok'];
    if (preg_match('/edit|configur|senha|ativo|trocou/i', $a)) return ['pencil-square', 'azul'];
    if (preg_match('/entrou|saiu/i', $a)) return ['box-arrow-in-right', ''];
    if (preg_match('/baix/i', $a)) return ['download', ''];
    return ['dot', ''];
};
$titulo = 'Atividades';
$subtitulo = 'Tudo o que foi feito no sistema, do mais recente ao mais antigo';
require __DIR__ . '/includes/topo.php';
?>
<div class="sl-card">
    <form class="sl-card-cab sl-filtros" method="get">
        <input class="form-control sl-busca" type="search" name="a" value="<?= e($fa) ?>" placeholder="Buscar por ação ou detalhe (ex.: excluiu, nome do candidato)">
        <select class="form-select" name="u" onchange="this.form.submit()"><option value="">Todas as pessoas</option><?php foreach ($pessoas as $x): ?><option value="<?= $x['id'] ?>"<?= $fu === (int)$x['id'] ? ' selected' : '' ?>><?= e($x['nome']) ?></option><?php endforeach; ?></select>
        <button class="btn btn-light"><i class="bi bi-search"></i></button>
    </form>
    <?php if (!$lista): ?><div class="sl-vazio"><i class="bi bi-clock-history"></i><b>Nada encontrado</b>Nenhuma atividade com esse filtro.</div><?php endif; ?>
    <?php foreach ($lista as $x): [$i, $cl] = $ic($x['acao']); ?>
    <div class="sl-ativ"><span class="sl-ativ-ic <?= $cl ?>"><i class="bi bi-<?= $i ?>"></i></span>
        <div><p><b><?= e($x['nome'] ?? 'Conta excluída') ?></b> <?= e($x['acao']) ?><?= $x['detalhe'] ? ' · ' . e($x['detalhe']) : '' ?></p><small><?= date('d/m/Y \à\s H:i', strtotime($x['criado_em'])) ?></small></div></div>
    <?php endforeach; ?>
    <?php if ($total > $por): $q = fn($n) => '?' . http_build_query(array_merge($_GET, ['p' => $n])); ?>
    <div class="sl-card-cab" style="border-top:1px solid var(--borda);border-bottom:0"><small><?= ($pg - 1) * $por + 1 ?>–<?= min($total, $pg * $por) ?> de <?= $total ?></small>
        <div class="ms-auto d-flex gap-2"><?php if ($pg > 1): ?><a class="btn btn-light btn-sm" href="<?= e($q($pg - 1)) ?>"><i class="bi bi-chevron-left"></i>Mais recentes</a><?php endif; ?><?php if ($pg * $por < $total): ?><a class="btn btn-light btn-sm" href="<?= e($q($pg + 1)) ?>">Mais antigas<i class="bi bi-chevron-right"></i></a><?php endif; ?></div></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/rodape.php';
