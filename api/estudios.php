<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/funciones.php';
require_once dirname(__DIR__).'/conexion.php';
autenticar_api(); solo_personal();
if($_SERVER['REQUEST_METHOD']!=='POST') responder_json(['ok'=>false,'error'=>'Método no permitido.'],405);
try {
    validar_csrf($_SERVER['HTTP_X_CSRF_TOKEN']??null);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>16000)throw new RuntimeException('Solicitud demasiado grande.');
    $p=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($p))throw new InvalidArgumentException('Solicitud incorrecta.');
    $codigo=trim((string)($p['codigo_docente']??''));
    $nivel=trim((string)($p['codigo_nivel']??''));
    $grado=trim((string)($p['nombre_grado']??''));
    $inst=trim((string)($p['institucion']??''));
    $fecha=trim((string)($p['fecha_obtencion']??''));
    if(!preg_match('/^[A-Za-z0-9_-]{2,20}$/',$codigo)||mb_strlen($grado)<3||mb_strlen($grado)>450||mb_strlen($inst)<3||mb_strlen($inst)>220)throw new InvalidArgumentException('Completa correctamente los datos del estudio.');
    $q=$conexion->prepare('SELECT COUNT(*) FROM nivel_formacion WHERE codigo_nivel=?');$q->execute([$nivel]);
    if(!(int)$q->fetchColumn())throw new InvalidArgumentException('Nivel de estudio inválido.');
    if($fecha!==''){
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$fecha);
        if(!$d || $d->format('Y-m-d')!==$fecha)throw new InvalidArgumentException('Fecha inválida.');
    }else $fecha=null;
    $conexion->beginTransaction();
    $q=$conexion->prepare('SELECT 1 FROM docente WHERE codigo_docente=?');$q->execute([$codigo]);
    if(!$q->fetchColumn())throw new InvalidArgumentException('El docente no existe.');
    $q=$conexion->prepare('INSERT INTO institucion_educativa(nombre_ficha) VALUES (?) ON DUPLICATE KEY UPDATE id_institucion=LAST_INSERT_ID(id_institucion)');
    $q->execute([$inst]); $idInst=(int)$conexion->lastInsertId();
    $q=$conexion->prepare('SELECT COUNT(*) FROM estudio_docente WHERE codigo_docente=? AND codigo_nivel=? AND nombre_grado=? AND id_institucion=? AND fecha_obtencion <=> ?');
    $q->execute([$codigo,$nivel,$grado,$idInst,$fecha]);
    if((int)$q->fetchColumn())throw new InvalidArgumentException('Ese estudio ya está registrado.');
    $q=$conexion->prepare('INSERT INTO estudio_docente(codigo_docente,codigo_nivel,nombre_grado,id_institucion,fecha_obtencion) VALUES(?,?,?,?,?)');
    $q->execute([$codigo,$nivel,$grado,$idInst,$fecha]); $conexion->commit();
    responder_json(['ok'=>true,'mensaje'=>'Estudio académico agregado.']);
} catch(Throwable $e) {
    if($conexion->inTransaction())$conexion->rollBack();
    $msg=$e instanceof PDOException?'No se pudo guardar el estudio.':$e->getMessage();
    responder_json(['ok'=>false,'error'=>$msg],422);
}
