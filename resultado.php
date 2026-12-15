<?php
/* Resultado preliminar / final no modelo divulgado pela escola. Abre numa aba só com o documento (como um PDF):
   Ctrl+P imprime ou salva em PDF. As opções (curso, aviso, data, quem assina) são escolhidas na Classificação. */
require __DIR__ . '/includes/base.php';
require __DIR__ . '/includes/impressao.php';
$u = exigir_login();
$cursos = sel_cursos();

/* vindo da Classificação: guarda o aviso / quem assina como padrão e abre o documento */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $tipoP = ($_POST['tipo'] ?? '') === 'final' ? 'final' : 'preliminar';
    if (($u['papel'] ?? '') === 'admin') {
        $doc = json_decode((string)cfg('documento', ''), true) ?: [];
        foreach (['assinante', 'cargo'] as $k) if (isset($_POST[$k])) $doc[$k] = trim(mb_substr((string)$_POST[$k], 0, 120));
        if (isset($_POST['aviso'])) $doc['aviso_' . $tipoP] = trim(mb_substr((string)$_POST['aviso'], 0, 200));
        if (preg_match('/^\d{4}-\d\d-\d\d$/', (string)($_POST['data'] ?? ''))) $doc['data'] = $_POST['data'];   // última data usada volta na próxima vez
        cfg_gravar('documento', json_encode($doc, JSON_UNESCAPED_UNICODE));
    }
    redirecionar('resultado.php?' . http_build_query(array_intersect_key($_POST, array_flip(['curso', 'tipo', 'data', 'aviso', 'assinante', 'cargo']))));
}
$D = doc_dados();
$docCfg = json_decode((string)cfg('documento', ''), true) ?: [];
$tipo = ($_GET['tipo'] ?? '') === 'final' ? 'final' : 'preliminar';
$curso = (string)($_GET['curso'] ?? '');
$lista = $curso === 'todos' ? array_keys($cursos) : (isset($cursos[$curso]) ? [$curso] : [array_key_first($cursos)]);
$data = preg_match('/^\d{4}-\d\d-\d\d$/', (string)($_GET['data'] ?? '')) ? $_GET['data'] : date('Y-m-d');
$aviso = trim((string)($_GET['aviso'] ?? res_aviso_padrao($tipo, $docCfg)));
$assinante = trim((string)($_GET['assinante'] ?? $D['assinante'])); $cargo = trim((string)($_GET['cargo'] ?? $D['cargo']));

function res_aviso_padrao(string $tipo, array $docCfg): string
{
    return $docCfg['aviso_' . $tipo] ?? ($tipo === 'preliminar' ? 'PRAZO RECURSAL (Presencial na EEEP): 14 a 18/12/2026' : 'MATRÍCULA DOS CLASSIFICADOS (na EEEP): 04 a 07/01/2027');
}
/* listas do resultado, na ordem do documento da escola */
const RES_LISTAS = [
    'pcd' => 'PESSOAS COM DEFICIÊNCIA',
    'reg_pub' => 'REDE PÚBLICA – RESIDÊNCIA NA REGIÃO DA ESCOLA',
    'reg_priv' => 'REDE PRIVADA – RESIDÊNCIA NA REGIÃO DA ESCOLA',
    'ampla_priv' => 'REDE PRIVADA – AMPLA CONCORRÊNCIA',
    'ampla_pub' => 'REDE PÚBLICA – AMPLA CONCORRÊNCIA',
];
/** situação de quem está numa lista: classificado nela, classificado por outra lista (cota/ampla) ou lista de espera */
function res_situacao(array $x, string $m): string
{
    if (!$x['vaga']) return 'LISTA DE ESPERA';
    if ($x['vaga'] === $m) return 'CLASSIFICADO';
    return str_starts_with($x['vaga'], 'ampla') ? 'CLASS. AMPLA' : 'CLASS. POR COTA';
}
$nomeDoc = ($tipo === 'final' ? 'Resultado final' : 'Resultado preliminar') . ' - ' . (count($lista) > 1 ? 'Todos os cursos' : $lista[0]) . ' - Seleção ' . sel_ano();
doc_inicio($nomeDoc);
?><style>.cab { padding-top: 8mm; }   /* resultado: logo e todo o documento um pouco mais para baixo (margem de cima maior) */</style><?php
$primeira = true;
foreach ($lista as $cu): $r = sel_classificar($cu); $cor = doc_cor_curso($cu); ?>
<section class="folha">
    <?php if ($primeira) doc_cabecalho($D); $primeira = false;   /* timbre (logo e cabeçalho) só na primeira página */ ?>
    <p class="faixa"><span style="background:<?= $cor ?>">CURSO TÉCNICO EM <?= e(mb_strtoupper($cu)) ?></span></p>
    <p class="subtitulo"><span style="background:<?= $cor ?>"><?= $tipo === 'final' ? 'RESULTADO FINAL' : 'RESULTADO PRELIMINAR' ?></span></p>
    <?php if ($aviso !== ''): ?><p class="aviso"><?= e($aviso) ?></p><?php endif; ?>
    <div class="tabelas">
    <?php foreach (RES_LISTAS as $m => $titulo):
        $quem = array_values(array_filter($r['lista'], fn($x) => isset($x['listas'][$m])));
        usort($quem, fn($a, $b) => $a['listas'][$m] <=> $b['listas'][$m]);
        if (!$quem) continue;
        /* empate na média dentro da lista: a data de nascimento vai ao lado do nome (desempate por idade) */
        $conta = array_count_values(array_map(fn($x) => number_format((float)$x['media'], 5, '.', ''), $quem)); ?>
    <table class="lista">
        <colgroup><col class="c1"><col class="c2"><col class="c3"><col class="c4"><col class="c5"></colgroup>
        <thead>
            <tr class="tit"><td colspan="5" style="background:<?= $cor ?>;-webkit-print-color-adjust:exact;print-color-adjust:exact"><?= e($titulo) ?></td></tr>
            <tr><th>CLASSIFI<br>CAÇÃO</th><th>NOME DO(A) ALUNO(A)</th><th>Nº<br>INSC.</th><th>MÉDIA</th><th>RESULTADO<br><?= $tipo === 'final' ? 'FINAL' : 'PRELIMINAR' ?></th></tr>
        </thead>
        <tbody>
        <?php foreach ($quem as $x): $emp = $conta[number_format((float)$x['media'], 5, '.', '')] > 1 && $x['nascimento']; ?>
            <tr<?= $x['vaga'] === $m ? ' class="sel"' : '' ?>><td><?= sprintf('%02d', $x['listas'][$m]) ?></td>
                <td class="nome"><span class="nm"><?= e(mb_strtoupper($x['nome'])) ?></span><?= $emp ? ' - ' . date('d/m/Y', strtotime($x['nascimento'])) : '' ?></td>
                <td><?= $x['inscricao_seq'] ? sprintf('%02d', $x['inscricao_seq']) : e($x['inscricao']) ?></td>
                <td><?= number_format((float)$x['media'], 5, ',', '') ?></td>
                <td><?= res_situacao($x, $m) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endforeach; ?>
    <?php if (!array_filter($r['lista'], fn($x) => $x['listas'])): ?><p style="text-align:center;font-size:11pt">Nenhum candidato classificável neste curso.</p><?php endif; ?>
    </div>
    <p class="local"><?= e($D['cidade']) ?>, <?= data_extenso($data) ?></p>
    <div class="assina"><div class="linha"></div><b><?= e(mb_strtoupper($assinante)) ?></b><?= $cargo !== '' ? e($cargo) : '' ?></div>
</section>
<?php endforeach; ?>
<script>
/* nome grande demais para a coluna (principalmente no empate, com a data de nascimento ao lado):
   diminui só a letra do nome até caber tudo, e a data fica sempre inteira */
document.fonts.ready.then(() => document.querySelectorAll('table.lista td.nome').forEach(td => {
  const nm = td.querySelector('.nm'), sobra = () => td.scrollWidth > td.clientWidth + 0.5; let t = 12;
  while (sobra() && t > 8) { t -= 0.25; nm.style.fontSize = t + 'pt'; }
  /* nome muito longo: mesmo com o nome em 8 pt não coube, então a linha toda diminui junto (nome e data) */
  let c = 12; while (sobra() && c > 7) { c -= 0.25; td.style.fontSize = c + 'pt'; nm.style.fontSize = (c * 8 / 12) + 'pt'; }
}));
</script>
<?php doc_fim();
