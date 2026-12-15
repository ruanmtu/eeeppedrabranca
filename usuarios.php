<?php
/* Usuários do sistema da seleção (contas separadas das da escola) */
require __DIR__ . '/includes/base.php';
$u = exigir_admin();
if (eh_post()) {
    csrf_verificar();
    $acao = (string)($_POST['acao'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    if ($acao === 'criar') {
        $nome = nome_proprio(mb_substr(trim((string)($_POST['nome'] ?? '')), 0, 120)); $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $papel = ($_POST['papel'] ?? '') === 'admin' ? 'admin' : 'digitador';
        if (mb_strlen($nome) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('erro', 'Preencha nome e um e-mail válido.');
        elseif (q_valor('SELECT id FROM sel_usuarios WHERE email = ?', [$email])) flash('erro', 'Esse e-mail já tem conta.');
        else {
            $senha = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10);
            q('INSERT INTO sel_usuarios (nome, email, senha_hash, papel, ativo, criado_em) VALUES (?, ?, ?, ?, 1, ?)', [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $papel, agora()]);
            registrar('criou usuário', $email);
            $_SESSION['sel_senha_nova'] = [$nome, $email, $senha];
        }
    } elseif ($id && $id !== (int)$u['id']) {
        $x = q_um('SELECT * FROM sel_usuarios WHERE id = ?', [$id]);
        if ($x && $acao === 'ativo') { q('UPDATE sel_usuarios SET ativo = 1 - ativo WHERE id = ?', [$id]); registrar('ativo usuário', $x['email']); }
        if ($x && $acao === 'papel') q('UPDATE sel_usuarios SET papel = ? WHERE id = ?', [$x['papel'] === 'admin' ? 'digitador' : 'admin', $id]);
        if ($x && $acao === 'excluir') {
            /* não apaga o último administrador ativo; os candidatos e o histórico dessa pessoa ficam (sem o autor) */
            if ($x['papel'] === 'admin' && (int)q_valor("SELECT COUNT(*) FROM sel_usuarios WHERE papel = 'admin' AND ativo = 1 AND id <> ?", [$id]) === 0) flash('erro', 'Não dá para excluir o último administrador.');
            else {
                q('UPDATE sel_candidatos SET criado_por = NULL WHERE criado_por = ?', [$id]); q('UPDATE sel_candidatos SET atualizado_por = NULL WHERE atualizado_por = ?', [$id]);
                q('DELETE FROM sel_usuarios WHERE id = ?', [$id]); registrar('excluiu usuário', $x['nome'] . ' · ' . $x['email']);
                flash('ok', 'A conta de ' . $x['nome'] . ' foi excluída.');
            }
        }
        if ($x && $acao === 'senha') {
            $senha = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10);
            q('UPDATE sel_usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]); registrar('nova senha', $x['email']);
            $_SESSION['sel_senha_nova'] = [$x['nome'], $x['email'], $senha];
        }
    }
    redirecionar('usuarios.php');
}
$nova = $_SESSION['sel_senha_nova'] ?? null; unset($_SESSION['sel_senha_nova']);
$lista = q_todos('SELECT * FROM sel_usuarios ORDER BY ativo DESC, nome');
$titulo = 'Usuários';
$subtitulo = 'Quem pode entrar no sistema da seleção';
require __DIR__ . '/includes/topo.php';
?>
<?php if ($nova): ?><div class="sl-aviso"><i class="bi bi-key"></i><span>Senha de <b><?= e($nova[0]) ?></b> (<?= e($nova[1]) ?>): <code style="font-size:1.05rem"><?= e($nova[2]) ?></code><br><small>Anote e entregue à pessoa: ela não aparece de novo. Ela pode trocar depois em "Trocar minha senha".</small></span></div><?php endif; ?>
<div class="row g-3">
<div class="col-lg-4"><form method="post" class="sl-card"><?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
    <div class="sl-card-cab"><h2><i class="bi bi-person-plus"></i>Nova conta</h2></div>
    <div class="sl-card-corpo vstack gap-2">
        <div><label class="form-label" for="n">Nome</label><input class="form-control" id="n" name="nome" required></div>
        <div><label class="form-label" for="em">E-mail</label><input class="form-control" id="em" name="email" type="email" required></div>
        <div><label class="form-label" for="p">Papel</label><select class="form-select" id="p" name="papel"><option value="digitador">Digitador (cadastra candidatos)</option><option value="admin">Administrador (tudo)</option></select></div>
        <button class="btn btn-primary mt-1">Criar e gerar senha</button>
    </div></form></div>
<div class="col-lg-8"><div class="sl-card"><div class="sl-tab-rolar"><table class="sl-tab">
    <thead><tr><th>Nome</th><th>Papel</th><th>Último acesso</th><th></th></tr></thead><tbody>
    <?php foreach ($lista as $x): $eu = (int)$x['id'] === (int)$u['id']; ?>
    <tr style="<?= $x['ativo'] ? '' : 'opacity:.55' ?>"><td><div class="d-flex align-items-center gap-2"><span class="sl-av" style="width:34px;height:34px;font-size:.74rem"><?= e(mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim($x['nome'])), 0, 2))))) ?></span><div><b><?= e($x['nome']) ?></b><br><small class="text-secondary"><?= e($x['email']) ?></small></div></div></td>
        <td><span class="sl-selo <?= $x['papel'] === 'admin' ? 'ok' : '' ?>"><?= $x['papel'] === 'admin' ? 'Administrador' : 'Digitador' ?></span><?= $x['ativo'] ? '' : ' <span class="sl-selo fora">desativado</span>' ?></td>
        <td class="small text-secondary"><?= $x['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($x['ultimo_acesso'])) : 'nunca' ?></td>
        <td class="text-end text-nowrap"><?php if (!$eu): ?>
            <?php foreach ([['senha', 'key', 'Gerar nova senha'], ['papel', 'arrow-left-right', $x['papel'] === 'admin' ? 'Tornar digitador' : 'Tornar administrador'], ['ativo', $x['ativo'] ? 'person-slash' : 'person-check', $x['ativo'] ? 'Desativar' : 'Reativar']] as [$a, $i, $t]): ?>
            <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="<?= $a ?>"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="sl-acao" title="<?= $t ?>" aria-label="<?= $t ?>"><i class="bi bi-<?= $i ?>"></i></button></form>
            <?php endforeach; ?>
            <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="sl-acao perigo" title="Excluir a conta" aria-label="Excluir a conta" data-titulo="Excluir a conta?" data-botao="Excluir conta" data-confirmar="A conta de <?= e($x['nome']) ?> (<?= e($x['email']) ?>) será apagada e a pessoa não entra mais no sistema. Os candidatos que ela cadastrou continuam."><i class="bi bi-trash3"></i></button></form>
        <?php else: ?><small class="text-secondary">você</small><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<?php require __DIR__ . '/includes/rodape.php';
