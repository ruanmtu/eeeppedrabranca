<?php
/* Minha conta: o usuário troca o próprio nome, a senha e a foto. A foto é recortada (quadrada) e reduzida
   a 400×400 no navegador antes de enviar, e fica guardada no banco; aparece no cabeçalho e no menu. */
require __DIR__ . '/includes/base.php';
$u = exigir_login();
if (eh_post()) {
    csrf_verificar();
    $acao = (string)($_POST['acao'] ?? '');
    if ($acao === 'nome') {
        $nome = trim(preg_replace('/\s+/u', ' ', (string)($_POST['nome'] ?? '')));
        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) flash('erro', 'Escreva o nome com 3 a 120 letras.');
        else { q('UPDATE sel_usuarios SET nome = ? WHERE id = ?', [$nome, $u['id']]); registrar('trocou o nome', $nome); flash('ok', 'Nome salvo.'); }
    } elseif ($acao === 'senha') {
        $x = q_um('SELECT senha_hash FROM sel_usuarios WHERE id = ?', [$u['id']]);
        $nova = (string)($_POST['nova'] ?? '');
        if (!password_verify((string)($_POST['atual'] ?? ''), $x['senha_hash'])) flash('erro', 'A senha atual não confere.');
        elseif (mb_strlen($nova) < 8) flash('erro', 'A nova senha precisa ter pelo menos 8 caracteres.');
        elseif ($nova !== ($_POST['conf'] ?? '')) flash('erro', 'A confirmação não é igual à nova senha.');
        else { q('UPDATE sel_usuarios SET senha_hash = ? WHERE id = ?', [password_hash($nova, PASSWORD_DEFAULT), $u['id']]); registrar('senha'); flash('ok', 'Senha trocada.'); }
    } elseif ($acao === 'remover') {
        q('UPDATE sel_usuarios SET foto = NULL, foto_em = NULL WHERE id = ?', [$u['id']]);
        registrar('removeu a foto'); flash('ok', 'Foto removida.');
    } else {
        $dado = (string)($_POST['foto'] ?? '');
        $b64 = preg_replace('#^data:image/[a-z]+;base64,#i', '', $dado);
        $bin = base64_decode($b64, true);
        $info = $bin ? @getimagesizefromstring($bin) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) flash('erro', 'Não deu para ler a imagem. Escolha uma foto em JPG ou PNG.');
        elseif (strlen($bin) > 600 * 1024 || $info[0] > 1200 || $info[1] > 1200) flash('erro', 'A foto ficou grande demais. Tente outra.');
        else {
            q('UPDATE sel_usuarios SET foto = ?, foto_em = ? WHERE id = ?', [base64_encode($bin), agora(), $u['id']]);
            registrar('trocou a foto'); flash('ok', 'Foto salva. Ela já aparece no cabeçalho e no menu.');
        }
    }
    redirecionar('conta.php');
}
$titulo = 'Minha conta';
$subtitulo = 'Seu nome, sua foto e sua senha de acesso';
require __DIR__ . '/includes/topo.php';
$tem = !empty($u['foto_em']);
$ini = mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($u['nome'])), 0, 2))));
?>
<div class="sl-conta">
<div class="sl-card">
    <div class="sl-card-corpo">
        <h2 class="sl-conta-tit"><i class="bi bi-camera"></i>Foto</h2>
        <div class="d-flex align-items-center gap-4 flex-wrap">
            <div class="sl-foto-conta">
                <?php if ($tem): ?><img id="fotoPrevia" class="avatar avatar-xl" src="foto.php?id=<?= (int)$u['id'] ?>&amp;v=<?= strtotime((string)$u['foto_em']) ?>" alt="Sua foto">
                <?php else: ?><span id="fotoIni" class="avatar avatar-xl"><?= e($ini) ?></span><img id="fotoPrevia" class="avatar avatar-xl" alt="Sua foto" hidden><?php endif; ?>
            </div>
            <div class="flex-grow-1" style="min-width:220px">
                <div class="fw-bold mb-1"><?= e($u['nome']) ?></div>
                <p class="text-secondary small mb-3"><?= $tem ? 'Escolha outra foto para trocar, ou remova a atual.' : 'Você ainda não tem foto. Escolha uma do computador ou do celular.' ?></p>
                <form method="post" id="formFoto"><?= csrf_campo() ?><input type="hidden" name="acao" value="foto">
                    <input type="hidden" name="foto" id="fotoDado">
                    <input type="file" id="fotoArq" accept="image/*" hidden>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('fotoArq').click()"><i class="bi bi-camera me-1"></i><?= $tem ? 'Trocar foto' : 'Escolher foto' ?></button>
                        <button type="submit" class="btn btn-success" id="fotoSalvar" hidden><i class="bi bi-check-lg me-1"></i>Salvar foto</button>
                    </div>
                </form>
                <?php if ($tem): ?>
                <form method="post" class="mt-2"><?= csrf_campo() ?><button class="btn btn-link text-danger p-0 small" name="acao" value="remover" data-confirmar="A foto da sua conta será removida e voltam a aparecer as suas iniciais." data-titulo="Remover a foto?" data-botao="Remover"><i class="bi bi-trash3 me-1"></i>Remover foto</button></form>
                <?php endif; ?>
            </div>
        </div>
        <p class="small text-secondary mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>A foto é cortada em quadrado pelo centro e reduzida antes de enviar. Depois de escolher, confira a prévia e clique em <b>Salvar foto</b>.</p>
    </div>
</div>
<div class="sl-card">
    <form method="post" class="sl-card-corpo vstack gap-3"><?= csrf_campo() ?><input type="hidden" name="acao" value="nome">
        <h2 class="sl-conta-tit"><i class="bi bi-person"></i>Nome</h2>
        <div><label class="form-label" for="cNome">Nome que aparece no sistema</label><input class="form-control" id="cNome" name="nome" maxlength="120" minlength="3" required value="<?= e($u['nome']) ?>" autocomplete="name"></div>
        <div class="small text-secondary"><i class="bi bi-envelope me-1"></i>Login: <?= e($u['email']) ?></div>
        <div><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Salvar nome</button></div>
    </form>
</div>
<div class="sl-card">
    <form method="post" class="sl-card-corpo vstack gap-3"><?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
        <h2 class="sl-conta-tit"><i class="bi bi-key"></i>Senha</h2>
        <div><label class="form-label" for="a">Senha atual</label><input class="form-control" id="a" type="password" name="atual" required autocomplete="current-password"></div>
        <div><label class="form-label" for="n">Nova senha <small class="text-secondary">(mínimo 8 caracteres)</small></label><input class="form-control" id="n" type="password" name="nova" minlength="8" required autocomplete="new-password"></div>
        <div><label class="form-label" for="c">Repita a nova senha</label><input class="form-control" id="c" type="password" name="conf" minlength="8" required autocomplete="new-password"></div>
        <div><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Trocar senha</button></div>
    </form>
</div>
</div>
<style>
.sl-conta { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 0 18px; max-width: 760px; align-items: start; }
.sl-conta > .sl-card:first-child { grid-column: 1 / -1; }
.sl-conta-tit { font-size: 1.02rem; font-weight: 700; display: flex; align-items: center; gap: 8px; margin: 0 0 14px; }
.sl-conta-tit i { color: var(--verde); }
</style>
<script>
/* lê a foto escolhida, corta um quadrado do centro, reduz para 400×400 e mostra a prévia antes de salvar */
document.getElementById('fotoArq').addEventListener('change', function () {
  const arq = this.files && this.files[0]; if (!arq) return;
  if (!/^image\//.test(arq.type)) { alert('Escolha um arquivo de imagem (foto).'); return; }
  const url = URL.createObjectURL(arq), img = new Image();
  img.onload = () => {
    const lado = Math.min(img.naturalWidth, img.naturalHeight), T = 400, cv = document.createElement('canvas');
    cv.width = cv.height = T; const ctx = cv.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, T, T);
    ctx.drawImage(img, (img.naturalWidth - lado) / 2, (img.naturalHeight - lado) / 2, lado, lado, 0, 0, T, T);
    URL.revokeObjectURL(url);
    const dado = cv.toDataURL('image/jpeg', 0.86);
    document.getElementById('fotoDado').value = dado;
    const pv = document.getElementById('fotoPrevia'); pv.src = dado; pv.hidden = false;
    const ini = document.getElementById('fotoIni'); if (ini) ini.hidden = true;
    document.getElementById('fotoSalvar').hidden = false;
  };
  img.onerror = () => { URL.revokeObjectURL(url); alert('Não deu para abrir essa imagem. Tente uma foto em JPG ou PNG.'); };
  img.src = url;
});
</script>
<?php require __DIR__ . '/includes/rodape.php';
