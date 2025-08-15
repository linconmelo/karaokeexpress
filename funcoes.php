<?php
declare(strict_types=1);
session_start();

const DADOS_FILE = __DIR__ . '/dados.txt';
const USUARIOS_FILE = __DIR__ . '/usuarios.txt';

/**
 * Ensure data files exist with defaults.
 */
function init_files(): void {
    if (!file_exists(DADOS_FILE)) {
        $default = [
            'estoque' => [
                'bronze' => 5,
                'prata'  => 3,
                'ouro'   => 2,
            ],
            // locacoes: array of ['plano'=>'bronze','data'=>'YYYY-MM-DD','qtd'=>1,'cpf'=>'...','created_at'=>'...']
            'locacoes' => []
        ];
        file_put_contents(DADOS_FILE, json_encode($default, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    }
    if (!file_exists(USUARIOS_FILE)) {
        // usuarios armazenados como JSON por linha (JSONL) para fácil append e leitura
        file_put_contents(USUARIOS_FILE, "");
    }
}
init_files();

/**
 * Read JSON from dados.txt with shared lock.
 */
function db_read(): array {
    $fp = fopen(DADOS_FILE, 'r');
    if (!$fp) { throw new RuntimeException('Erro ao abrir dados.txt'); }
    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    if (!$content) $content = '{}';
    $data = json_decode($content, true);
    if (!is_array($data)) $data = [];
    if (!isset($data['estoque'])) $data['estoque'] = ['bronze'=>0,'prata'=>0,'ouro'=>0];
    if (!isset($data['locacoes'])) $data['locacoes'] = [];
    return $data;
}

/**
 * Write JSON to dados.txt with exclusive lock.
 */
function db_write(array $data): void {
    $json = json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fp = fopen(DADOS_FILE, 'c+');
    if (!$fp) { throw new RuntimeException('Erro ao escrever dados.txt'); }
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

/**
 * Get users as associative array by CPF.
 */
function users_read_all(): array {
    $users = [];
    $fp = fopen(USUARIOS_FILE, 'r');
    if ($fp) {
        flock($fp, LOCK_SH);
        while (($line = fgets($fp)) !== false) {
            $line = trim($line);
            if ($line === '') continue;
            $u = json_decode($line, true);
            if (is_array($u) && isset($u['cpf'])) {
                $users[$u['cpf']] = $u;
            }
        }
        flock($fp, LOCK_UN);
        fclose($fp);
    }
    return $users;
}

/**
 * Append a user (JSONL) with lock.
 */
function users_append(array $user): void {
    $line = json_encode($user, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    $fp = fopen(USUARIOS_FILE, 'a');
    if (!$fp) { throw new RuntimeException('Erro ao gravar usuarios.txt'); }
    flock($fp, LOCK_EX);
    fwrite($fp, $line);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

/**
 * Sanitize simple inputs.
 */
function post_str(string $key, int $maxLen = 255): string {
    $v = $_POST[$key] ?? '';
    $v = trim((string)$v);
    $v = mb_substr($v, 0, $maxLen);
    return $v;
}

function require_login(): void {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Calculate availability for a given plan and date.
 */
function disponibilidade(string $plano, string $data): int {
    $db = db_read();
    $estoque = $db['estoque'][$plano] ?? 0;
    $ocupado = 0;
    foreach ($db['locacoes'] as $loc) {
        if ($loc['plano'] === $plano && $loc['data'] === $data) {
            $ocupado += (int)$loc['qtd'];
        }
    }
    $disp = max(0, $estoque - $ocupado);
    return $disp;
}

/**
 * Get next N days availability per plan.
 */
function disponibilidade_proximos_dias(string $plano, int $dias = 60): array {
    $hoje = new DateTimeImmutable('today');
    $out = [];
    for ($i=0; $i<$dias; $i++) {
        $d = $hoje->modify("+$i day")->format('Y-m-d');
        $out[$d] = disponibilidade($plano, $d);
    }
    return $out;
}

/**
 * Create a booking if available.
 */
function criar_locacao(string $plano, string $data, int $qtd, string $cpf): array {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        return ['ok'=>false,'msg'=>'Data inválida'];
    }
    $qtd = max(1, $qtd);
    $disp = disponibilidade($plano, $data);
    if ($qtd > $disp) {
        return ['ok'=>false,'msg'=>'Estoque insuficiente para a data escolhida'];
    }
    $db = db_read();
    $db['locacoes'][] = [
        'plano' => $plano,
        'data' => $data,
        'qtd' => $qtd,
        'cpf' => $cpf,
        'created_at' => (new DateTimeImmutable())->format('c')
    ];
    db_write($db);
    return ['ok'=>true,'msg'=>'Locação criada com sucesso'];
}

/**
 * Format CPF digits only
 */
function digits(string $s): string {
    return preg_replace('/\D+/', '', $s);
}
