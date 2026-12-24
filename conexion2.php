<?php
declare(strict_types=1);
// Compatibilidad con enlaces del proyecto antiguo. La búsqueda y alta están en index.php.
$termino='';
foreach(['buscar','id_codigo','apellidos','dni'] as $clave){
    if(isset($_GET[$clave]) && trim((string)$_GET[$clave])!==''){
        $termino=trim((string)$_GET[$clave]);break;
    }
}
header('Location: index.php'.($termino!==''?'?buscar='.rawurlencode($termino):''),true,302);
exit;
