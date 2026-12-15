<?php
/* Trocar de curso (só administrador): passa um candidato para outro curso e decide o que acontece com o número de
   inscrição que ele deixa no curso antigo: outro candidato (escolhido pelo administrador) cobre aquele número,
   o número fica vago, ou o candidato mantém o próprio número. */
require __DIR__ . '/includes/base.php';
$u = exigir_admin();
$ano = sel_ano(); $cursos = sel_cursos();

if (eh_post()) {
    csrf_verificar();
    $id = (int)($_POST['aluno'] ?? 0); $dest = (string)($_POST['destino'] ?? ''); $modo = (string)($_POST['modo'] ?? 'cobrir'); $cob = (int)($_POST['cobre'] ?? 0);
    $a = q_um("SELECT * FROM sel_candidatos WHERE id = ? AND ano = ? AND situacao = 'ativo'", [$id, $ano]);
    $erro = !$a ? 'Escolha o candidato que vai trocar de curso.'
          : (!isset($cursos[$dest]) ? 'Escolha o curso de destino.'
          : ($dest === $a['curso'] ? 'O candidato já está nesse curso.' : ''));
    $b = null;
    if (!$erro && $modo === 'cobrir') {
        $b = q_um("SELECT * FROM sel_candidatos WHERE id = ? AND ano = ? AND situacao = 'ativo' AND curso = ? AND id <> ?", [$cob, $ano, $a['curso'], $id]);
        if (!$b) $erro = 'Escolha quem vai ficar com o número ' . $a['inscricao'] . ' em ' . $a['curso'] . '.';
    }
    if ($erro) { flash('erro', $erro); redirecionar('remanejar.php'); }
    $agora = agora();
    if ($modo === 'manter') {
        q('UPDATE sel_candidatos SET curso = ?, atualizado_por = ?, atualizado_em = ? WHERE id = ?', [$dest, $u['id'], $agora, $id]);
        registrar('trocou de curso (manteve a inscrição)', $a['nome'] . ' · ' . $a['inscricao'] . ' · ' . $a['curso'] . ' → ' . $dest);
        flash('ok', $a['nome'] . ' foi para ' . $dest . ' e manteve a inscrição ' . $a['inscricao'] . '.');
        redirecionar('remanejar.php');
    }
    /* 1) quem troca de curso ganha o próximo número do curso de destino (libera o número antigo) */
    $novo = null;
    for ($t = 0; $t < 5 && !$novo; $t++) {
        [$seq, $cod] = sel_proxima_inscricao($dest, $ano);
        try { q('UPDATE sel_candidatos SET curso = ?, inscricao = ?, inscricao_seq = ?, impresso_em = NULL, impresso_por = NULL, atualizado_por = ?, atualizado_em = ? WHERE id = ?', [$dest, $cod, $seq, $u['id'], $agora, $id]); $novo = $cod; }
        catch (PDOException $ex) { if ($ex->getCode() !== '23000') throw $ex; }
    }
    if (!$novo) { flash('erro', 'Não foi possível gerar o número no curso de destino. Tente de novo.'); redirecionar('remanejar.php'); }
    registrar('trocou de curso', $a['nome'] . ' · ' . $a['inscricao'] . ' (' . $a['curso'] . ') → ' . $novo . ' (' . $dest . ')');
    $msg = $a['nome'] . ' foi para ' . $dest . ' com a inscrição ' . $novo . '.';
    /* 2) o candidato escolhido fica com o número que ficou vago */
    if ($b) {
        q('UPDATE sel_candidatos SET inscricao = ?, inscricao_seq = ?, impresso_em = NULL, impresso_por = NULL, atualizado_por = ?, atualizado_em = ? WHERE id = ?', [$a['inscricao'], $a['inscricao_seq'], $u['id'], $agora, $b['id']]);
        registrar('renumerou', $b['nome'] . ' · ' . $b['inscricao'] . ' → ' . $a['inscricao'] . ' (vaga de ' . $a['nome'] . ', que foi para ' . $dest . ')');
        $msg .= ' ' . $b['nome'] . ' passou de ' . $b['inscricao'] . ' para ' . $a['inscricao'] . '.';
    } else $msg .= ' O número ' . $a['inscricao'] . ' ficou vago em ' . $a['curso'] . '.';
    flash('ok', $msg . ' Imprima de novo a(s) ficha(s): a impressora voltou a ficar branca.');
    redirecionar('remanejar.php');
}

$lista = q_todos("SELECT id, nome, curso, inscricao, inscricao_seq FROM sel_candidatos WHERE ano = ? AND situacao = 'ativo' ORDER BY curso, inscricao_seq, nome", [$ano]);
$hist = q_todos("SELECT l.acao, l.detalhe, l.criado_em, s.nome quem FROM sel_log l LEFT JOIN sel_usuarios s ON s.id = l.usuario_id WHERE l.acao LIKE 'trocou de curso%' OR l.acao = 'renumerou' ORDER BY l.id DESC LIMIT 12");
$titulo = 'Trocar de curso';
$subtitulo = 'Passe um candidato para outro curso e escolha quem fica com o número de inscrição que ele deixa';
require __DIR__ . '/includes/topo.php';
?>
<form class="sl-gerar2 sl-rem" method="post" id="formRem">
    <?= csrf_campo() ?>
    <div class="sl-gerar2-topo">
        <span class="sl-gerar2-ic"><i class="bi bi-arrow-left-right"></i></span>
        <div><h2>Trocar candidato de curso</h2><p>Só o administrador vê esta tela. As fichas de quem mudar de número voltam para "não impressa".</p></div>
    </div>
    <div class="sl-gerar2-corpo">
        <div class="sl-rem-passo"><span>1</span><div class="flex-grow-1">
            <label class="form-label" for="remAluno"><i class="bi bi-person"></i>Quem vai trocar de curso</label>
            <select class="form-select" id="remAluno" name="aluno" required>
                <option value="">Escolha o candidato…</option>
                <?php $g = null; foreach ($lista as $x): if ($x['curso'] !== $g) { if ($g !== null) echo '</optgroup>'; $g = $x['curso']; echo '<optgroup label="' . e($g) . '">'; } ?>
                <option value="<?= $x['id'] ?>"><?= e(($x['inscricao'] ?: '—') . ' · ' . $x['nome']) ?></option>
                <?php endforeach; if ($g !== null) echo '</optgroup>'; ?>
            </select></div></div>
        <div class="sl-rem-passo"><span>2</span><div class="flex-grow-1">
            <label class="form-label" for="remDest"><i class="bi bi-mortarboard"></i>Para qual curso</label>
            <select class="form-select" id="remDest" name="destino" required><option value="">Escolha o curso…</option><?php foreach (array_keys($cursos) as $cu): ?><option value="<?= e($cu) ?>"><?= e($cu) ?></option><?php endforeach; ?></select>
            <small class="sl-rem-dica" id="remNovo"></small></div></div>
        <div class="sl-rem-passo"><span>3</span><div class="flex-grow-1">
            <label class="form-label"><i class="bi bi-123"></i>E o número que ele deixa no curso antigo?</label>
            <div class="sl-rem-modos">
                <label><input type="radio" name="modo" value="cobrir" checked><span><b>Outro candidato fica com o número</b><small>Escolha abaixo quem cobre a vaga (o último do curso já vem marcado).</small></span></label>
                <label><input type="radio" name="modo" value="vago"><span><b>Deixar o número vago</b><small>Ninguém mais muda de número.</small></span></label>
                <label><input type="radio" name="modo" value="manter"><span><b>Manter o mesmo número</b><small>Só o curso muda; o número continua com a sigla antiga.</small></span></label>
            </div>
            <div id="remCobreBox" class="mt-2">
                <label class="form-label" for="remCobre"><i class="bi bi-person-check"></i>Quem cobre a vaga</label>
                <select class="form-select" id="remCobre" name="cobre"><option value="">Escolha primeiro quem vai trocar de curso</option></select>
            </div></div></div>
        <div class="sl-rem-resumo" id="remResumo" hidden></div>
        <div class="sl-gerar2-acoes"><button class="btn btn-primary sl-gerar2-btn" type="submit" id="remOk" disabled data-titulo="Confirmar a troca de curso?" data-botao="Confirmar" data-confirmar=""><i class="bi bi-check2-circle"></i>Trocar de curso</button></div>
    </div>
</form>

<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-clock-history"></i>Últimas trocas</h2><a class="ms-auto small fw-semibold text-decoration-none" href="atividades.php?a=curso">Ver todas</a></div>
    <?php if (!$hist): ?><div class="sl-vazio"><i class="bi bi-arrow-left-right"></i><b>Nenhuma troca ainda</b></div><?php endif; ?>
    <?php foreach ($hist as $h): ?>
    <div class="sl-ativ"><span class="sl-ativ-ic azul"><i class="bi bi-<?= $h['acao'] === 'renumerou' ? '123' : 'arrow-left-right' ?>"></i></span>
        <div><p><b><?= e($h['quem'] ?? 'Conta excluída') ?></b> <?= e($h['acao']) ?> · <?= e($h['detalhe']) ?></p><small><?= date('d/m/Y \à\s H:i', strtotime($h['criado_em'])) ?></small></div></div>
    <?php endforeach; ?>
</div>
<?php
$prox = []; foreach (array_keys($cursos) as $cu) $prox[$cu] = sel_proxima_inscricao($cu, $ano)[1];
$scripts = '<script>window.REM = ' . json_encode(['alunos' => array_map(fn($x) => ['id' => (int)$x['id'], 'nome' => $x['nome'], 'curso' => $x['curso'], 'insc' => $x['inscricao'], 'seq' => (int)$x['inscricao_seq']], $lista), 'prox' => $prox], JSON_UNESCAPED_UNICODE) . ';</script>
<script>
(function () {
  const R = window.REM, $ = s => document.querySelector(s);
  const al = $("#remAluno"), de = $("#remDest"), co = $("#remCobre"), box = $("#remCobreBox"), res = $("#remResumo"), ok = $("#remOk"), novo = $("#remNovo");
  const esc = t => String(t ?? "").replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;" })[c]);
  const modo = () => document.querySelector("[name=modo]:checked").value;
  function alunoSel() { return R.alunos.find(x => x.id === +al.value); }
  function encherCobre() {
    const a = alunoSel(); co.innerHTML = "";
    if (!a) { co.innerHTML = "<option value=\"\">Escolha primeiro quem vai trocar de curso</option>"; return; }
    const outros = R.alunos.filter(x => x.curso === a.curso && x.id !== a.id).sort((x, y) => y.seq - x.seq);
    if (!outros.length) { co.innerHTML = "<option value=\"\">Não há outro candidato em " + esc(a.curso) + "</option>"; return; }
    outros.forEach((x, i) => co.insertAdjacentHTML("beforeend", "<option value=\"" + x.id + "\">" + esc((x.insc || "—") + " · " + x.nome) + (i === 0 ? " (último do curso)" : "") + "</option>"));
  }
  function atualizar() {
    const a = alunoSel(), d = de.value, m = modo();
    box.hidden = m !== "cobrir";
    novo.textContent = d && m !== "manter" ? "Número no curso novo: " + (R.prox[d] || "—") : "";
    let txt = "", pode = !!(a && d && d !== a.curso);
    if (a && d === a.curso) txt = "<i class=\"bi bi-exclamation-triangle\"></i><span>" + esc(a.nome) + " já está em " + esc(d) + ".</span>";
    else if (pode) {
      const c = R.alunos.find(x => x.id === +co.value);
      if (m === "manter") txt = "<b>" + esc(a.nome) + "</b> vai para <b>" + esc(d) + "</b> e continua com <b>" + esc(a.insc) + "</b>.";
      else {
        txt = "<b>" + esc(a.nome) + "</b>: " + esc(a.insc) + " (" + esc(a.curso) + ") → <b>" + esc(R.prox[d]) + "</b> (" + esc(d) + ").";
        if (m === "cobrir") { if (c) txt += "<br><b>" + esc(c.nome) + "</b>: " + esc(c.insc) + " → <b>" + esc(a.insc) + "</b>."; else pode = false; }
        else txt += "<br>O número " + esc(a.insc) + " fica vago em " + esc(a.curso) + ".";
      }
      txt = "<i class=\"bi bi-info-circle\"></i><span>" + txt + "</span>";
    }
    res.hidden = !txt; res.innerHTML = txt; ok.disabled = !pode;
    ok.dataset.confirmar = res.textContent.trim();
  }
  al.addEventListener("change", () => { encherCobre(); atualizar(); });
  [de, co].forEach(x => x.addEventListener("change", atualizar));
  document.querySelectorAll("[name=modo]").forEach(x => x.addEventListener("change", atualizar));
  atualizar();
})();
</script>';
require __DIR__ . '/includes/rodape.php';
