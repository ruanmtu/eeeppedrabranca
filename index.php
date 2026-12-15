<?php
/* Entrada: só login. Quem já entrou vai direto para o painel. */
require __DIR__ . '/includes/base.php';
if (usuario()) redirecionar('inicio.php');
if (!q_valor('SELECT COUNT(*) FROM sel_usuarios')) redirecionar('instalar.php');

$erro = '';
$_SESSION['sel_tent'] = array_values(array_filter($_SESSION['sel_tent'] ?? [], fn($t) => $t > time() - 900));
if (eh_post()) {
    csrf_verificar();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? ''))); $senha = (string)($_POST['senha'] ?? '');
    if (count($_SESSION['sel_tent']) >= 6) $erro = 'Muitas tentativas seguidas. Aguarde 15 minutos e tente de novo.';
    else {
        $x = q_um('SELECT * FROM sel_usuarios WHERE email = ?', [$email]);
        if ($x && $x['ativo'] && password_verify($senha, $x['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['sel_uid'] = (int)$x['id']; $_SESSION['sel_visto'] = time(); $_SESSION['sel_tent'] = [];
            q('UPDATE sel_usuarios SET ultimo_acesso = ? WHERE id = ?', [agora(), $x['id']]);
            registrar('entrou', $email);
            $volta = (string)($_SESSION['sel_volta'] ?? ''); unset($_SESSION['sel_volta']);
            redirecionar(preg_match('/^[a-z_]+\.php(\?[\w=&%.\-]*)?$/', $volta) ? $volta : 'inicio.php');
        }
        $_SESSION['sel_tent'][] = time();
        $erro = 'E-mail ou senha não conferem.';
        usleep(400000);
    }
}
?><!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#0b4a20">
<title>Entrar · Seleção <?= sel_ano() ?> · <?= e(ESCOLA['sigla']) ?></title>
<link href="assets/css/escola.css?v=<?= SEL_VERSAO ?>" rel="stylesheet">
<link href="assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/login.css?v=<?= SEL_VERSAO ?>" rel="stylesheet">
<link rel="icon" href="assets/img/favicon.png" type="image/png">
</head>
<body>
<!-- mesma tela de entrada do sistema da escola -->
<main class="lx">
    <section class="lx-lado">
        <span class="lx-canto c1"></span><span class="lx-canto c2"></span><span class="lx-canto c3"></span><span class="lx-canto c4"></span>
        <a class="lx-marca" href="<?= e(ESCOLA['site'] ?: 'index.php') ?>"><img src="assets/img/logo-branca.png" alt="<?= e(ESCOLA['nome']) ?>" width="1400" height="451"></a>
        <div class="lx-texto">
            <h1>Toda a seleção num só lugar</h1>
            <p>Entre na sua conta para cadastrar os candidatos, conferir as notas e acompanhar a classificação de cada curso.</p>
            <ul class="lx-recursos">
                <li><span><i class="bi bi-stars"></i></span><div><b>Preencher com a IA</b><small>Cole o modelo e os campos se preenchem</small></div></li>
                <li><span><i class="bi bi-trophy"></i></span><div><b>Classificação</b><small>Cotas, rede e desempate do edital</small></div></li>
                <li><span><i class="bi bi-file-earmark-text"></i></span><div><b>Resultados</b><small>Preliminar e final prontos para divulgar</small></div></li>
            </ul>
        </div>
    </section>
    <section class="lx-form">
        <a class="lx-marca-cel" href="<?= e(ESCOLA['site'] ?: 'index.php') ?>"><img src="assets/img/logo-branca.png" alt="<?= e(ESCOLA['nome']) ?>" width="1400" height="451"></a>
        <div class="lx-topo-cel" aria-hidden="true">
            <span class="lx-tc-c c1"></span><span class="lx-tc-c c2"></span><span class="lx-tc-c c3"></span><span class="lx-tc-c c4"></span>
            <span class="lx-tc-marca"><img src="assets/img/logo-branca.png" alt="" width="1400" height="451"></span>
            <span class="lx-tc-selo"><i class="bi bi-shield-lock-fill"></i>Área da equipe da seleção</span>
            <p class="lx-tc-tit">Seleção <?= sel_ano() ?><br>num só lugar</p>
            <div class="lx-tc-ics"><span><i class="bi bi-stars"></i>IA</span><span><i class="bi bi-trophy"></i>Classificação</span><span><i class="bi bi-file-earmark-text"></i>Resultados</span></div>
        </div>
        <div class="lx-caixa" id="telaEntrar">
            <img class="lx-logo" src="assets/img/logo-escola-2026.png" alt="<?= e(ESCOLA['nome']) ?>" width="1367" height="438">
            <h2>Entrar na conta</h2>
            <p class="lx-sub">Seleção de Estudantes <?= sel_ano() ?>: use o e-mail e a senha cadastrados pela coordenação.</p>
            <?php if (isset($_GET['expirou'])): ?><div class="lx-aviso atencao" role="status"><i class="bi bi-info-circle-fill"></i><span><?= isset($_GET['guardou']) ? 'Sua sessão expirou antes de salvar. Entre de novo: o que você preencheu foi guardado e o cadastro volta aberto para salvar.' : 'Sua sessão expirou. Entre de novo.' ?></span></div><?php endif; ?>
            <?php if (isset($_GET['saiu'])): ?><div class="lx-aviso ok" role="status"><i class="bi bi-check-circle-fill"></i><span>Você saiu do sistema.</span></div><?php endif; ?>
            <?php if ($erro): ?><div class="lx-aviso erro" role="alert"><i class="bi bi-exclamation-octagon-fill"></i><span><?= e($erro) ?></span></div><?php endif; ?>
            <form method="post" novalidate id="formLogin">
                <?= csrf_campo() ?>
                <label for="email">E-mail</label>
                <div class="lx-campo"><i class="bi bi-envelope"></i><input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username" inputmode="email" placeholder="seu@email.com" required></div>
                <label for="senha">Senha</label>
                <div class="lx-campo"><i class="bi bi-lock"></i><input type="password" id="senha" name="senha" autocomplete="current-password" placeholder="Digite sua senha" required>
                    <button type="button" id="verSenha" class="lx-ver" aria-label="Mostrar senha" aria-pressed="false"><i class="bi bi-eye-fill"></i></button></div>
                <p class="lx-caps" id="avisoCaps" hidden><i class="bi bi-capslock-fill"></i>Caps Lock ligado</p>
                <div class="lx-linha"><a href="#esqueci" id="linkEsqueci">Esqueceu sua senha?</a></div>
                <button class="lx-entrar" type="submit" id="btEntrar"><i class="bi bi-box-arrow-in-right"></i><span>Entrar</span></button>
            </form>
            <?php if (ESCOLA['site'] !== ''): ?><a class=\"lx-voltar\" href=\"<?= e(ESCOLA['site']) ?>\"><i class="bi bi-arrow-left"></i>Voltar para o site da escola</a><?php endif; ?>
        </div>
        <div class="lx-caixa" id="telaEsqueci" hidden>
            <span class="lx-icone"><i class="bi bi-key-fill"></i></span>
            <h2>Esqueceu a senha?</h2>
            <p class="lx-sub">A troca de senha é feita pelo <strong>administrador da seleção</strong>: ele gera uma senha nova para você em Usuários.</p>
            <ul class="lx-contatos">
                <li><span><i class="bi bi-envelope"></i></span><div><small>E-mail da escola</small><a href="mailto:<?= e(ESCOLA['email']) ?>"><?= e(ESCOLA['email']) ?></a></div></li>
                <li><span><i class="bi bi-telephone"></i></span><div><small>Telefone</small><a href="tel:<?= preg_replace('/\D/', '', ESCOLA['telefone']) ?>"><?= e(ESCOLA['telefone']) ?></a></div></li>
                <li><span><i class="bi bi-clock"></i></span><div><small>Atendimento</small>08h às 11h | 13h às 16h</div></li>
            </ul>
            <button type="button" class="lx-secundario" id="voltarLogin"><i class="bi bi-arrow-left"></i>Voltar para o login</button>
        </div>
    </section>
</main>
<script>
(function () {
    const s = document.getElementById("senha"), v = document.getElementById("verSenha"), em = document.getElementById("email");
    v.addEventListener("click", () => { const m = s.type === "password"; s.type = m ? "text" : "password"; v.innerHTML = m ? '<i class="bi bi-eye-slash-fill"></i>' : '<i class="bi bi-eye-fill"></i>'; v.setAttribute("aria-pressed", m ? "true" : "false"); });
    s.addEventListener("keyup", e => { document.getElementById("avisoCaps").hidden = !(e.getModifierState && e.getModifierState("CapsLock")); });
    try { const g = localStorage.getItem("sel_login_email"); if (g && !em.value) em.value = g; } catch (e) {}
    const f = document.getElementById("formLogin"), bt = document.getElementById("btEntrar");
    f.addEventListener("submit", e => {
        if (!em.value.trim() || !s.value) { e.preventDefault(); const c = em.value.trim() ? s : em; c.focus(); c.parentElement.classList.add("falta"); return; }
        try { localStorage.setItem("sel_login_email", em.value); } catch (e) {}
        bt.disabled = true; bt.classList.add("enviando"); bt.querySelector("span").textContent = "Entrando…";
    });
    [em, s].forEach(c => c.addEventListener("input", () => c.parentElement.classList.remove("falta")));
    const tE = document.getElementById("telaEntrar"), tR = document.getElementById("telaEsqueci");
    const mostrar = q => { tE.hidden = q; tR.hidden = !q; (q ? document.getElementById("voltarLogin") : em).focus(); };
    document.getElementById("linkEsqueci").addEventListener("click", e => { e.preventDefault(); mostrar(true); });
    document.getElementById("voltarLogin").addEventListener("click", () => mostrar(false));
    addEventListener("pageshow", e => { if (e.persisted) { bt.disabled = false; bt.classList.remove("enviando"); bt.querySelector("span").textContent = "Entrar"; } });
})();
</script>
</body>
</html>
