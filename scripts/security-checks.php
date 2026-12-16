<?php
/**
 * Chequeos de seguridad estáticos del proyecto (DevSecOps).
 *
 * Se ejecuta igual en local (php scripts/security-checks.php) y en el pipeline
 * de GitHub Actions. Sale con código 1 si algún criterio falla, de modo que
 * cada incremento (módulo nuevo) queda bloqueado si introduce un riesgo.
 *
 * Criterios (alineados con OWASP Top 10):
 *  SEC-01 Sin funciones de ejecución de código/comandos (A03 Inyección)
 *  SEC-02 Sin SQL crudo: solo sentencias preparadas      (A03 Inyección SQL)
 *  SEC-03 Toda salida en vistas pasa por htmlspecialchars (A03 XSS)
 *  SEC-04 Todo formulario POST incluye token CSRF         (A01 Control de acceso / CSRF)
 *  SEC-05 Acciones que modifican datos exigen POST + CSRF (A01 / A04)
 *  SEC-06 Sin credenciales fijas en código                (A02 / A07)
 *  SEC-07 Cabeceras de seguridad HTTP activas             (A05 Configuración insegura)
 */

$root = dirname(__DIR__);
$failures = 0;

/** @return string[] */
function phpFiles(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() === 'php') {
            $out[] = $file->getPathname();
        }
    }
    sort($out);
    return $out;
}

/** @param string[] $findings */
function report(string $id, string $title, array $findings): int
{
    if (empty($findings)) {
        echo "✅ $id PASS  $title\n";
        return 0;
    }
    echo "❌ $id FAIL  $title\n";
    foreach ($findings as $f) {
        echo "     - $f\n";
    }
    return 1;
}

function rel(string $path, string $root): string
{
    return ltrim(str_replace($root, '', $path), '/');
}

$appFiles = array_merge(
    phpFiles("$root/config"),
    phpFiles("$root/models"),
    phpFiles("$root/controllers"),
    phpFiles("$root/views"),
    [$root . '/public/index.php']
);

// SEC-01: funciones peligrosas (se analizan los tokens reales, sin falsos positivos con "execute")
$dangerous = ['eval', 'exec', 'system', 'shell_exec', 'passthru', 'proc_open', 'popen', 'assert', 'unserialize'];
$findings = [];
foreach ($appFiles as $file) {
    $tokens = token_get_all((string) file_get_contents($file));
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        $t = $tokens[$i];
        $isCall = is_array($t) && ($t[0] === T_STRING || $t[0] === T_EVAL) && in_array(strtolower($t[1]), $dangerous, true);
        if (!$isCall) {
            continue;
        }
        $prev = $i > 0 ? $tokens[$i - 1] : null;
        $isMethod = is_array($prev) && in_array($prev[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON], true);
        $j = $i + 1;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if (!$isMethod && ($tokens[$j] ?? null) === '(') {
            $findings[] = rel($file, $root) . ':' . $t[2] . ' usa ' . $t[1] . '()';
        }
    }
}
$failures += report('SEC-01', 'Sin funciones de ejecución de código/comandos', $findings);

// SEC-02: SQL crudo (query/exec directos); todo debe pasar por prepare()
$findings = [];
foreach (array_merge(phpFiles("$root/models"), phpFiles("$root/controllers")) as $file) {
    foreach (file($file) as $n => $line) {
        if (preg_match('/->(query|exec)\s*\(/', $line)) {
            $findings[] = rel($file, $root) . ':' . ($n + 1) . ' consulta sin sentencia preparada';
        }
    }
}
$failures += report('SEC-02', 'Consultas SQL solo con sentencias preparadas', $findings);

// SEC-03: echo en vistas siempre con htmlspecialchars
$findings = [];
foreach (phpFiles("$root/views") as $file) {
    foreach (file($file) as $n => $line) {
        if (preg_match('/\becho\b.*\$/', $line) && strpos($line, 'htmlspecialchars') === false && strpos($line, 'Security::field') === false) {
            $findings[] = rel($file, $root) . ':' . ($n + 1) . ' salida sin escapar: ' . trim($line);
        }
    }
}
$failures += report('SEC-03', 'Salidas de vistas escapadas con htmlspecialchars (XSS)', $findings);

// SEC-04: formularios POST con token CSRF
$findings = [];
foreach (phpFiles("$root/views") as $file) {
    $src = (string) file_get_contents($file);
    $forms = preg_match_all('/<form[^>]*method="POST"/i', $src);
    $fields = preg_match_all('/Security::field\(\)/', $src);
    if ($forms > $fields) {
        $findings[] = rel($file, $root) . " tiene $forms formulario(s) POST y solo $fields token(s) CSRF";
    }
}
$failures += report('SEC-04', 'Todo formulario POST incluye token CSRF', $findings);

// SEC-05: acciones que modifican datos exigen POST + CSRF
$mutating = '/^(store|update|delete\w*|assign|release|checkIn|checkOut|adjustStock|addExercise|saveMeal)$/';
$findings = [];
foreach (phpFiles("$root/controllers") as $file) {
    $src = (string) file_get_contents($file);
    if (!preg_match_all('/public function (\w+)\s*\([^)]*\)\s*\{(.*?)\n    \}/s', $src, $m, PREG_SET_ORDER)) {
        continue;
    }
    foreach ($m as $method) {
        if (preg_match($mutating, $method[1]) && !preg_match('/requirePost\s*\(/', $method[2])) {
            $findings[] = rel($file, $root) . '::' . $method[1] . '() no exige POST + CSRF';
        }
    }
}
$failures += report('SEC-05', 'Acciones que modifican datos exigen POST + token CSRF', $findings);

// SEC-06: credenciales fijas en config/
$findings = [];
foreach (phpFiles("$root/config") as $file) {
    foreach (file($file) as $n => $line) {
        if (preg_match('/(password|passwd|secret|api_?key|token)\w*\s*(=|=>)\s*[\'"][^\'"]+[\'"]/i', $line)
            && !preg_match('/^\s*(\/\/|\*|#)/', $line)) {
            $findings[] = rel($file, $root) . ':' . ($n + 1) . ' posible credencial fija';
        }
    }
}
$failures += report('SEC-06', 'Sin credenciales fijas en el código (se usan variables de entorno)', $findings);

// SEC-07: cabeceras de seguridad
$sec = (string) file_get_contents("$root/config/Security.php");
$index = (string) file_get_contents("$root/public/index.php");
$findings = [];
foreach (['X-Content-Type-Options', 'X-Frame-Options', 'Content-Security-Policy', 'Referrer-Policy'] as $h) {
    if (strpos($sec, $h) === false) {
        $findings[] = "Falta la cabecera $h";
    }
}
if (strpos($index, 'Security::sendHeaders()') === false) {
    $findings[] = 'public/index.php no envía las cabeceras de seguridad';
}
$failures += report('SEC-07', 'Cabeceras de seguridad HTTP activas', $findings);

echo $failures === 0 ? "\nResultado: TODOS los criterios de seguridad pasan\n" : "\nResultado: $failures criterio(s) FALLAN\n";
exit($failures === 0 ? 0 : 1);
