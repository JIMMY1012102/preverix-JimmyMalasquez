<?php
session_start();
$_SESSION['token'] ??= bin2hex(random_bytes(16));

const EVIDENCIAS = ['Confirmado por el cliente', 'Declarado por el profesional',
    'Corroborado por fuentes independientes', 'Reportado por tercero',
    'Sugerido por PREVERIX', 'Pendiente o en conflicto', 'Validado por el usuario'];
const VIGENCIAS = ['Vigente con evidencia', 'Vigencia pendiente', 'Histórico'];

function conexion(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $archivo = __DIR__ . '/../config.local.php';
        if (!is_file($archivo)) {
            exit('Falta app/config.local.php: copie config.example.php.');
        }
        $c = require $archivo;
        $pdo = new PDO($c['dsn'], $c['usuario'], $c['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

/** Sentencia preparada: el texto del usuario viaja solo como parámetro. */
function consulta(string $sql, array $params = []): PDOStatement
{
    $s = conexion()->prepare($sql);
    $s->execute($params);
    return $s;
}

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Lee un campo de formulario como texto (nunca como arreglo). */
function campo(array $origen, string $nombre): string
{
    $v = $origen[$nombre] ?? '';
    return is_string($v) ? trim($v) : '';
}

function simulado(mixed $codigo): string
{
    return $codigo ? ' <span class="sim">Simulado · ' . e($codigo) . '</span>' : '';
}

function insignias(array $a): string
{
    $clase = $a['estado_evidencia'] === 'Sugerido por PREVERIX' ? 'sugerido'
        : ($a['estado_evidencia'] === 'Confirmado por el cliente' ? 'confirmado' : '');
    return '<span class="ev ' . $clase . '">' . e($a['estado_evidencia']) . '</span> '
        . '<span class="vig">' . e($a['estado_vigencia']) . '</span>';
}
