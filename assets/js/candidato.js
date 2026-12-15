/* Tela do candidato: preenchimento pelo modelo da IA (JSON), tabela de notas e média ao vivo.
   O sistema não lê documentos: a leitura é feita fora, na IA da escola. */
const $ = s => document.querySelector(s);
const num = v => { v = String(v).trim().replace(',', '.'); if (v === '' || isNaN(v)) return null; let n = parseFloat(v); if (n > 10 && n <= 100) n /= 10; return n >= 0 && n <= 10 ? n : NaN; };
const br = (v, c = 2) => v === null || isNaN(v) ? '—' : v.toFixed(c).replace('.', ',');

/* ---------- média ao vivo ---------- */
function media() {
  /* média de cada disciplina = soma do 6º ao 9º ÷ 4 (ano sem nota conta zero); média geral = média das disciplinas */
  let soma = 0, qtd = 0; const anos = { 6: [0, 0], 7: [0, 0], 8: [0, 0], 9: [0, 0] }, discs = new Set();
  const chave = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  document.querySelectorAll('#t68 tbody tr').forEach(tr => {
    const d = tr.querySelector('[name="d68[]"]').value; if (!d.trim()) return;
    ['6', '7', '8'].forEach((a, i) => { const inp = tr.querySelectorAll('.nota')[i], v = num(inp.value); inp.classList.toggle('erro', Number.isNaN(v)); if (v !== null && !isNaN(v)) { soma += v; qtd++; anos[a][0] += v; anos[a][1]++; discs.add(chave(d)); } });
  });
  document.querySelectorAll('#t9 tbody tr').forEach(tr => {   // 9º ano: uma média por disciplina
    const inp = tr.querySelector('.nota'), m = num(inp.value), d = tr.querySelector('[name="d9[]"]').value; inp.classList.toggle('erro', Number.isNaN(m));
    if (m !== null && !isNaN(m) && d.trim()) { soma += m; qtd++; anos[9][0] += m; anos[9][1]++; discs.add(chave(d)); }
  });
  $('#mGeral').textContent = discs.size ? br(soma / (4 * discs.size), 5) : '—';
  for (const a in anos) $('#mA' + a).textContent = anos[a][1] ? br(anos[a][0] / anos[a][1]) : '—';
  $('#mQtd').textContent = qtd;
}
document.addEventListener('input', e => { if (e.target.closest('.sl-notas')) media(); });
document.addEventListener('click', e => {
  const rm = e.target.closest('.sl-rm'); if (rm) { rm.closest('tr').remove(); media(); }
  const add = e.target.closest('[data-add]'); if (add) novaLinha(add.dataset.add, '').querySelector('input').focus();
});
function novaLinha(tab, disc) {
  const tb = document.querySelector('#' + tab + ' tbody'), mod = tb.querySelector('tr');
  const tr = mod ? mod.cloneNode(true) : null;
  tr.querySelectorAll('input').forEach(i => i.value = ''); tr.querySelector('input').value = disc;
  const m = tr.querySelector('.m9'); if (m) m.textContent = '—';
  tb.appendChild(tr); return tr;
}
media();

/* ---------- CPF ---------- */
function cpfOk(c) { c = c.replace(/\D/g, ''); if (c.length !== 11 || /^(\d)\1+$/.test(c)) return false; for (let t = 9; t < 11; t++) { let s = 0; for (let i = 0; i < t; i++) s += +c[i] * (t + 1 - i); if (+c[t] !== ((10 * s) % 11) % 10) return false; } return true; }
const cpf = $('#cpf');
cpf.addEventListener('input', () => {
  let d = cpf.value.replace(/\D/g, '').slice(0, 11);
  cpf.value = d.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
  cpf.classList.toggle('is-invalid', d.length === 11 && !cpfOk(d));
});
/* cota de bairro marcada sozinha */
const semAc = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ');
function conferirBairro() {
  const t = ' ' + semAc($('#bairro').value + ' ' + $('#endereco').value) + ' ';
  const ok = (window.SEL_BAIRROS || []).some(b => t.includes(' ' + semAc(b).trim() + ' '));
  /* mora no residência na região da escola: marca "Residência na região da escola" (quem tem deficiência concorre pela vaga de PCD) */
  if (ok && !$('[name="deficiente"][value="sim"]').checked) { $('#cotaBairro').checked = true; conferirBairro.marcou = true; }   // PcD escolhe a cota
}
/* estudante com deficiência: abre os tipos (rede e concorrência continuam: ele concorre na PcD e na opção escolhida) */
function ajustarDeficiencia() {
  const sim = $('[name="deficiente"][value="sim"]').checked;
  $('#tiposDef').hidden = !sim; $('#concPcd').hidden = !sim;
  /* uma cota só: com deficiência escolhe entre Cota PcD e Região da escola; sem deficiência, entre Ampla e Região da escola */
  $('#opPcd').hidden = !sim; $('#opAmpla').hidden = sim;
  const conc = document.querySelector('[name="concorrencia"]:checked');
  if (sim && conc && conc.value === 'ampla') { conc.checked = false; $('[name="concorrencia"][value="pcd"]').checked = true; }
  if (!sim && conc && conc.value === 'pcd') conc.checked = false;
  if (!sim) document.querySelectorAll('[name="deficiencias[]"]').forEach(x => { x.checked = false; });
}
document.querySelectorAll('[name="deficiente"]').forEach(x => x.addEventListener('change', ajustarDeficiencia));
ajustarDeficiencia();
['bairro', 'endereco'].forEach(k => $('#' + k).addEventListener('change', conferirBairro));

/* ---------- preenchimento automático (modelo da IA) ---------- */
const virg = v => String(v).replace('.', ',');
/* o que o modelo da IA preencheu: para o botão Desfazer */
const preenchidos = {}; let quem = null;
function registra(inp) { if (quem) (preenchidos[quem] ??= new Map()).set(inp, inp.type === 'checkbox' || inp.type === 'radio' ? true : inp.value); }
function desfazer(k) {
  const m = preenchidos[k]; if (!m) return;
  for (const [inp, v] of m) {
    if (inp.type === 'checkbox' || inp.type === 'radio') { inp.checked = false; continue; }
    if (inp.value === v || !v) inp.value = '';          // só apaga o que continua como a leitura deixou
    limparMarca(inp); inp.classList.remove('sl-lido');
  }
  delete preenchidos[k];
  cpf.dispatchEvent(new Event('input')); media();
}
function limparMarca(inp) { if (inp.dataset.ph0 === undefined) inp.dataset.ph0 = inp.placeholder; const sg = inp.parentNode && inp.parentNode.querySelector('.sl-sug'); if (sg) sg.remove(); inp.classList.remove('sl-digitar'); delete inp.dataset.sugestao; inp.placeholder = inp.dataset.ph0; inp.title = ''; }

const CAMPOS = [['nome', 'nome'], ['cpf', 'CPF'], ['nascimento', 'nascimento'], ['sexo', 'sexo'], ['mae', 'mãe'], ['pai', 'pai'], ['naturalidade', 'naturalidade'],
  ['titular', 'titular'], ['telefone_resp', 'telefone do responsável'], ['telefone', 'telefone do estudante'], ['endereco', 'endereço'], ['cep', 'CEP'], ['bairro', 'bairro'], ['cidade', 'cidade'], ['email', 'e-mail'], ['escola_origem', 'escola']];
/* avisa se sair sem salvar */
let sujo = false; document.getElementById('fCand').addEventListener('input', () => sujo = true);
document.getElementById('fCand').addEventListener('submit', () => sujo = false);
addEventListener('beforeunload', e => { if (sujo) { e.preventDefault(); e.returnValue = ''; } });

/* nomes e endereço sempre em letra maiúscula, também quando digitados */
document.querySelectorAll('.maiusc').forEach(i => i.addEventListener('input', () => { const p = i.selectionStart; i.value = i.value.toUpperCase(); try { i.setSelectionRange(p, p); } catch (e) {} }));

/* ---------- cadastro em etapas ----------
 * Uma janela por vez (1 Documento … 5 Curso e cotas). "Avançar" confere os campos obrigatórios da janela e vai para a
 * próxima; o que já foi preenchido aparece em cima, só para ver (não dá para editar ali). Para mudar, "Voltar". */
(function etapas() {
  const form = $('#fCand'), nav = $('#etapas'), resumo = $('#resumoEtapas');
  if (!form || !nav) return;
  const blocos = [...form.querySelectorAll('[data-etapa]')];
  const titulos = {}; blocos.forEach(b => { if (b.dataset.titulo) titulos[b.dataset.etapa] = b.dataset.titulo; });
  const total = Object.keys(titulos).length;
  const bVoltar = $('#etVoltar'), bAvancar = $('#etAvancar'), txt = $('#etTxt');
  let atual = 1;
  nav.innerHTML = Object.entries(titulos).map(([n, t]) => `<button type="button" class="sl-etapa" data-ir="${n}"><span>${n}</span><b>${t}</b></button>`).join('<i class="sl-etapa-linha"></i>');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const secao = n => blocos.find(b => b.dataset.etapa === String(n) && b.dataset.titulo);

  /* resumo (só leitura) de uma etapa já preenchida */
  function resumoDe(n) {
    const sec = secao(n), itens = [];
    sec.querySelectorAll('input, select, textarea').forEach(el => {
      if (el.type === 'file' || el.type === 'hidden' || el.closest('.sl-notas')) return;
      const lab = el.id && sec.querySelector(`label[for="${el.id}"]`);
      if (el.type === 'radio') {
        if (!el.checked) return;
        if (el.name === 'curso') { itens.push(['Curso técnico', el.value]); itens.push(['Nº de inscrição', $('#inscNum').textContent + ($('#inscBox').classList.contains('previa') ? ' (confirmado ao salvar)' : '')]); }
        else itens.push([{ deficiente: 'Estudante com deficiência', rede: 'Tipo de rede', concorrencia: 'Concorrência' }[el.name] || el.name, el.closest('label').querySelector('b').textContent]);
        return;
      }
      if (el.type === 'checkbox') { if (el.checked && el.name === 'deficiencias[]') { const u = itens.find(i => i[0] === 'Deficiência'); const t = el.value; if (u) u[1] += ', ' + t; else itens.push(['Deficiência', t]); } return; }
      let v = el.tagName === 'SELECT' ? (el.value ? el.options[el.selectedIndex].text : '') : el.value.trim();
      if (el.type === 'date' && v) v = v.split('-').reverse().join('/');
      if (lab && v) itens.push([lab.textContent.replace(/\(.*\)/, '').trim(), v]);
    });
    sec.querySelectorAll('.sl-notas tbody tr').forEach(tr => {
      const ins = [...tr.querySelectorAll('input')], d = ins[0].value.trim(), ns = ins.slice(1).map(i => i.value.trim());
      if (d && ns.some(Boolean)) itens.push([d, ns.map(x => x || '—').join(' · ')]);
    });
    if (n === 1) { const c = itens.find(i => i[0] === 'Concorrência'); if (c && c[1] !== 'Ampla concorrência') c[1] += ' + ampla da rede'; }
    return `<div class="sl-feito-card"><div class="sl-feito-cab"><span><i class="bi bi-check-circle-fill"></i>${n} · ${esc(titulos[n])}</span><button type="button" class="btn btn-sm btn-light" data-ir="${n}"><i class="bi bi-pencil me-1"></i>Voltar e editar</button></div>`
      + (itens.length ? `<dl>${itens.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>` : '<p class="text-secondary small mb-0">Nada preenchido nesta etapa.</p>') + '</div>';
  }
  function mostrar(n, rolar = true) {
    atual = Math.max(1, Math.min(total, n));
    blocos.forEach(b => { b.hidden = !b.dataset.etapa.split(',').includes(String(atual)); });
    nav.querySelectorAll('.sl-etapa').forEach(b => { const i = +b.dataset.ir; b.classList.toggle('atual', i === atual); b.classList.toggle('feito', i < atual); b.disabled = i > atual; });
    resumo.innerHTML = Array.from({ length: atual - 1 }, (_, i) => resumoDe(i + 1)).join('');
    bVoltar.hidden = atual === 1; bAvancar.hidden = atual === total;
    form.querySelectorAll('.sl-so-final').forEach(b => { b.hidden = atual !== total; });
    txt.textContent = `Etapa ${atual} de ${total}`;
    if (rolar) window.scrollTo({ top: 0, behavior: 'smooth' });
  }
  /* campos obrigatórios e CPF inválido da janela atual */
  function confere(n) {
    const sec = secao(n);
    /* escolhas obrigatórias da ficha, com recado simples */
    const falta = (nome, msg) => { const g = sec.querySelectorAll(`[name="${nome}"]`); if (!g.length || [...g].some(x => x.checked)) return false; const b = g[0].closest('.sl-bloco') || g[0].closest('div'); b.scrollIntoView({ block: 'center' }); b.classList.add('falta'); setTimeout(() => b.classList.remove('falta'), 1600); alert(msg); return true; };
    if (n === 1) {
      if (falta('curso', 'Escolha o curso técnico do estudante.')) return false;
      if (falta('deficiente', 'Responda: o estudante tem deficiência? (Sim ou Não)')) return false;
      if ($('[name="deficiente"][value="sim"]').checked && falta('deficiencias[]', 'Marque qual é a deficiência do estudante.')) return false;
      if (falta('rede', 'Escolha o tipo de rede: pública ou privada.')) return false;
      if (falta('concorrencia', 'Escolha a concorrência: ampla ou residência na região da escola.')) return false;
    }
    for (const el of sec.querySelectorAll('input[required], select[required]')) {
      if (el.type === 'radio') continue;
      if (!el.checkValidity()) { el.reportValidity(); el.focus(); return false; }
    }
    const ruim = sec.querySelector('.is-invalid');
    if (ruim) { ruim.focus(); return confirm('Há um campo marcado em vermelho nesta etapa. Avançar mesmo assim?'); }
    return true;
  }
  bAvancar.addEventListener('click', () => { if (confere(atual)) mostrar(atual + 1); });
  bVoltar.addEventListener('click', () => mostrar(atual - 1));
  document.addEventListener('click', e => { const b = e.target.closest('[data-ir]'); if (b && +b.dataset.ir < atual) mostrar(+b.dataset.ir); });
  /* Enter num campo não envia o formulário antes da última etapa: avança */
  form.addEventListener('keydown', e => {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'BUTTON' || atual === total) return;
    e.preventDefault(); if (confere(atual)) mostrar(atual + 1);
  });
  /* curso é obrigatório: se tentarem salvar sem curso, avisa na etapa 5 */
  form.addEventListener('submit', e => {
    if (e.submitter && e.submitter.value === 'excluir') return;
    if (!form.querySelector('[name="curso"]:checked')) { e.preventDefault(); mostrar(1, false); alert('Escolha o curso do candidato.'); }
  });
  mostrar(1, false);
})();

/* ---------- número de inscrição: aparece assim que o curso é escolhido ---------- */
(function inscricao() {
  const num = $('#inscNum'), dica = $('#inscDica'), box = $('#inscBox'); if (!num) return;
  const ja = window.SEL_INSC, prox = window.SEL_PROX || {};
  function mostra() {
    const r = document.querySelector('[name="curso"]:checked');
    box.classList.remove('previa', 'ok');
    if (!r) { num.textContent = '—'; dica.textContent = 'escolha o curso'; return; }
    if (ja && ja.inscricao && ja.curso === r.value) { num.textContent = ja.inscricao; dica.textContent = 'número deste candidato'; box.classList.add('ok'); return; }
    num.textContent = prox[r.value] || '—'; box.classList.add('previa');
    dica.textContent = ja ? 'novo número (curso trocado) · confirmado ao salvar' : 'confirmado ao salvar';
  }
  document.querySelectorAll('[name="curso"]').forEach(r => r.addEventListener('change', mostra));
  mostra();
})();

/* ---------- preencher com a IA: o sistema não lê nada; só coloca nos campos o que a IA da escola devolveu ---------- */
(function preencherComIA() {
  const caixa = $('#iaTexto'); if (!caixa) return;
  const st = $('#iaStatus'), btDesf = $('#iaDesfazer');
  const chave = k => semAc(String(k)).trim().replace(/ /g, '_');
  /* nomes que a IA pode usar para cada campo */
  const APELIDOS = {
    nome: ['nome', 'nome_estudante', 'nome_do_estudante', 'estudante', 'nome_completo', 'aluno', 'nome_aluno'], cpf: ['cpf', 'cpf_estudante'],
    nascimento: ['nascimento', 'data_nascimento', 'data_de_nascimento', 'dt_nascimento'], sexo: ['sexo', 'genero'], naturalidade: ['naturalidade', 'natural_de'],
    mae: ['mae', 'nome_mae', 'nome_da_mae', 'filiacao_mae'], pai: ['pai', 'nome_pai', 'nome_do_pai', 'filiacao_pai'], telefone_resp: ['telefone_responsavel', 'telefone_do_responsavel', 'telefone_resp', 'fone_responsavel', 'celular_responsavel', 'contato_responsavel'],
    telefone: ['telefone_estudante', 'telefone_do_estudante', 'telefone_aluno', 'celular_estudante', 'telefone', 'celular', 'fone', 'contato'],
    email: ['email', 'e_mail'], escola_origem: ['escola_origem', 'escola_de_origem', 'escola'], titular: ['titular_comprovante', 'titular', 'titular_do_comprovante'],
    endereco: ['endereco', 'logradouro', 'rua'], bairro: ['bairro'], cidade: ['cidade', 'municipio'], cep: ['cep'],
  };
  /* junta objetos aninhados (estudante, endereço…) num nível só */
  function achatar(o, out = {}) { for (const [k, v] of Object.entries(o || {})) { const c = chave(k); if (c === 'notas') out.notas = v; else if (v && typeof v === 'object' && !Array.isArray(v)) achatar(v, out); else if (!(c in out) || out[c] === '' || out[c] === null) out[c] = v; } return out; }
  /* limpa o que alguns aplicativos de IA põem ao copiar a resposta como texto formatado: espaços em código HTML
     (&#x20;, &nbsp;…), barra invertida no fim da linha (quebra de linha do markdown) e barras antes de _ * [ ] # etc. */
  function limparColado(t) {
    const ent = { nbsp: ' ', quot: '"', amp: '&', lt: '<', gt: '>', apos: "'", '#39': "'" };
    return String(t || '')
      .replace(/&#x([0-9a-f]+);/gi, (_, h) => String.fromCodePoint(parseInt(h, 16)))
      .replace(/&#(\d+);/g, (_, d) => String.fromCodePoint(parseInt(d, 10)))
      .replace(/&(nbsp|quot|amp|lt|gt|apos);/gi, (_, n) => ent[n.toLowerCase()])
      .replace(/[\u00a0\u2007\u202f]/g, ' ')
      .replace(/\\[ \t]*(?=\r?\n|$)/g, '')
      .replace(/\\([_*\[\]#()>+\-.!`|~{}])/g, '$1')
      .replace(/^[ \t]+$/gm, '');
  }
  function lerJSON(t) {
    t = limparColado(t).replace(/```(json)?/gi, '').trim();
    const a = t.indexOf('{'), b = t.lastIndexOf('}'); if (a < 0 || b <= a) throw new Error('Não achei o modelo: a resposta da IA precisa ter o bloco que começa com { e termina com }.');
    try { return JSON.parse(t.slice(a, b + 1)); }
    catch (e) { try { return JSON.parse(t.slice(a, b + 1).replace(/,\s*([}\]])/g, '$1').replace(/[“”]/g, '"')); } catch (e2) { throw new Error('O modelo colado está incompleto ou com erro de formato. Copie de novo a resposta inteira da IA.'); } }
  }
  const texto = v => v === null || v === undefined ? '' : String(v).trim();
  const data = v => { v = texto(v); let m = v.match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/); if (m) return `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`; m = v.match(/^(\d{4})-(\d\d)-(\d\d)/); return m ? `${m[1]}-${m[2]}-${m[3]}` : ''; };
  const simNao = v => { const s = semAc(texto(v)).trim(); return v === true || ['sim', 's', 'true', 'yes'].includes(s) ? 'sim' : v === false || ['nao', 'n', 'false', 'no'].includes(s) ? 'nao' : ''; };
  /* disciplinas: nome do sistema para cada jeito de escrever */
  const DISC = { 'lingua portuguesa': 'Língua Portuguesa', portugues: 'Língua Portuguesa', 'l portuguesa': 'Língua Portuguesa', matematica: 'Matemática', ciencias: 'Ciências', 'ciencias naturais': 'Ciências',
    historia: 'História', geografia: 'Geografia', arte: 'Arte', artes: 'Arte', 'educacao fisica': 'Educação Física', 'ed fisica': 'Educação Física', 'lingua inglesa': 'Língua Inglesa', ingles: 'Língua Inglesa',
    'l inglesa': 'Língua Inglesa', 'lingua estrangeira ingles': 'Língua Inglesa', 'ensino religioso': 'Ensino Religioso (Ética)', religiao: 'Ensino Religioso (Ética)', 'etica e cidadania': 'Ensino Religioso (Ética)', etica: 'Ensino Religioso (Ética)', 'ensino religioso etica': 'Ensino Religioso (Ética)' };
  const nomeDisc = d => { const k = semAc(d).trim(); return DISC[k] || (/religi|\betica\b/.test(k) ? 'Ensino Religioso (Ética)' : /ingl/.test(k) ? 'Língua Inglesa' : String(d).trim()); };
  const ANO = k => { const m = String(k).match(/[6-9]/); return m ? m[0] : null; };
  /* aceita {"6": {disc: nota}} ou {disc: {"6": nota}} */
  function notasPorAno(n) {
    const r = { 6: {}, 7: {}, 8: {}, 9: {} }; if (!n || typeof n !== 'object') return r;
    const anoPrimeiro = Object.keys(n).some(k => ANO(k) && /^\D{0,3}[6-9]/.test(k.trim()));
    for (const [k, v] of Object.entries(n)) {
      if (!v || typeof v !== 'object') continue;
      if (anoPrimeiro) { const a = ANO(k); if (a) for (const [d, x] of Object.entries(v)) r[a][nomeDisc(d)] = x; }
      else for (const [a0, x] of Object.entries(v)) { const a = ANO(a0); if (a) r[a][nomeDisc(k)] = x; }
    }
    return r;
  }
  const notaOk = v => { if (v === null || v === undefined || texto(v) === '') return null; let x = parseFloat(String(v).replace(',', '.')); if (isNaN(x)) return NaN; return x >= 0 && x <= 10 ? Math.round(x * 100) / 100 : NaN; };
  function linha(tab, campo, disc) {
    return [...document.querySelectorAll(`#${tab} tbody tr`)].find(t => semAc(t.querySelector(`[name="${campo}"]`).value).trim() === semAc(disc).trim()) || novaLinha(tab, disc);
  }
  function brilhar(inp) { inp.classList.add('sl-lido'); setTimeout(() => inp.classList.remove('sl-lido'), 2500); }
  function marcarRadio(nome, valor) { const r = document.querySelector(`[name="${nome}"][value="${valor}"]`); if (!r) return false; r.checked = true; registra(r); r.dispatchEvent(new Event('change', { bubbles: true })); return true; }

  function aplicar(bruto) {
    const j = lerJSON(bruto), d = achatar(j), avisos = [], feitos = [];
    if (preenchidos.ia) desfazer('ia');
    quem = 'ia';
    try {
      for (const [campo, nomes] of Object.entries(APELIDOS)) {
        const k = nomes.find(n => texto(d[n]) !== ''); if (!k) continue;
        const inp = $('#' + campo); if (!inp) continue;
        let v = texto(d[k]);
        if (campo === 'nascimento') { v = data(v); if (!v) { avisos.push('data de nascimento em formato desconhecido'); continue; } }
        if (campo === 'sexo') { const s = semAc(v); v = s.startsWith('f') ? 'Feminino' : s.startsWith('m') ? 'Masculino' : ''; if (!v) continue; }
        limparMarca(inp); inp.value = inp.classList.contains('maiusc') ? v.toUpperCase() : v; registra(inp); brilhar(inp);
        feitos.push(CAMPOS.find(c => c[0] === campo)?.[1] || campo);
      }
      cpf.dispatchEvent(new Event('input'));
      if ($('#cpf').value && !cpfOk($('#cpf').value)) avisos.push('<b>o CPF não é válido</b>: confira os números no documento');
      /* curso */
      const cu = texto(d.curso);
      if (cu) { const r = [...document.querySelectorAll('[name="curso"]')].find(x => semAc(x.value).trim() === semAc(cu).trim() || semAc(x.value).startsWith(semAc(cu).trim()));
        if (r) { r.checked = true; registra(r); r.dispatchEvent(new Event('change', { bubbles: true })); feitos.push('curso'); } else avisos.push(`curso "${cu}" não existe no sistema: escolha na etapa 1`); }
      /* deficiência */
      const def = simNao(d.deficiente ?? d.tem_deficiencia ?? d.deficiencia ?? d.pcd);
      if (def) { marcarRadio('deficiente', def); feitos.push('deficiência');
        if (def === 'sim') { const tipos = [].concat(d.deficiencias || d.deficiencia_tipos || d.tipos_deficiencia || []).map(t => semAc(texto(t)).trim()); let ok = 0;
          document.querySelectorAll('[name="deficiencias[]"]').forEach(x => { if (tipos.some(t => t && (semAc(x.value).trim() === t || semAc(x.value).includes(t)))) { x.checked = true; registra(x); ok++; } });
          if (!ok) avisos.push('marque o tipo de deficiência na etapa 1'); } }
      /* rede */
      const rede = semAc(texto(d.rede || d.tipo_de_rede || d.tipo_rede)).trim();
      if (rede) { if (marcarRadio('rede', rede.startsWith('pub') ? 'publica' : rede.startsWith('priv') || rede.startsWith('part') ? 'privada' : '')) feitos.push('rede'); else avisos.push('rede não reconhecida: escolha pública ou privada'); }
      ajustarDeficiencia();
      /* concorrência: região da escola pelo bairro (lista da escola); se a IA disse, vale o que ela disse */
      const conc = semAc(texto(d.concorrencia)).trim();
      if (conc) marcarRadio('concorrencia', conc.startsWith('terr') || conc.includes('bairro') ? 'territorio' : conc.includes('pcd') || conc.includes('defic') ? 'pcd' : 'ampla');
      conferirBairro();
      if (!document.querySelector('[name="concorrencia"]:checked') && def === 'nao') marcarRadio('concorrencia', 'ampla');
      /* notas */
      const N = notasPorAno(d.notas || j.notas); let qn = 0, fora = [];
      for (const a of ['6', '7', '8']) for (const [disc, v0] of Object.entries(N[a])) {
        const v = notaOk(v0); if (v === null) continue; if (isNaN(v)) { fora.push(`${disc} (${a}º)`); continue; }
        const inp = linha('t68', 'd68[]', disc).querySelectorAll('.nota')[+a - 6]; limparMarca(inp); inp.value = virg(v); registra(inp); brilhar(inp); qn++;
      }
      for (const [disc, v0] of Object.entries(N['9'])) {
        const v = notaOk(v0); if (v === null) continue; if (isNaN(v)) { fora.push(`${disc} (9º)`); continue; }
        const inp = linha('t9', 'd9[]', disc).querySelector('.nota'); limparMarca(inp); inp.value = virg(v); registra(inp); brilhar(inp); qn++;
      }
      if (fora.length) avisos.push(`nota fora de 0 a 10, não usada: ${fora.join(', ')}`);
      /* notas em que a própria IA ficou em dúvida (8 ou 9, por exemplo): ficam em laranja para conferir */
      const duv = [];
      for (const x of [].concat(j.duvidas || d.duvidas || [])) {
        if (!x || typeof x !== 'object') continue; const a = ANO(x.ano), disc = nomeDisc(texto(x.disciplina)); if (!a || !disc) continue;
        const tab = a === '9' ? 't9' : 't68', campo = a === '9' ? 'd9[]' : 'd68[]';
        const tr = [...document.querySelectorAll(`#${tab} tbody tr`)].find(t => semAc(t.querySelector(`[name="${campo}"]`).value).trim() === semAc(disc).trim()); if (!tr) continue;
        const inp = a === '9' ? tr.querySelector('.nota') : tr.querySelectorAll('.nota')[+a - 6]; if (!inp) continue;
        inp.classList.add('sl-digitar'); inp.title = `A IA ficou em dúvida${texto(x.pode_ser) ? ': pode ser ' + virg(texto(x.pode_ser)) : ''}. Confira no documento.`;
        duv.push(`${disc} ${a}º (${texto(x.lido) ? virg(texto(x.lido)) : '?'}${texto(x.pode_ser) ? ' ou ' + virg(texto(x.pode_ser)) : ''})`);
      }
      if (duv.length) avisos.push(`<b>a IA ficou em dúvida</b> nestas notas, em laranja: ${duv.join(', ')}`);
      media();
      st.hidden = false; st.classList.toggle('erro', !feitos.length && !qn);
      st.innerHTML = `<i class="bi bi-${feitos.length || qn ? 'check-circle' : 'exclamation-triangle'}"></i><span>${feitos.length ? `Preenchido: <b>${feitos.join(', ')}</b>.` : 'Nenhum dado pessoal no modelo.'} ${qn ? `<b>${qn} notas</b> colocadas.` : 'Nenhuma nota no modelo.'}${avisos.length ? ` <b>Atenção:</b> ${avisos.join('; ')}.` : ''} Os campos preenchidos piscam em verde. <b>Confira tudo com os documentos antes de salvar.</b></span>`;
      btDesf.hidden = false;
    } finally { quem = null; }
  }
  /* ao colar, a caixa já mostra o modelo limpo */
  caixa.addEventListener('paste', () => setTimeout(() => { const l = limparColado(caixa.value); if (l !== caixa.value) caixa.value = l; }, 0));
  $('#iaPreencher').addEventListener('click', () => {
    try { aplicar(caixa.value); } catch (e) { st.hidden = false; st.classList.add('erro'); st.innerHTML = `<i class="bi bi-exclamation-triangle"></i><span>${e.message}</span>`; }
  });
  btDesf.addEventListener('click', () => { desfazer('ia'); document.querySelectorAll('[name="concorrencia"],[name="rede"],[name="deficiente"],[name="curso"]').forEach(x => x.dispatchEvent(new Event('change', { bubbles: true }))); ajustarDeficiencia(); btDesf.hidden = true; st.hidden = false; st.classList.remove('erro'); st.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i><span>Desfeito: os campos que a IA tinha preenchido foram limpos.</span>'; });
  $('#iaCopiar').addEventListener('click', async () => {
    const t = $('#iaInstrucao').value, b = $('#iaCopiar');
    try { await navigator.clipboard.writeText(t); } catch (e) { const x = document.createElement('textarea'); x.value = t; document.body.appendChild(x); x.select(); document.execCommand('copy'); x.remove(); }
    b.innerHTML = '<i class="bi bi-check2"></i>Instrução copiada'; setTimeout(() => b.innerHTML = '<i class="bi bi-clipboard"></i>Copiar instrução para a IA', 2500);
  });
})();
