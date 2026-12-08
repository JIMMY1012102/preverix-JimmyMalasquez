<?php
$raiz = dirname(__DIR__);
require "$raiz/src/inicio.php";
require "$raiz/src/Repositorios/DirectorioRepositorio.php";
require "$raiz/src/Repositorios/AfirmacionRepositorio.php";
require "$raiz/src/Repositorios/ExpedienteRepositorio.php";
require "$raiz/src/Servicios/EvidenciaServicio.php";
require "$raiz/src/Servicios/ExtractorServicio.php";
require "$raiz/src/Servicios/Verificador.php";

$paginas = ['expediente' => 'ficha-expediente', 'directorio' => 'directorio-mapa',
    'detalle' => 'detalle-evidencia', 'afirmacion' => 'registrar-afirmacion',
    'extraer' => 'extraer-afirmaciones'];
$p = campo($_GET, 'p') ?: 'directorio';
$vista = $paginas[$p] ?? 'directorio-mapa';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['token'], campo($_POST, 'token'))) {
    http_response_code(400);
    exit('Formulario vencido. Recargue la página.');
}

ob_start();
require "$raiz/vistas/$vista.php";
$contenido = ob_get_clean();
require "$raiz/vistas/plantilla.php";
