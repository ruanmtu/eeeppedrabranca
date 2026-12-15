<?php
/* Documentos para imprimir / divulgar, no modelo dos documentos oficiais da escola
   (brasão do Ceará, cabeçalho da SEDUC/CREDE/EEEP, faixas de título, tabelas com bordas, Arial). */

/** dados do cabeçalho (podem ser trocados em Configurações › Documentos) */
function doc_dados(): array
{
    $p = [
        'secretaria' => ESCOLA['secretaria'],
        'crede' => ESCOLA['crede'],
        'escola' => ESCOLA['nome_doc'],
        'inep' => ESCOLA['inep'],
        'endereco' => ESCOLA['endereco'],
        'cidade_fone' => ESCOLA['cidade'] . ' – ' . ESCOLA['uf'] . (ESCOLA['telefone'] !== '' ? ', Fone: ' . ESCOLA['telefone'] : ''),
        'email' => ESCOLA['email'],
        'cidade' => ESCOLA['cidade'] . '-' . ESCOLA['uf'],
        'assinante' => ESCOLA['assinante'],
        'cargo' => ESCOLA['cargo'],
    ];
    $c = json_decode((string)cfg('documento', ''), true);
    $d = is_array($c) ? array_merge($p, array_filter($c, fn($v) => is_string($v) && trim($v) !== '')) : $p;
    return $d;
}

/** "04 de Dezembro de 2026" */
function data_extenso(string $iso): string
{
    $m = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    $t = strtotime($iso) ?: time();
    return date('d', $t) . ' de ' . $m[(int)date('n', $t)] . ' de ' . date('Y', $t);
}

/** cor do marca-texto do título de cada curso (Informática vermelho, Administração azul, Enfermagem verde, IA roxo) */
function doc_cor_curso(string $curso): string
{
    $c = strtoupper(sem_acento($curso));
    if (str_contains($c, 'INFORMATICA')) return '#fc4e4e';
    if (str_contains($c, 'ADMINISTRA')) return '#5aa9ff';
    if (str_contains($c, 'ENFERMAGEM')) return '#4fd16b';
    if (str_contains($c, 'INTELIGENCIA') || $c === 'IA') return '#b48cff';
    return '#ffd84d';
}

/* documento sozinho numa aba, como um PDF: folhas A4 sobre fundo cinza, sem menus nem botões (Ctrl+P imprime ou salva) */
function doc_inicio(string $titulo): void
{ ?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?></title><link rel="icon" href="assets/img/favicon.png?v=2">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/noto-sans@5.0.18/400.css">
<style>
@page { size: A4; margin: 7mm 11.7mm 12mm 14.7mm; }
* { box-sizing: border-box; }
html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { margin: 0; background: #525659; font-family: Arial, "Liberation Sans", Helvetica, sans-serif; color: #000; }
.folha { width: 210mm; min-height: 297mm; margin: 18px auto; padding: 7mm 11.7mm 12mm 14.7mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,.45); }
.folha + .folha { page-break-before: always; break-before: page; }
/* cabeçalho: logo da escola pequena e as 6 linhas da escola, na mesma letra da data (Arial), no tamanho de antes (10 pt) */
.cab { text-align: center; font: 10pt/1.15 Arial, "Liberation Sans", Helvetica, sans-serif; margin-bottom: 14pt; }
.cab img { height: 15mm; width: auto; display: block; margin: 0 auto 6pt; }
.cab p { margin: 0; } .cab u { text-underline-offset: 1px; }
/* timbragem da escola (igual ao papel timbrado): brasão à esquerda, nome/CREDE/Secretaria/INEP no meio em Times, logo do Governo do Ceará à direita */
.cab.timbre { display: grid !important; grid-template-columns: 22mm 1fr 22mm; align-items: center; column-gap: 3mm; text-align: center; font: 9pt/1.2 "Times New Roman", "Liberation Serif", Times, serif !important; }
.cab.timbre img { height: 20mm !important; width: auto !important; max-width: 22mm; object-fit: contain; display: block !important; margin: 0 auto !important; }
.cab.timbre .cab-nome { font-weight: 700; font-size: 16pt; line-height: 1.1; margin-bottom: 1pt; }
/* títulos: faixa cinza com o curso em marca-texto da cor do curso; resultado e aviso */
.faixa { background: #bebebe; text-align: center; height: 21pt; line-height: 21pt; margin: 0; }
.faixa span { font-size: 18pt; font-weight: 700; padding: 0 1pt; }
.subtitulo { text-align: center; margin: 19pt 0 0; line-height: 1; } .subtitulo span { font-size: 16pt; font-weight: 700; padding: 1pt 1pt; }
.aviso { text-align: center; font-weight: 700; font-size: 12pt; text-decoration: underline; margin: 19pt 0 0; }
.tabelas { margin-top: 38pt; }
/* tabelas: 5 colunas com as larguras do documento da escola; linhas de 19 pt em Noto Sans 12 */
table.lista { width: 100%; border-collapse: collapse; margin: 0 0 30pt; table-layout: fixed; }
table.lista td, table.lista th { border: .5pt solid #000; }
table.lista .tit td { font: 700 12pt/1.1 Arial, "Liberation Sans", sans-serif; text-align: center; height: 16.5pt; padding: 0 2pt; }
table.lista th { font: 700 10pt/1.15 Arial, "Liberation Sans", sans-serif; text-align: center; vertical-align: top; padding: 1pt 1pt 2pt; }
table.lista tbody td { font: 12pt/1 "Noto Sans", Arial, sans-serif; height: 19.2pt; padding: 0 2pt; text-align: center; white-space: nowrap; overflow: hidden; }
table.lista tbody td.nome { text-align: left; padding-left: 2pt; }
table.lista tbody tr.sel td { background: #c4c4c4 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }   /* selecionado: cinza que aparece na impressão e no escaneamento; lista de espera fica branca */
table.lista tr { page-break-inside: avoid; break-inside: avoid; }
table.lista thead { display: table-header-group; }
.c1 { width: 9.5%; } .c2 { width: 53.4%; } .c3 { width: 5.9%; } .c4 { width: 10.4%; } .c5 { width: 20.8%; }
.local { text-align: center; font-size: 12pt; margin: 40pt 0 44pt; }
.assina { text-align: center; font-size: 12pt; line-height: 1.2; } .assina .linha { width: 82mm; border-top: 1pt solid #000; margin: 0 auto 4pt; }
.assina b { display: block; font-weight: 700; margin-bottom: 3pt; }
/* ficha de conferência */
.ficha h1 { text-align: center; font-size: 13pt; margin: 4px 0 2px; } .ficha .sub { text-align: center; font-size: 9pt; margin: 0 0 12px; }
.ficha .grade { display: grid; grid-template-columns: repeat(6, 1fr); border: .75pt solid #000; border-bottom: 0; margin-bottom: 6px; }
.ficha .grade > div { border-bottom: .75pt solid #000; border-right: .75pt solid #000; padding: 3px 5px; min-height: 30px; }
.ficha .grade > div.fim, .ficha .grade > div.s6 { border-right: 0; }
.ficha .grade small { display: block; font-size: 6.5pt; text-transform: uppercase; color: #333; }
.ficha .grade b { font-size: 9.5pt; }
.ficha h2 { font-size: 9.5pt; margin: 9px 0 4px; background: #bebebe; padding: 2px 6px; }
.ficha .s2 { grid-column: span 2; } .ficha .s3 { grid-column: span 3; } .ficha .s4 { grid-column: span 4; } .ficha .s6 { grid-column: span 6; }
.ficha table.notas { width: 100%; border-collapse: collapse; font-size: 10pt; table-layout: fixed; }
.ficha table.notas col.cn { width: 31%; } .ficha table.notas col.ca { width: 12%; } .ficha table.notas col.cm { width: 21%; }
.ficha table.notas td, .ficha table.notas th { border: .75pt solid #000; padding: 4.5px 6px; text-align: center; vertical-align: middle; font-variant-numeric: tabular-nums; }
.ficha table.notas td:first-child { text-align: left; padding-left: 8px; }
.ficha table.notas th { font-size: 8.5pt; background: #d9d9d9; padding: 5px 6px; text-transform: uppercase; letter-spacing: .02em; }
.ficha table.notas tbody tr:nth-child(even) td { background: #f5f5f5; }
.ficha table.notas tbody td:last-child { font-weight: 700; background: #ececec; }
.ficha table.notas tfoot td { font-weight: 700; background: #e6e6e6; padding-top: 5.5px; padding-bottom: 5.5px; }
.ficha .conferencia { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9pt; page-break-inside: avoid; }
.ficha .conferencia th, .ficha .conferencia td { border: .75pt solid #000; padding: 3px 6px; text-align: center; vertical-align: middle; }
.ficha .conferencia th { background: #e7e7e7; font-weight: bold; width: 21%; }
.ficha .conferencia th:first-child, .ficha .conferencia td:first-child { text-align: left; width: 37%; font-weight: bold; }
.ficha .conferencia th:first-child { background: none; border-top-color: transparent; border-left-color: transparent; }
.ficha .conferencia .cx { display: inline-block; width: 11pt; height: 11pt; border: .75pt solid #000; vertical-align: middle; }
.ficha .conferencia .ass td { height: 44pt; vertical-align: bottom; font-size: 8pt; }
.ficha .conferencia .ass td:first-child { vertical-align: middle; font-size: 9pt; }
.ficha .conferencia .linha { border-top: .75pt solid #000; margin: 0 6px 1px; }
.ficha .conferencia .data { white-space: nowrap; margin-top: 6pt; font-size: 8.5pt; }
@media print { body { background: #fff; } .folha { margin: 0; padding: 0; width: auto; min-height: 0; box-shadow: none; } }
@media screen and (max-width: 840px) { .folha { width: auto; margin: 8px; padding: 6mm; } }
</style></head><body>
<?php }

function doc_cabecalho(array $D): void
{ ?>
<header class="cab timbre"><img class="cab-esq" src="assets/img/logo-escola.png?v=2" alt="<?= e(ESCOLA['nome']) ?>">
    <div class="cab-txt"><p class="cab-nome"><?= e($D['escola']) ?></p><p><?= e($D['crede']) ?></p><p><i><?= e($D['secretaria']) ?></i></p><?php if (($D['inep'] ?? '') !== ''): ?><p>INEP/MEC: <?= e($D['inep']) ?></p><?php endif; ?></div>
    <img class="cab-dir" src="assets/img/logo-ceara.png" alt="Governo do Estado do Ceará"></header>
<?php }

function doc_fim(): void { echo '</body></html>'; }
