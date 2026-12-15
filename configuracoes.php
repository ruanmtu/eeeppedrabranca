<?php
/* Configurações da seleção (só administrador) */
require __DIR__ . '/includes/base.php';
$u = exigir_admin();
if (eh_post()) {
    csrf_verificar();
    $ano = (int)($_POST['ano'] ?? 2027); if ($ano < 2026 || $ano > 2100) $ano = 2027;
    $cursos = [];
    foreach ((array)($_POST['cnome'] ?? []) as $i => $n) {
        $n = mb_substr(trim((string)$n), 0, 60); if ($n === '') continue;
        $vg = []; foreach (array_keys(SEL_MODALIDADES) as $m) $vg[$m] = max(0, (int)($_POST['c_' . $m][$i] ?? 0));
        $cursos[$n] = $vg;
    }
    if (!$cursos) { flash('erro', 'Deixe pelo menos um curso.'); redirecionar('configuracoes.php'); }
    $bairros = array_values(array_filter(array_map(fn($x) => mb_substr(trim($x), 0, 80), preg_split('/[\n,;]+/', (string)($_POST['bairros'] ?? '')))));
    cfg_gravar('ano', (string)$ano);
    cfg_gravar('cursos', json_encode($cursos, JSON_UNESCAPED_UNICODE));
    cfg_gravar('bairros', json_encode($bairros, JSON_UNESCAPED_UNICODE));
    cfg_gravar('sobra_pcd', ($_POST['sobra_pcd'] ?? '') === 'reg_pub' ? 'reg_pub' : 'ampla_pub');
    registrar('configurou');
    flash('ok', 'Configurações salvas.');
    redirecionar('configuracoes.php');
}
$cursos = sel_cursos();
$titulo = 'Configurações';
$subtitulo = 'Cursos, vagas, bairros da região da escola e documentos';
require __DIR__ . '/includes/topo.php';
?>
<form method="post"><?= csrf_campo() ?>
<div class="sl-card"><div class="sl-card-cab"><h2><i class="bi bi-mortarboard"></i>Cursos e vagas</h2></div>
    <div class="sl-card-corpo">
        <div class="row g-2 mb-3"><div class="col-6 col-md-3"><label class="form-label" for="ano">Ano da seleção</label><input class="form-control" id="ano" name="ano" type="number" value="<?= sel_ano() ?>"></div></div>
        <div class="sl-tab-rolar"><table class="sl-notas" id="tCursos"><thead><tr><th>Curso</th><?php foreach (SEL_MODALIDADES as $m => $rotm): ?><th><?= e($rotm) ?></th><?php endforeach; ?><th>Total</th><th></th></tr></thead><tbody>
        <?php foreach ($cursos as $n => $vg): ?>
            <tr><td><input class="form-control" name="cnome[]" value="<?= e($n) ?>"></td><?php foreach (array_keys(SEL_MODALIDADES) as $m): ?><td><input class="form-control" type="number" min="0" name="c_<?= $m ?>[]" value="<?= (int)$vg[$m] ?>"></td><?php endforeach; ?><td class="text-center fw-bold amp"><?= (int)$vg[0] ?></td><td><button class="sl-rm" type="button" onclick="this.closest('tr').remove()" aria-label="Tirar o curso"><i class="bi bi-x-lg"></i></button></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <button class="btn btn-light btn-sm mt-2" type="button" onclick="const t=document.querySelector('#tCursos tbody'),r=t.rows[0].cloneNode(true);r.querySelectorAll('input').forEach(i=>i.value=i.type==='number'?0:'');t.appendChild(r)"><i class="bi bi-plus-lg me-1"></i>Curso</button>
    </div></div>
<div class="sl-card"><div class="sl-card-cab"><h2><i class="bi bi-geo-alt"></i>Residência na região da escola (bairros)</h2></div>
    <div class="sl-card-corpo"><label class="form-label" for="bairros">Bairros que entram na cota <small class="text-secondary">(um por linha)</small></label>
        <textarea class="form-control" id="bairros" name="bairros" rows="4"><?= e(implode("\n", sel_bairros())) ?></textarea>
        <p class="small text-secondary mt-2 mb-0">Quando o endereço ou o bairro do candidato tem um desses nomes, a residência na região da escola é marcada sozinha (dá para desmarcar).</p></div></div>
<div class="sl-card"><div class="sl-card-cab"><h2><i class="bi bi-sort-down"></i>Classificação</h2></div>
    <div class="sl-card-corpo vstack gap-3">
        <p class="mb-0">Ordem de todas as listas (Edital, item 3): <b>1)</b> maior média geral · <b>2)</b> mais velho (data de nascimento) · <b>3)</b> maior média em Língua Portuguesa · <b>4)</b> maior média em Matemática. Empate que continua depois de Matemática aparece marcado para a comissão decidir.</p>
        <p class="mb-0">Ordem de preenchimento: reserva PcD → reservas regionais (pública e privada) → ampla de cada rede, incluindo quem ficou fora das reservas. Cada estudante ocupa uma vaga só.</p>
        <div style="max-width:520px"><label class="form-label" for="sobra_pcd">Vaga PcD sem candidato habilitado vai para</label><select class="form-select" id="sobra_pcd" name="sobra_pcd"><option value="ampla_pub"<?= cfg('sobra_pcd', 'ampla_pub') === 'ampla_pub' ? ' selected' : '' ?>>Ampla concorrência da rede pública</option><option value="reg_pub"<?= cfg('sobra_pcd', 'ampla_pub') === 'reg_pub' ? ' selected' : '' ?>>Reserva regional da rede pública</option></select>
            <small class="text-secondary">O edital manda para a rede pública e deixa a comissão definir em qual lista. Sobra em regional ou ampla não é remanejada: aparece como pendência.</small></div>
    </div></div>
<div class="sl-salvar"><button class="btn btn-primary px-4"><i class="bi bi-check2 me-1"></i>Salvar configurações</button></div>
</form>
<script>document.getElementById('tCursos').addEventListener('input',e=>{const r=e.target.closest('tr'),v=[...r.querySelectorAll('input[type=number]')].map(i=>+i.value||0);r.querySelector('.amp').textContent=v.reduce((a,b)=>a+b,0);});</script>
<?php require __DIR__ . '/includes/rodape.php';
