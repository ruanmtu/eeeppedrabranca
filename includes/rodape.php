    </main>
    <footer class="rodape">
        <div class="rodape-onda" aria-hidden="true"></div>
        <div class="largura rodape-grade">
            <div class="rodape-marca">
                <img src="assets/img/logo-branca.png?v=2" alt="<?= e(ESCOLA['nome']) ?>" width="1757" height="372" loading="lazy">
                <p>Ensino médio integrado à educação profissional. Rede estadual de Escolas de Educação Profissional do Ceará.</p>
            </div>
            <nav class="rodape-col" aria-label="Seleção">
                <h3>Seleção <?= sel_ano() ?></h3>
                <?php foreach ([['grid-1x2', 'Painel', 'inicio.php'], ['people', 'Candidatos', 'candidatos.php'], ['person-plus', 'Novo candidato', 'candidato.php'], ['trophy', 'Classificação', 'classificacao.php']] as [$_ic, $_r, $_h]): ?>
                    <a href="<?= $_h ?>"><span class="rd-i"><i class="bi bi-<?= $_ic ?>"></i></span><?= $_r ?></a>
                <?php endforeach; ?>
            </nav>
            <nav class="rodape-col rodape-fale" aria-label="Fale com a escola">
                <h3>Fale com a escola</h3>
                <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode(ESCOLA['endereco'] . ', ' . ESCOLA['cidade'] . ' - ' . ESCOLA['uf']) ?>" target="_blank" rel="noopener" title="<?= e(ESCOLA['endereco'] . ' · ' . ESCOLA['cidade'] . ' – ' . ESCOLA['uf']) ?>"><span class="rd-i"><i class="bi bi-geo-alt"></i></span>Localização</a>
                <a href="mailto:<?= e(ESCOLA['email']) ?>" title="<?= e(ESCOLA['email']) ?>"><span class="rd-i"><i class="bi bi-envelope"></i></span>E-mail</a>
                <a href="tel:<?= preg_replace('/\D/', '', ESCOLA['telefone']) ?>" title="<?= e(ESCOLA['telefone']) ?>"><span class="rd-i"><i class="bi bi-telephone"></i></span>Contato</a>
                <div class="rodape-atend"><span class="rd-i"><i class="bi bi-clock"></i></span><div><small>Atendimento ao público</small><span>08h às 11h | 13h às 16h</span></div></div>
            </nav>
        </div>
        <div class="rodape-base">
            <div class="largura rodape-base-linha">
                <span>© <?= date('Y') ?> <?= e(ESCOLA['nome']) ?> | Todos os direitos reservados.</span>
                <span class="rodape-dev">Desenvolvido por <a href="https://www.instagram.com/ruanmtu_/" target="_blank" rel="noopener">Ruan Uchoa</a></span>
            </div>
        </div>
    </footer>
</div>
<!-- confirmação de exclusão: qualquer botão com data-confirmar abre esta janela antes de enviar -->
<div class="modal fade sl-modal" id="janelaConfirma" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-body"><div class="sl-modal-ic"><i class="bi bi-trash3"></i></div><h3 id="jcTitulo">Tem certeza?</h3><p id="jcTexto"></p></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-perigo cheio" id="jcOk">Excluir</button></div>
</div></div></div>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
(() => {
  /* procurar no menu: esconde os itens que não combinam (e os grupos que ficarem vazios) */
  const sa = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const mf = document.getElementById('menuFiltro');
  mf && mf.addEventListener('input', () => { const q = sa(mf.value.trim());
    document.querySelectorAll('.mg-itens').forEach(g => { let algum = false;
      g.querySelectorAll('.mg-item').forEach(a => { const ok = !q || sa(a.textContent).includes(q); a.hidden = !ok; algum = algum || ok; });
      g.hidden = !algum; const t = g.previousElementSibling; if (t && t.classList.contains('mg-grupo')) t.hidden = !algum; }); });
  /* mantém a sessão viva enquanto a pessoa usa a página (preencher um candidato pode levar bastante tempo) */
  let mexeu = Date.now(); ['keydown', 'click', 'input', 'touchstart'].forEach(t => addEventListener(t, () => mexeu = Date.now(), { passive: true, capture: true }));
  setInterval(() => { if (Date.now() - mexeu < 30 * 60000) fetch('manter.php', { credentials: 'same-origin', cache: 'no-store' }).catch(() => {}); }, 4 * 60000);
  /* botão da impressora: baixa a ficha em PDF direto no computador (sem abrir aba) */
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-baixar]'); if (!a || e.ctrlKey || e.metaKey) return;
    e.preventDefault(); if (a.dataset.baixando) return; a.dataset.baixando = '1';
    const ic = a.querySelector('i'), ic0 = ic ? ic.className : ''; if (ic) ic.className = 'bi bi-hourglass-split';
    const fr = document.createElement('iframe'); fr.setAttribute('aria-hidden', 'true'); fr.tabIndex = -1;
    fr.style.cssText = 'position:fixed;left:-12000px;top:0;width:1000px;height:1500px;border:0;';
    const fim = () => { window.removeEventListener('message', ouvir); clearTimeout(t); fr.remove(); delete a.dataset.baixando; if (ic) ic.className = ic0; };
    const ouvir = ev => {
      if (ev.origin !== location.origin || ev.source !== fr.contentWindow || !ev.data || !ev.data.selFicha) return;
      if (ev.data.ok) { const u = URL.createObjectURL(new Blob([ev.data.bytes], { type: 'application/pdf' })), l = document.createElement('a'); l.href = u; l.download = ev.data.nome || 'ficha.pdf'; document.body.appendChild(l); l.click(); l.remove(); setTimeout(() => URL.revokeObjectURL(u), 4000);
        const g = a.closest('[data-imp]'); if (g && !g.classList.contains('impresso')) marcarImpressa(g, true); }
      else alert('Não deu para gerar o PDF da ficha: ' + (ev.data.erro || 'erro desconhecido') + '. Tente de novo.');
      fim();
    };
    const t = setTimeout(() => { alert('A ficha demorou demais para gerar. Tente de novo.'); fim(); }, 60000);
    window.addEventListener('message', ouvir);
    fr.src = a.href + (a.href.includes('?') ? '&' : '?') + 'baixar=1'; document.body.appendChild(fr);
  });
  /* ficha impressa: a impressora fica verde sozinha quando a ficha é baixada (branca = ainda não impressa) */
  async function marcarImpressa(g, marcar) {
    const f = new FormData(); f.append('csrf', document.querySelector('meta[name=csrf]').content); f.append('id', g.dataset.imp); f.append('marcar', marcar ? '1' : '0'); f.append('tipo', g.dataset.tipo || 'ficha');
    try { const r = await (await fetch('impressa.php', { method: 'POST', body: f, credentials: 'same-origin' })).json(); if (!r.ok) throw 0;
      g.classList.toggle('impresso', r.impresso); const p = g.querySelector('.sl-imprimir');
      const oque = g.dataset.tipo === 'matricula' ? 'Matrícula' : 'Ficha';
      p.title = r.impresso ? `${oque} impressa em ${r.quando} · baixar de novo` : `Baixar ${oque === 'Ficha' ? 'a ficha' : 'os documentos de matrícula'} (PDF)`;
    } catch (e) { alert('Não deu para marcar a ficha como impressa. Recarregue a página e tente de novo.'); }
  }
  /* "/" vai para a busca */
  addEventListener('keydown', e => { if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); const b = document.getElementById('buscaGeral'); b && b.focus(); } });
  /* confirmação bonita para excluir (data-confirmar="texto"; data-titulo e data-botao opcionais) */
  let alvo = null; const jan = document.getElementById('janelaConfirma'), modal = jan && window.bootstrap ? new bootstrap.Modal(jan) : null;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-confirmar]'); if (!b || !modal || b.dataset.confirmado) return;
    e.preventDefault(); alvo = b;
    document.getElementById('jcTitulo').textContent = b.dataset.titulo || 'Tem certeza?';
    document.getElementById('jcTexto').textContent = b.dataset.confirmar;
    document.getElementById('jcOk').textContent = b.dataset.botao || 'Excluir';
    modal.show();
  });
  document.getElementById('jcOk') && document.getElementById('jcOk').addEventListener('click', () => {
    if (!alvo) return; alvo.dataset.confirmado = '1'; modal.hide();
    if (alvo.form) { if (alvo.name) { const h = document.createElement('input'); h.type = 'hidden'; h.name = alvo.name; h.value = alvo.value; alvo.form.appendChild(h); } alvo.form.noValidate = true; alvo.form.submit(); } else if (alvo.href) location.href = alvo.href;
  });
})();
</script>
<?= $scripts ?? '' ?>
</body>
</html>
