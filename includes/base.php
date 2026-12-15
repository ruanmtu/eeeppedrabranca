<?php
/* ======================================================================
 *  Sistema da Seleção de Estudantes — EEEP Antonio Rodrigues de Oliveira
 *  sistema interno (só com login) · dados da escola em includes/escola.php
 *  Site próprio, com banco de dados e contas de usuário próprios.
 * ====================================================================== */
declare(strict_types=1);

const SEL_VERSAO = '52';
require_once __DIR__ . '/escola.php';
const SEL_RAIZ_ESCOLA = ESCOLA['site'];
const SEL_DISC_PADRAO = ['Língua Portuguesa', 'Matemática', 'Ciências', 'História', 'Geografia', 'Arte', 'Educação Física', 'Língua Inglesa', 'Ensino Religioso (Ética)'];

/* ---------- configuração: includes/config.php (fica só no servidor; modelo em config.exemplo.php) ---------- */
if (is_file(__DIR__ . '/config.php')) require_once __DIR__ . '/config.php';
ini_set('display_errors', (defined('EXIBIR_ERROS') && EXIBIR_ERROS) || getenv('SELECAO_SQLITE') ? '1' : '0');
date_default_timezone_set('America/Fortaleza');

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');

session_name('SELECAO');
/* sessão dura até 8 h sem uso: a Hostinger apaga sessões paradas há 24 min por padrão, e preencher um candidato
   com os documentos pode levar mais que isso. As sessões ficam numa pasta própria (fora do alcance da limpeza de
   outros sites do servidor) e a página aberta avisa o servidor de tempos em tempos (manter.php). */
ini_set('session.gc_maxlifetime', '28800');
$_sess = __DIR__ . '/sessoes';
if ((is_dir($_sess) || @mkdir($_sess, 0700)) && is_writable($_sess)) {
    if (!is_file($_sess . '/.htaccess')) @file_put_contents($_sess . '/.htaccess', "Require all denied\n");
    session_save_path($_sess); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '200');
}
unset($_sess);
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

/* ---------- banco ---------- */
function db(bool $reconectar = false): PDO
{
    static $pdo = null;
    if ($reconectar) $pdo = null;
    if ($pdo) return $pdo;
    $op = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    if ($sq = getenv('SELECAO_SQLITE')) { $pdo = new PDO('sqlite:' . $sq, null, null, $op); }   // só nos testes locais
    else {
        if (!defined('DB_HOST')) { http_response_code(503); exit('Falta o arquivo includes/config.php no servidor (veja config.exemplo.php).'); }
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $op);
            $pdo->exec("SET time_zone = '-03:00'");
        } catch (PDOException $e) {
            error_log('[selecao] banco: ' . $e->getMessage());
            http_response_code(503); exit('<!doctype html><meta charset="utf-8"><p style="font-family:sans-serif;margin:20vh auto;max-width:480px">Sistema temporariamente indisponível. Tente novamente em instantes.</p>');
        }
    }
    sel_migrar($pdo);
    return $pdo;
}
function eh_mysql(): bool { return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'; }
function q(string $sql, array $p = []): PDOStatement
{
    try { $s = db()->prepare($sql); $s->execute($p); return $s; }
    catch (PDOException $e) {
        /* a hospedagem fecha a conexão parada: reconecta e repete uma vez */
        if (!preg_match('/gone away|Lost connection|2006|2013/i', $e->getMessage())) throw $e;
        $s = db(true)->prepare($sql); $s->execute($p); return $s;
    }
}
function q_um(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function q_todos(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function q_valor(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

function sel_migrar(PDO $pdo): void
{
    $my = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $my ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fim = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $tem = fn($t) => $my ? (bool)$pdo->query("SHOW TABLES LIKE '$t'")->fetch() : (bool)$pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='$t'")->fetch();
    if ($tem('sel_candidatos')) { sel_migrar_colunas($pdo, $my); return; }
    $pdo->exec("CREATE TABLE IF NOT EXISTS sel_usuarios (id $id, nome VARCHAR(120) NOT NULL, email VARCHAR(160) NOT NULL UNIQUE, senha_hash VARCHAR(255) NOT NULL,
        papel VARCHAR(20) NOT NULL DEFAULT 'digitador', ativo TINYINT NOT NULL DEFAULT 1, criado_em DATETIME NOT NULL, ultimo_acesso DATETIME NULL)$fim");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sel_config (chave VARCHAR(60) PRIMARY KEY, valor TEXT NULL)$fim");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sel_log (id $id, usuario_id INT NULL, acao VARCHAR(40) NOT NULL, detalhe VARCHAR(255) NULL, criado_em DATETIME NOT NULL)$fim");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sel_candidatos (id $id, ano INT NOT NULL, nome VARCHAR(160) NOT NULL, cpf VARCHAR(14) NULL, nascimento DATE NULL,
        pai VARCHAR(160) NULL, mae VARCHAR(160) NULL, email VARCHAR(160) NULL, telefone VARCHAR(30) NULL, endereco VARCHAR(255) NULL, bairro VARCHAR(120) NULL, cidade VARCHAR(120) NULL,
        escola_origem VARCHAR(160) NULL, curso VARCHAR(60) NOT NULL, cota_bairro TINYINT NOT NULL DEFAULT 0, pcd TINYINT NOT NULL DEFAULT 0,
        notas TEXT NULL, media DECIMAL(8,5) NULL, situacao VARCHAR(20) NOT NULL DEFAULT 'ativo', obs VARCHAR(500) NULL,
        criado_por INT NULL, criado_em DATETIME NOT NULL, atualizado_por INT NULL, atualizado_em DATETIME NULL)$fim");
    $pdo->exec('CREATE UNIQUE INDEX sel_cand_cpf ON sel_candidatos (ano, cpf)');
    $pdo->exec('CREATE INDEX sel_cand_curso ON sel_candidatos (ano, curso)');
    sel_migrar_colunas($pdo, $my);
}
/* v2: naturalidade, sexo, titular do comprovante e CEP */
function sel_migrar_colunas(PDO $pdo, bool $my): void
{
    $cols = $my ? array_column($pdo->query('SHOW COLUMNS FROM sel_candidatos')->fetchAll(), 'Field') : array_column($pdo->query('PRAGMA table_info(sel_candidatos)')->fetchAll(), 'name');
    foreach (['naturalidade' => 'VARCHAR(120) NULL', 'sexo' => 'VARCHAR(20) NULL', 'titular' => 'VARCHAR(160) NULL', 'cep' => 'VARCHAR(10) NULL', 'rede' => 'VARCHAR(20) NULL', 'deficiencias' => 'VARCHAR(255) NULL',
              /* v36: telefone do responsável (contato principal) e marca de ficha impressa */
              'telefone_resp' => 'VARCHAR(30) NULL', 'impresso_em' => 'DATETIME NULL', 'impresso_por' => 'INT NULL',
              /* v37: documentos de matrícula impressos (requerimento, ficha de saúde, perfil e termo) */
              'matricula_impressa_em' => 'DATETIME NULL', 'matricula_impressa_por' => 'INT NULL'] as $c => $t)
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE sel_candidatos ADD COLUMN $c $t");
    /* v38: foto do usuário (guardada no banco, já reduzida a 400×400 no navegador) */
    $ucols = $my ? array_column($pdo->query('SHOW COLUMNS FROM sel_usuarios')->fetchAll(), 'Field') : array_column($pdo->query('PRAGMA table_info(sel_usuarios)')->fetchAll(), 'name');
    if (!in_array('foto', $ucols, true)) $pdo->exec('ALTER TABLE sel_usuarios ADD COLUMN foto ' . ($my ? 'MEDIUMTEXT' : 'TEXT') . ' NULL');
    if (!in_array('foto_em', $ucols, true)) $pdo->exec('ALTER TABLE sel_usuarios ADD COLUMN foto_em DATETIME NULL');
    /* v3: número de inscrição por curso (001-ADM, 001-ENF…). Quem já estava cadastrado recebe pela ordem de cadastro. */
    if (!in_array('inscricao', $cols, true)) {
        $pdo->exec('ALTER TABLE sel_candidatos ADD COLUMN inscricao VARCHAR(20) NULL');
        $pdo->exec('ALTER TABLE sel_candidatos ADD COLUMN inscricao_seq INT NULL');
        $seq = [];
        foreach ($pdo->query('SELECT id, ano, curso FROM sel_candidatos ORDER BY criado_em, id')->fetchAll() as $r) {
            $k = $r['ano'] . '|' . $r['curso']; $seq[$k] = ($seq[$k] ?? 0) + 1;
            $pdo->prepare('UPDATE sel_candidatos SET inscricao_seq = ?, inscricao = ? WHERE id = ?')->execute([$seq[$k], sprintf('%03d-%s', $seq[$k], sel_sigla((string)$r['curso'])), $r['id']]);
        }
        try { $pdo->exec('CREATE UNIQUE INDEX sel_cand_insc ON sel_candidatos (ano, inscricao)'); } catch (Throwable $t) {}
    }
    /* v6: o estudante concorre por UMA cota — PcD ou residência na região da escola (além da ampla da rede). Quem já tinha
       as duas marcadas fica com a PcD (dá para trocar na ficha). */
    if (!in_array('concorre_pcd', $cols, true)) {
        $pdo->exec('ALTER TABLE sel_candidatos ADD COLUMN concorre_pcd TINYINT NOT NULL DEFAULT 0');
        $pdo->exec('UPDATE sel_candidatos SET concorre_pcd = pcd');
        $pdo->exec('UPDATE sel_candidatos SET cota_bairro = 0 WHERE concorre_pcd = 1');
    }
    /* v7: "Ensino Religioso" passa a se chamar "Ensino Religioso (Ética)" (Ética e Cidadania entra nele) e todo inglês vira
       "Língua Inglesa": renomeia as disciplinas das notas já cadastradas (uma vez só) */
    $feito = $pdo->query("SELECT valor FROM sel_config WHERE chave = 'mig_v7_disc'")->fetchColumn();
    if (!$feito) {
        foreach ($pdo->query('SELECT id, notas FROM sel_candidatos WHERE notas IS NOT NULL')->fetchAll() as $c) {
            $n = json_decode((string)$c['notas'], true); if (!is_array($n)) continue; $mudou = false;
            foreach ($n as $a => $discs) { if (!is_array($discs)) continue; $novo = [];
                foreach ($discs as $d => $v) { $d2 = sel_disc_nome((string)$d); if ($d2 !== $d) $mudou = true; if (!isset($novo[$d2]) || $novo[$d2] === null || $novo[$d2] === '') $novo[$d2] = $v; }
                $n[$a] = $novo; }
            if ($mudou) $pdo->prepare('UPDATE sel_candidatos SET notas = ? WHERE id = ?')->execute([json_encode($n, JSON_UNESCAPED_UNICODE), $c['id']]);
        }
        $pdo->prepare('INSERT INTO sel_config (chave, valor) VALUES (?, ?)')->execute(['mig_v7_disc', '1']);
    }
    /* v8: média por disciplina sempre dividida por 4 (ano sem nota conta zero): recalcula as médias já salvas, uma vez */
    if (!$pdo->query("SELECT valor FROM sel_config WHERE chave = 'mig_v8_media4'")->fetchColumn()) {
        foreach ($pdo->query('SELECT id, notas FROM sel_candidatos WHERE notas IS NOT NULL')->fetchAll() as $c)
            $pdo->prepare('UPDATE sel_candidatos SET media = ? WHERE id = ?')->execute([notas_media(json_decode((string)$c['notas'], true) ?: [])['media'], $c['id']]);
        $pdo->prepare('INSERT INTO sel_config (chave, valor) VALUES (?, ?)')->execute(['mig_v8_media4', '1']);
    }
    /* v5: média com 5 casas (menos empate); recalcula as que já existem */
    if ($my) {
        $tipo = ''; foreach ($pdo->query('SHOW COLUMNS FROM sel_candidatos')->fetchAll() as $c) if ($c['Field'] === 'media') $tipo = strtolower((string)$c['Type']);
        if ($tipo !== '' && !str_contains($tipo, ',5')) {
            $pdo->exec('ALTER TABLE sel_candidatos MODIFY media DECIMAL(8,5) NULL');
            foreach ($pdo->query('SELECT id, notas FROM sel_candidatos WHERE notas IS NOT NULL')->fetchAll() as $c)
                $pdo->prepare('UPDATE sel_candidatos SET media = ? WHERE id = ?')->execute([notas_media(json_decode((string)$c['notas'], true) ?: [])['media'], $c['id']]);
        }
    }
}
/** nome da disciplina no sistema: Ensino Religioso / Ética e Cidadania → "Ensino Religioso (Ética)"; Inglês → "Língua Inglesa" */
function sel_disc_nome(string $d): string
{
    if (preg_match('/religi|(?<![\p{L}])[ée]tica/iu', $d)) return 'Ensino Religioso (Ética)';
    if (preg_match('/ingl[eê]s/iu', $d)) return 'Língua Inglesa';
    return $d;
}
/** cor de cada curso (a mesma dos documentos impressos): [cor forte, fundo claro] */
function sel_cor_curso(string $c): array
{
    $t = mb_strtolower($c);
    if (str_contains($t, 'inform')) return ['#d92d20', '#fef3f2'];
    if (str_contains($t, 'admin')) return ['#1d5fb0', '#e8f0fb'];
    if (str_contains($t, 'enferm')) return ['#178533', '#e8f4e9'];
    if (str_contains($t, 'intelig') || preg_match('/\bia\b/u', $t)) return ['#6b3fa0', '#f1ebf9'];
    return ['#13692a', '#e8f4e9'];
}
/** sigla do curso no número de inscrição */
/** tipos de deficiência da ficha de inscrição (a–j) */
const SEL_DEFICIENCIAS = ['Baixa visão', 'Cegueira', 'Visão monocular', 'Deficiência auditiva', 'Deficiência física', 'Deficiência intelectual', 'Surdez', 'Surdocegueira', 'Deficiência múltipla', 'Transtorno do espectro autista (TEA)'];
/** tipo de rede de ensino */
const SEL_REDES = ['nao_aplica' => 'Não se aplica', 'publica' => 'Rede pública', 'privada' => 'Rede privada'];
function sel_sigla(string $curso): string
{
    $n = mb_strtoupper(sem_acento($curso));
    $fixas = ['ADMINISTRACAO' => 'ADM', 'ENFERMAGEM' => 'ENF', 'INFORMATICA' => 'INF', 'INTELIGENCIA ARTIFICIAL' => 'IA'];
    if (isset($fixas[$n])) return $fixas[$n];
    $p = array_values(array_filter(preg_split('/[^A-Z0-9]+/', $n), fn($w) => strlen($w) > 2));
    if (count($p) >= 2) return implode('', array_map(fn($w) => $w[0], array_slice($p, 0, 3)));
    return substr($p[0] ?? 'CUR', 0, 3);
}
/** próximo número de inscrição do curso no ano (o definitivo é dado ao salvar) */
function sel_proxima_inscricao(string $curso, ?int $ano = null): array
{
    /* conta pela sigla do número (…-INF), não pelo curso: quem trocou de curso mantendo o número antigo continua
       "ocupando" aquele número no curso de origem, e não mexe na numeração do curso novo */
    $n = (int)q_valor('SELECT MAX(inscricao_seq) FROM sel_candidatos WHERE ano = ? AND inscricao LIKE ?', [$ano ?? sel_ano(), '%-' . sel_sigla($curso)]) + 1;
    return [$n, sprintf('%03d-%s', $n, sel_sigla($curso))];
}

/* ---------- utilidades ---------- */
function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirecionar(string $u): never { header('Location: ' . $u); exit; }
function eh_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function agora(): string { return date('Y-m-d H:i:s'); }
function flash(string $tipo, string $msg): void { $_SESSION['flash'][] = [$tipo, $msg]; }
function flash_html(): string
{
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $h .= '<div class="sl-aviso ' . e($t) . '"><i class="bi bi-' . ($t === 'erro' ? 'exclamation-octagon' : ($t === 'atencao' ? 'exclamation-triangle' : 'check-circle')) . '"></i><span>' . e($m) . '</span></div>';
    unset($_SESSION['flash']);
    return $h;
}
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_verificar(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { http_response_code(400); exit('Formulário expirado. Volte, recarregue a página e tente de novo.'); }
}
function registrar(string $acao, string $det = ''): void
{
    try { q('INSERT INTO sel_log (usuario_id, acao, detalhe, criado_em) VALUES (?, ?, ?, ?)', [$_SESSION['sel_uid'] ?? null, $acao, mb_substr($det, 0, 255), agora()]); } catch (Throwable $e) {}
}
function so_digitos(?string $s): string { return preg_replace('/\D+/', '', (string)$s); }
function cpf_valido(string $c): bool
{
    $c = so_digitos($c);
    if (strlen($c) !== 11 || preg_match('/^(\d)\1{10}$/', $c)) return false;
    for ($t = 9; $t < 11; $t++) { $s = 0; for ($i = 0; $i < $t; $i++) $s += (int)$c[$i] * ($t + 1 - $i); if ((int)$c[$t] !== ((10 * $s) % 11) % 10) return false; }
    return true;
}
function cpf_fmt(?string $c): string { $c = so_digitos($c); return strlen($c) === 11 ? substr($c, 0, 3) . '.' . substr($c, 3, 3) . '.' . substr($c, 6, 3) . '-' . substr($c, 9) : (string)$c; }
function nome_proprio(string $n): string
{
    $n = trim(preg_replace('/\s+/', ' ', $n)); if ($n === '') return '';
    $min = ['da', 'de', 'do', 'das', 'dos', 'e'];
    return implode(' ', array_map(fn($p, $i) => $i > 0 && in_array(mb_strtolower($p), $min, true) ? mb_strtolower($p) : mb_convert_case(mb_strtolower($p), MB_CASE_TITLE), explode(' ', $n), array_keys(explode(' ', $n))));
}
function sem_acento(string $s): string { return strtolower(strtr($s, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c','Á'=>'a','À'=>'a','Â'=>'a','Ã'=>'a','É'=>'e','Ê'=>'e','Í'=>'i','Ó'=>'o','Ô'=>'o','Õ'=>'o','Ú'=>'u','Ç'=>'c'])); }
function nota_fmt($v, int $c = 2): string { return $v === null || $v === '' ? '—' : number_format((float)$v, $c, ',', '.'); }

/* ---------- configuração da seleção ---------- */
function cfg(string $k, $padrao = null)
{
    static $cache = null;
    if ($cache === null) { $cache = []; foreach (q_todos('SELECT chave, valor FROM sel_config') as $r) $cache[$r['chave']] = $r['valor']; }
    return array_key_exists($k, $cache) ? $cache[$k] : $padrao;
}
function cfg_gravar(string $k, ?string $v): void
{
    if (eh_mysql()) q('INSERT INTO sel_config (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)', [$k, $v]);
    else q('INSERT INTO sel_config (chave, valor) VALUES (?, ?) ON CONFLICT(chave) DO UPDATE SET valor = excluded.valor', [$k, $v]);
}
function sel_ano(): int { return (int)cfg('ano', '2027'); }
/** cursos: [nome => [total, pcd, bairro]] */
/** modalidades de vaga do Edital 001/2026 (Anexo I) e quantas vagas cada uma tem por curso */
const SEL_MODALIDADES = ['pcd' => 'Reserva PcD', 'reg_pub' => 'Regional · rede pública', 'reg_priv' => 'Regional · rede privada', 'ampla_pub' => 'Ampla · rede pública', 'ampla_priv' => 'Ampla · rede privada'];
const SEL_VAGAS_PADRAO = ['pcd' => 2, 'reg_pub' => 10, 'reg_priv' => 3, 'ampla_pub' => 24, 'ampla_priv' => 6];
/** cursos: [nome => [0 => total, 'pcd' => 2, 'reg_pub' => 10, 'reg_priv' => 3, 'ampla_pub' => 24, 'ampla_priv' => 6]]
 *  (configuração antiga [total, pcd, bairro] vira o quadro do Anexo I) */
function sel_cursos(): array
{
    $c = json_decode((string)cfg('cursos', ''), true);
    if (!is_array($c) || !$c) $c = array_fill_keys(['Administração', 'Enfermagem', 'Informática', 'Inteligência Artificial'], SEL_VAGAS_PADRAO);
    foreach ($c as $n => $v) {
        $v = is_array($v) && isset($v['pcd']) ? $v : SEL_VAGAS_PADRAO;
        $v = array_map('intval', array_intersect_key($v + SEL_VAGAS_PADRAO, SEL_VAGAS_PADRAO));
        $c[$n] = [0 => array_sum($v)] + $v;
    }
    return $c;
}
/* cota da região da escola: o comprovante de residência está no nome da mãe ou do pai?
   'mae' / 'pai' = sim; 'outro' = outro titular (exige a declaração de residência escrita à mão pelo responsável);
   'sem' = titular não informado no sistema (conferir na pasta). Ignora acentos, maiúsculas e "de/da/dos";
   aceita nome abreviado no comprovante (todas as partes dele aparecem no nome da mãe/pai, com ao menos 2 partes). */
function sel_comprovante(array $x): string
{
    $partes = fn($n) => array_values(array_diff(preg_split('/\s+/', trim(preg_replace('/[^a-z ]+/', ' ', sem_acento((string)$n)))), ['', 'de', 'da', 'do', 'das', 'dos', 'e']));
    $t = $partes($x['titular'] ?? '');
    if (!$t) return 'sem';
    foreach (['mae', 'pai'] as $k) {
        $p = $partes($x[$k] ?? '');
        if ($p && ($t === $p || (count($t) >= 2 && $t[0] === $p[0] && !array_diff($t, $p)))) return $k;
    }
    return 'outro';
}
function sel_bairros(): array
{
    $b = json_decode((string)cfg('bairros', ''), true);
    return is_array($b) && $b ? $b : ESCOLA['bairros'];
}
function eh_bairro_cota(?string $bairro, ?string $endereco = ''): bool
{
    $t = ' ' . preg_replace('/[^a-z0-9]+/', ' ', sem_acento(($bairro ?? '') . ' ' . ($endereco ?? ''))) . ' ';
    foreach (sel_bairros() as $b) { $n = ' ' . preg_replace('/[^a-z0-9]+/', ' ', sem_acento($b)) . ' '; if (trim($n) !== '' && str_contains($t, $n)) return true; }
    return false;
}

/* ---------- notas e média ---------- */
/* ---------- notas e média ---------- */
/** notas: {"6": {"disc": nota}, "7": {...}, "8": {...}, "9": {"disc": [b1, b2, b3, b4]}} */
function notas_media(array $n): array
{
    /* Regra da escola: a média de cada disciplina é a SOMA das notas do 6º ao 9º ano dividida SEMPRE por 4
       (ano sem nota no histórico conta como zero, não diminui o divisor). A média geral é a média dessas
       médias por disciplina, ou seja: soma de todas as notas ÷ (4 × número de disciplinas). */
    $soma = 0.0; $qtd = 0; $porAno = []; $discs = [];
    foreach (['6', '7', '8', '9'] as $a) {
        $sa = 0.0; $qa = 0;
        foreach ((array)($n[$a] ?? []) as $d => $v) {
            $v = sel_nota_valor($v);
            if ($v === null) continue;
            $sa += $v; $qa++; $discs[mb_strtolower(trim((string)$d))] = true;
        }
        $porAno[$a] = $qa ? $sa / $qa : null; $soma += $sa; $qtd += $qa;
    }
    $nd = count($discs);
    return ['media' => $nd ? round($soma / (4 * $nd), 5) : null, 'qtd' => $qtd, 'anos' => $porAno, 'disciplinas' => $nd];
}
/** nota guardada (número ou lista de bimestres) → número, ou null se não tem nota */
function sel_nota_valor($v): ?float
{
    if (is_array($v)) { $b = array_values(array_filter($v, fn($x) => $x !== null && $x !== '' && is_numeric($x))); if (!$b) return null; $v = array_sum($b) / count($b); }
    return ($v === null || $v === '' || !is_numeric($v)) ? null : (float)$v;
}

/* ---------- login ---------- */
function usuario(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = empty($_SESSION['sel_uid']) ? null : q_um('SELECT id, nome, email, papel, ativo, foto_em FROM sel_usuarios WHERE id = ? AND ativo = 1', [$_SESSION['sel_uid']]);
    if (!$u) unset($_SESSION['sel_uid']);
    return $u;
}
function exigir_login(): array
{
    $u = usuario();
    $expirou = $u && time() - ($_SESSION['sel_visto'] ?? time()) > 8 * 3600;   // 8 h sem uso
    if (!$u || $expirou) {
        if (!$u && !q_valor('SELECT COUNT(*) FROM sel_usuarios')) redirecionar('instalar.php');
        unset($_SESSION['sel_uid'], $_SESSION['sel_visto']);
        /* a sessão caiu no meio de um cadastro: guarda o que foi preenchido e volta para a mesma tela depois do login */
        $tela = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if (eh_post() && $tela === 'candidato.php' && ($_POST['acao'] ?? '') !== 'excluir') {
            $f = $_POST; unset($f['csrf']); $_SESSION['sel_form'] = $f;
            $_SESSION['sel_volta'] = 'candidato.php' . (!empty($_POST['id']) ? '?id=' . (int)$_POST['id'] : '');
            redirecionar('index.php?expirou=1&guardou=1');
        }
        if (!eh_post() && preg_match('/^[a-z_]+\.php$/', $tela) && $tela !== 'index.php') $_SESSION['sel_volta'] = $tela . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        redirecionar($u || $expirou ? 'index.php?expirou=1' : 'index.php');
    }
    $_SESSION['sel_visto'] = time();
    return $u;
}
function exigir_admin(): array
{
    $u = exigir_login();
    if ($u['papel'] !== 'admin') { flash('erro', 'Só o administrador da seleção pode abrir essa página.'); redirecionar('candidatos.php'); }
    return $u;
}
function eh_admin(): bool { return (usuario()['papel'] ?? '') === 'admin'; }


/* ---------- classificação (Edital 001/2026) ---------- */
/** média de uma disciplina (6º ao 9º) pelo nome: "portugu", "matem" */
function sel_media_disc(array $n, string $padrao): ?float
{
    /* média da disciplina (desempate): soma do 6º ao 9º ÷ 4, como na média geral */
    $soma = 0.0; $tem = false;
    foreach (['6', '7', '8', '9'] as $a) foreach ((array)($n[$a] ?? []) as $d => $v) {
        if (!preg_match('/' . $padrao . '/i', sem_acento((string)$d))) continue;
        $v = sel_nota_valor($v); if ($v === null) continue;
        $soma += $v; $tem = true;
    }
    return $tem ? $soma / 4 : null;
}
/** ordem do edital (item 3): maior média geral; mais velho; maior média de Língua Portuguesa; maior média de Matemática */
function sel_chave_ordem(array $c): array
{
    $n = json_decode((string)$c['notas'], true) ?: [];
    return [round((float)$c['media'], 5), $c['nascimento'] ? -strtotime($c['nascimento']) : -PHP_INT_MAX,
            round(sel_media_disc($n, 'portugu') ?? -1, 3), round(sel_media_disc($n, 'matem') ?? -1, 3)];
}
/**
 * Classificação de um curso pelo Edital 001/2026 (item 4, fluxo proposto para validação da comissão):
 * 1) ordena pela média e desempates; 2) reserva PcD (lista única das duas redes); 3) reservas regionais da pública e
 * da privada (residência na região da escola), pulando quem já tem vaga; 4) ampla da rede de cada um, incluindo quem ficou fora
 * das reservas; 5) cada estudante ocupa uma vaga só. Sobra de PcD vai para a rede pública (config: ampla ou regional);
 * sobra da região da escola vai para a ampla da mesma rede; sobra da ampla fica PENDENTE para a comissão. Empate que persiste após Matemática é sinalizado.
 */
function sel_classificar(string $curso): array
{
    $V = sel_cursos()[$curso] ?? ([0 => 45] + SEL_VAGAS_PADRAO);
    $lista = q_todos("SELECT * FROM sel_candidatos WHERE ano = ? AND curso = ? AND situacao = 'ativo' AND media IS NOT NULL", [sel_ano(), $curso]);
    foreach ($lista as &$x) { $x['_k'] = sel_chave_ordem($x); $x['vaga'] = null; $x['listas'] = []; $x['pos_vaga'] = null; } unset($x);
    usort($lista, fn($a, $b) => $b['_k'] <=> $a['_k'] ?: $a['id'] <=> $b['id']);
    foreach ($lista as $i => &$x) { $x['pos_geral'] = $i + 1; $x['empate'] = ($i > 0 && $lista[$i - 1]['_k'] === $x['_k']) || (isset($lista[$i + 1]) && $lista[$i + 1]['_k'] === $x['_k']); } unset($x);
    /* em quais listas cada um está e a posição dele em cada uma */
    $elegivel = [
        'pcd' => fn($x) => (int)($x['concorre_pcd'] ?? $x['pcd']) === 1,
        'reg_pub' => fn($x) => (int)$x['cota_bairro'] === 1 && $x['rede'] === 'publica',
        'reg_priv' => fn($x) => (int)$x['cota_bairro'] === 1 && $x['rede'] === 'privada',
        'ampla_pub' => fn($x) => $x['rede'] === 'publica',
        'ampla_priv' => fn($x) => $x['rede'] === 'privada',
    ];
    foreach ($elegivel as $m => $pode) { $p = 0; foreach ($lista as &$x) if ($pode($x)) $x['listas'][$m] = ++$p; unset($x); }
    $usados = array_fill_keys(array_keys(SEL_MODALIDADES), 0); $cap = array_intersect_key($V, $usados);
    $preenche = function (string $m) use (&$lista, &$usados, &$cap, $elegivel) {
        foreach ($lista as &$x) { if ($usados[$m] >= $cap[$m]) break; if ($x['vaga'] === null && $elegivel[$m]($x)) { $x['vaga'] = $m; $x['pos_vaga'] = $x['listas'][$m]; $usados[$m]++; } } unset($x);
    };
    $pend = [];
    $preenche('pcd');
    $sobraPcd = $cap['pcd'] - $usados['pcd'];
    if ($sobraPcd > 0) { $para = cfg('sobra_pcd', 'ampla_pub') === 'reg_pub' ? 'reg_pub' : 'ampla_pub'; $cap[$para] += $sobraPcd; $pend[] = "$sobraPcd vaga(s) PcD sem candidato habilitado foram para a rede pública (" . SEL_MODALIDADES[$para] . '), como definido nas configurações. Confirmar com a comissão.'; }
    foreach (['reg_pub', 'reg_priv'] as $m) $preenche($m);
    /* residência na região da escola sem candidato: a vaga passa para a ampla da mesma rede, e o total da rede não muda
       (privada: nenhum da região da escola = 9 na ampla; 1 = 8; 2 = 7; 3 ou mais = 6; pública: o mesmo com as 10 vagas).
       Quem da região da escola ficar fora das vagas dele continua concorrendo na ampla da rede pela média (item 7.2). */
    foreach (['reg_pub' => 'ampla_pub', 'reg_priv' => 'ampla_priv'] as $reg => $amp) {
        $sobra = $cap[$reg] - $usados[$reg];
        if ($sobra > 0) { $cap[$amp] += $sobra; $cap[$reg] = $usados[$reg]; }
    }
    foreach (['ampla_pub', 'ampla_priv'] as $m) $preenche($m);
    foreach (['reg_pub', 'reg_priv', 'ampla_pub', 'ampla_priv'] as $m) if ($cap[$m] > $usados[$m]) $pend[] = ($cap[$m] - $usados[$m]) . ' vaga(s) de ' . SEL_MODALIDADES[$m] . ' sem candidato: o edital não define o remanejamento, decisão da comissão.';
    $semRede = count(array_filter($lista, fn($x) => !in_array($x['rede'], ['publica', 'privada'], true)));
    if ($semRede) $pend[] = "$semRede candidato(s) sem a rede (pública/privada) marcada não entram nas listas de ampla e regional: complete o cadastro.";
    $pcdSemRede = count(array_filter($lista, fn($x) => (int)$x['pcd'] && $x['vaga'] === null && !in_array($x['rede'], ['publica', 'privada'], true)));
    if ($pcdSemRede) $pend[] = "$pcdSemRede candidato(s) PcD fora das vagas PcD estão com rede \"não se aplica\": sem a rede, não dá para levá-los para a ampla da rede (item 7.2).";
    $empates = array_filter($lista, fn($x) => $x['empate'] && ($x['vaga'] !== null || array_filter($lista, fn($y) => $y['_k'] === $x['_k'] && $y['vaga'] !== null)));
    if ($empates) $pend[] = count($empates) . ' candidato(s) empatados mesmo depois de Matemática, afetando a classificação: decisão da comissão (marcados com ⚠).';
    /* espera: ordem de classificação de quem ficou sem vaga (cada um continua nas listas em que é elegível) */
    $esp = 0; foreach ($lista as &$x) if ($x['vaga'] === null) $x['espera'] = ++$esp; unset($x);
    $total = array_sum($usados);
    if ($total > $V[0]) $pend[] = 'Atenção: mais selecionados do que vagas.';
    return ['lista' => $lista, 'vagas' => $cap + ['total' => $V[0]], 'usados' => $usados, 'pendencias' => $pend];
}
