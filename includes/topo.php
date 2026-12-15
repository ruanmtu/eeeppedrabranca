<?php
/* Estrutura das telas, igual ao painel do site da escola: cabeçalho verde com a logo e a conta, menu lateral
   verde-escuro (trilho de ícones que abre ao passar o mouse no computador; gaveta no celular) e rodapé padrão.
   Antes de incluir: $titulo, $u = usuário logado; opcionais: $subtitulo, $acoes_cab (HTML dos botões do cabeçalho da página) */
$_adm = ($u['papel'] ?? '') === 'admin';
$_total = (int)q_valor("SELECT COUNT(*) FROM sel_candidatos WHERE ano = ? AND situacao = 'ativo'", [sel_ano()]);
$_menu = [
    'Seleção ' . sel_ano() => [
        ['inicio.php', 'grid-1x2', 'Painel', 0],
        ['candidatos.php', 'people', 'Candidatos', 0],
        ['candidato.php', 'person-plus', 'Novo candidato', 0],
        ['cotas.php', 'universal-access-circle', 'Cotas', 0],
        ['classificacao.php', 'trophy', 'Classificação', 0],
        ['matriculas.php', 'file-earmark-check', 'Matrículas', 0],
    ],
    'Minha conta' => [
        ['conta.php', 'person-circle', 'Minha conta', 0],
    ],
];
if ($_adm) $_menu['Administração'] = [
    ['remanejar.php', 'arrow-left-right', 'Trocar de curso', 0],
    ['usuarios.php', 'person-badge', 'Usuários', 0],
    ['atividades.php', 'clock-history', 'Atividades', 0],
    ['configuracoes.php', 'sliders', 'Configurações', 0],
];
$_aqui = basename($_SERVER['SCRIPT_NAME']);
if ($_aqui === 'candidato.php' && !empty($_GET['id'])) $_aqui = 'candidatos.php';
$_ini = mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($u['nome'])), 0, 2))));
$_cargo = $_adm ? 'Administrador' : 'Equipe da seleção';
/* avatar: a foto da conta, se houver; senão as iniciais */
$_av = fn(string $cl) => !empty($u['foto_em'])
    ? '<img class="avatar ' . $cl . '" src="foto.php?id=' . (int)$u['id'] . '&amp;v=' . strtotime((string)$u['foto_em']) . '" alt="" aria-hidden="true">'
    : '<span class="avatar ' . $cl . '" aria-hidden="true">' . e($_ini) . '</span>';
?><!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= csrf_token() ?>">
<meta name="theme-color" content="#0b4a20">
<title><?= e($titulo ?? 'Seleção') ?> · Seleção <?= sel_ano() ?> · <?= e(ESCOLA['sigla']) ?></title>
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/escola.css?v=<?= SEL_VERSAO ?>" rel="stylesheet">
<link href="assets/css/selecao.css?v=<?= SEL_VERSAO ?>" rel="stylesheet">
<link rel="icon" href="assets/img/favicon.png?v=2" type="image/png">
</head>
<body class="painel com-trilho">

<!-- Menu da seleção: trilho de ícones no computador, gaveta pelo botão "Menu" no celular -->
<aside class="offcanvas-lg offcanvas-start menu-gestao" tabindex="-1" id="menuLateral" aria-labelledby="menuTitulo">
    <div class="mg-topo">
        <img src="assets/img/logo-branca.png?v=2" alt="<?= e(ESCOLA['nome']) ?>" width="1757" height="372">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#menuLateral" aria-label="Fechar menu"></button>
    </div>
    <div class="mg-usuario">
        <?= $_av('avatar-md') ?>
        <div class="min-w-0"><strong id="menuTitulo"><?= e($u['nome']) ?></strong><small><?= $_cargo ?></small></div>
    </div>
    <div class="mg-busca"><i class="bi bi-search"></i><input type="search" id="menuFiltro" placeholder="Procurar no menu…" aria-label="Procurar no menu"></div>
    <nav class="mg-nav">
        <?php foreach ($_menu as $_g => $_itens): ?>
            <div class="mg-grupo"><?= e($_g) ?></div>
            <div class="mg-itens">
            <?php foreach ($_itens as [$_h, $_i, $_r, $_c]): ?>
                <a href="<?= $_h ?>" title="<?= e($_r) ?>" class="mg-item<?= $_aqui === $_h ? ' ativo' : '' ?>"<?= $_aqui === $_h ? ' aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $_i ?>"></i><span><?= e($_r) ?></span><?php if ($_c): ?><span class="contagem" title="Candidatos inscritos"><?= $_c ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="mg-rodape">
        <?php if (ESCOLA['site'] !== ''): ?><a href="<?= e(ESCOLA['site']) ?>" target="_blank" rel="noopener" title="Site da escola"><i class="bi bi-globe2"></i><span>Site da escola</span></a><?php endif; ?>
        <a href="sair.php" title="Sair"><i class="bi bi-box-arrow-right"></i><span>Sair</span></a>
        <small class="mg-versao" title="Versão do sistema">versão <?= SEL_VERSAO ?></small>
    </div>
</aside>

<header class="pn-cab">
    <div class="pn-barra">
        <div class="pn-largura pn-barra-linha">
            <a class="pn-logo sl-cabmarca" href="inicio.php" aria-label="Seleção <?= sel_ano() ?> · página inicial"><img src="assets/img/logo-branca.png?v=2" alt="<?= e(ESCOLA['nome']) ?>" width="1757" height="372"><span class="sl-marca-sel">Seleção <b><?= sel_ano() ?></b></span></a>
            <nav class="pn-atalhos" aria-label="Atalhos">
                <?php foreach ([['inicio.php', 'house-door', 'Início'], ['candidatos.php', 'people', 'Candidatos'], ['candidato.php', 'person-plus', 'Novo'], ['classificacao.php', 'trophy', 'Classificação']] as [$_h, $_i, $_r]): ?>
                    <a href="<?= $_h ?>" class="<?= $_aqui === $_h ? 'ativo' : '' ?>"><i class="bi bi-<?= $_i ?>"></i><span><?= $_r ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="ms-auto">
                <a class="btn sino-btn" href="candidato.php" title="Novo candidato" aria-label="Novo candidato"><i class="bi bi-person-plus"></i></a>
            </div>
            <button class="pn-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuLateral" aria-controls="menuLateral" aria-label="Abrir o menu completo">
                <span class="pn-menu-ic"><i class="bi bi-list"></i></span><span class="pn-menu-txt">Menu</span>
            </button>
            <div class="dropdown">
                <button class="btn usuario-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Minha conta">
                    <?= $_av('avatar-sm') ?>
                    <span class="usuario-txt"><strong><?= e($u['nome']) ?></strong><small><?= $_cargo ?></small></span>
                    <i class="bi bi-chevron-down usuario-seta"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end usuario-menu um2">
                    <div class="um2-capa">
                        <span class="um2-deco" aria-hidden="true"></span>
                        <a class="um2-foto" href="conta.php" title="Minha conta"><?= $_av('avatar-lg') ?><i class="um2-on" title="Conectado"></i></a>
                        <div class="um2-quem"><strong><?= e($u['nome']) ?></strong><span class="um2-cargo"><?= $_cargo ?></span><small><?= e($u['email']) ?></small></div>
                    </div>
                    <div class="um2-nivel"><i class="bi bi-shield-check"></i><span>Nível de acesso</span><b><?= $_adm ? 'Administrador' : 'Equipe' ?></b></div>
                    <nav class="um2-itens">
                        <a href="conta.php"><i class="bi bi-person-circle"></i><span>Minha conta<small>Nome, foto e senha</small></span><em class="bi bi-chevron-right"></em></a>
                        <a href="candidatos.php"><i class="bi bi-people"></i><span>Candidatos<small><?= $_total ?> inscrito(s) em <?= sel_ano() ?></small></span><em class="bi bi-chevron-right"></em></a>
                        <?php if ($_adm): ?><a href="configuracoes.php"><i class="bi bi-sliders"></i><span>Configurações<small>Cursos, vagas e região da escola</small></span><em class="bi bi-chevron-right"></em></a><?php endif; ?>
                    </nav>
                    <a class="um2-sair" href="sair.php"><i class="bi bi-box-arrow-right"></i>Sair do sistema</a>
                </div>
            </div>
        </div>
    </div>
</header>

<div class="conteudo">
    <main class="area">
        <?php if (empty($sem_cab)): ?><div class="sl-cab-pag">
            <div><h1><?= e($titulo ?? '') ?></h1><?php if (!empty($subtitulo)): ?><p><?= e($subtitulo) ?></p><?php endif; ?></div>
            <?php if (!empty($acoes_cab)) echo '<div class="sl-cab-acoes">' . $acoes_cab . '</div>'; ?>
        </div><?php endif; ?>
        <?= flash_html() ?>
