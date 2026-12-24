<?php
declare(strict_types=1);
require_once __DIR__ . '/funciones.php';

const VERSION_RECURSOS = '15';

/** Icono de trazo recto, del mismo juego en todo el sistema. */
function icono(string $n, string $clase = ''): string {
    static $d = [
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>', 'cerrar' => '<path d="M5 5l14 14M19 5 5 19"/>',
        'luna' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"/>',
        'sol' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M5 5l1.7 1.7M17.3 17.3 19 19M5 19l1.7-1.7M17.3 6.7 19 5"/>',
        'salir' => '<path d="M14 4H5v16h9M10 12h11M17 8l4 4-4 4"/>', 'mas' => '<path d="M12 4v16M4 12h16"/>',
        'bajar' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>', 'subir' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'imprimir' => '<path d="M7 9V3h10v6M7 17H3V9h18v8h-4M7 14h10v7H7z"/>', 'izq' => '<path d="M15 5l-7 7 7 7"/>', 'der' => '<path d="M9 5l7 7-7 7"/>',
        'propuesta' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM17 13v8M13 17h8"/>',
    ];
    return '<svg class="ico ' . $clase . '" viewBox="0 0 24 24" aria-hidden="true">' . $d[$n] . '</svg>';
}

/** <head> común; aplica el tema antes de pintar para evitar parpadeos. */
function cabeza(string $titulo): void {
    $v = VERSION_RECURSOS; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($titulo)?> · Carga horaria UNT</title><meta name="theme-color" content="#141c42">
<script>(function(){var t;try{t=localStorage.getItem('unt-tema')}catch(e){}if(t!=='dark'&&t!=='light')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.theme=t})()</script>
<link rel="icon" type="image/png" href="assets/logo_unt.png">
<link rel="preload" href="assets/fuentes/archivo.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/estilos.css?v=<?=$v?>"></head>
<?php }

function pagina_inicio(string $titulo, string $activo): void {
    $links = ['dashboard' => ['dashboard.php', 'Inicio'], 'horarios' => ['horarios.php', 'Horarios'], 'carga' => ['carga.php', 'Carga'], 'jornada' => ['jornada.php', 'Jornada'],
        'docentes' => ['index.php', 'Docentes'], 'aulas' => ['aulas.php', 'Aulas'], 'importar' => ['importar.php', 'Importar'], 'reportes' => ['reportes.php', 'Reportes']];
    if (!es_personal()) $links = ['jornada' => ['jornada.php', 'Mi jornada'], 'horarios' => $links['horarios']];
    $cuentas = es_admin() ? 'Cuentas' : 'Mi cuenta';
    cabeza($titulo); ?>
<body data-csrf="<?=e(token_csrf())?>"><a class="saltar" href="#principal">Ir al contenido</a>
<header class="barra">
  <a class="marca" href="dashboard.php"><img src="assets/logo_unt.png" alt="" width="617" height="457"><span>Carga<br>horaria</span><span class="solo-lector">Universidad Nacional de Trujillo, inicio</span></a>
  <nav class="nav" id="nav" aria-label="Secciones"><?php foreach ($links as $k => [$href, $texto]): ?><a href="<?=$href?>"<?=$activo === $k ? ' aria-current="page"' : ''?>><?=$texto?></a><?php endforeach; ?><a class="solo-menu" href="cuentas.php"<?=$activo === 'cuentas' ? ' aria-current="page"' : ''?>><?=$cuentas?></a></nav>
  <div class="barra-fin">
    <a class="usuario" href="cuentas.php" title="<?=$cuentas?>"<?=$activo === 'cuentas' ? ' aria-current="page"' : ''?>><?=e($GLOBALS['cuentaActual']['nombre'] ?? 'Cuentas')?></a>
    <button class="boton-barra" id="cambiarTema" type="button" aria-label="Cambiar entre modo claro y oscuro"><?=icono('luna', 'ico-luna') . icono('sol', 'ico-sol')?></button>
    <form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?=e(token_csrf())?>"><button class="boton-barra" type="submit" aria-label="Cerrar sesión" title="Cerrar sesión"><?=icono('salir')?></button></form>
    <button class="boton-barra" id="abrirMenu" type="button" aria-expanded="false" aria-controls="nav" aria-label="Menú"><?=icono('menu')?></button>
  </div>
</header>
<main id="principal">
<?php }

/** Banda de título. $h1, $bajada y $acciones son HTML ya escapado; $extra se muestra debajo. */
function banda(string $h1, string $bajada = '', string $acciones = '', string $extra = ''): void {
    echo '<header class="banda"><div class="banda-fila"><div><h1>' . $h1 . '</h1>' . ($bajada ? '<p class="bajada">' . $bajada . '</p>' : '') . '</div>'
       . ($acciones ? '<div class="acciones">' . $acciones . '</div>' : '') . '</div>' . $extra . '</header><div class="contenido">';
    mostrar_flash();
}

function mostrar_flash(): void {
    if ($f = leer_flash()) echo '<div class="aviso ' . e($f['tipo']) . '" role="status">' . e($f['texto']) . '</div>';
}

/** Selector de período que recarga la página. */
function selector_periodo(array $periodos, int $actual): string {
    if (!$periodos) return '';
    $h = '<form method="get"><label><span class="solo-lector">Período académico</span><select name="periodo" data-enviar>';
    foreach ($periodos as $p) $h .= '<option value="' . e($p['id_periodo']) . '"' . ((int)$p['id_periodo'] === $actual ? ' selected' : '') . '>Período ' . e(nombre_periodo($p)) . '</option>';
    return $h . '</select></label><noscript><button class="btn">Ver</button></noscript></form>';
}

function pagina_fin(string ...$scripts): void { ?>
</div></main>
<footer class="pie">Universidad Nacional de Trujillo. Sistema interno de gestión docente.</footer>
<script src="assets/comun.js?v=<?=VERSION_RECURSOS?>" defer></script>
<?php foreach ($scripts as $s) echo '<script src="assets/' . $s . '?v=' . VERSION_RECURSOS . '" defer></script>'; ?>
</body></html>
<?php }

/** Pantalla de acceso: mural con el escudo en mosaico y formulario. */
function pagina_acceso(string $titulo, string $formulario): void {
    cabeza($titulo); ?>
<body class="acceso"><section class="acceso-mural"><img src="assets/mosaico_unt.svg" alt="Escudo de la Universidad Nacional de Trujillo en mosaico" width="740" height="540">
<div><h1>Carga horaria</h1><p>Docentes, asignaciones y horarios de la Universidad Nacional de Trujillo.</p></div></section>
<main class="acceso-form"><div><?=$formulario?></div></main></body></html>
<?php }
