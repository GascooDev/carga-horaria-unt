<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/funciones.php';
require_once dirname(__DIR__) . '/conexion.php';
autenticar_api(); solo_personal();
function limpiar_texto(mixed $v, int $max): string {
    $s=trim((string)($v??''));
    if(mb_strlen($s)>$max) throw new InvalidArgumentException('Uno de los textos excede la longitud admitida.');
    return $s;
}
function requerido_catalogo(PDO $db, string $tabla, string $col, string|int $valor): void {
    $permitidos=['condicion_docente'=>'codigo_condicion','categoria_docente'=>'codigo_categoria',
      'tipo_contrato'=>'codigo_tipo_contrato','jornada_dedicacion'=>'codigo_jornada',
      'regimen_pensionario'=>'codigo_pension','departamento'=>'id_departamento'];
    if (!isset($permitidos[$tabla]) || $permitidos[$tabla]!==$col) throw new LogicException('Catálogo inválido.');
    $q=$db->prepare("SELECT COUNT(*) FROM `$tabla` WHERE `$col`=?");$q->execute([$valor]);
    if(!(int)$q->fetchColumn()) throw new InvalidArgumentException('Elige una opción válida en los desplegables.');
}
try {
    if($_SERVER['REQUEST_METHOD']==='GET'){
        if (isset($_GET['codigo'])) {
            $q=$conexion->prepare('SELECT v.*,d.apellido_paterno,d.apellido_materno,d.codigo_condicion,d.codigo_categoria,d.codigo_tipo_contrato,d.codigo_pension,d.id_departamento,d.activo FROM vista_ficha_docente v JOIN docente d ON d.codigo_docente=v.id_codigo WHERE d.codigo_docente=?');
            $q->execute([trim((string)$_GET['codigo'])]); $doc=$q->fetch();
            if(!$doc) responder_json(['ok'=>false,'error'=>'Docente no encontrado'],404);
            $q=$conexion->prepare('SELECT nivel_formacion,nombre_grado,institucion,fecha_obtencion FROM vista_estudios_docentes WHERE codigo_docente=? ORDER BY fecha_obtencion DESC');
            $q->execute([$doc['id_codigo']]);
            responder_json(['ok'=>true,'docente'=>$doc,'estudios'=>$q->fetchAll()]);
        }
        $sql='SELECT v.*,d.apellido_paterno,d.apellido_materno,d.codigo_condicion,d.codigo_categoria,d.codigo_tipo_contrato,d.codigo_pension,d.id_departamento,d.activo FROM vista_ficha_docente v JOIN docente d ON d.codigo_docente=v.id_codigo ORDER BY v.apellidos,v.nombres';
        responder_json(['ok'=>true,'docentes'=>$conexion->query($sql)->fetchAll()]);
    }
    if($_SERVER['REQUEST_METHOD']!=='POST') responder_json(['ok'=>false,'error'=>'Método no permitido.'],405);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>20000) responder_json(['ok'=>false,'error'=>'Solicitud demasiado grande.'],413);
    $body=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($body)) throw new InvalidArgumentException('Datos inválidos.');
    validar_csrf((string)($_SERVER['HTTP_X_CSRF_TOKEN']??''));
    $accion=$body['accion']??'';
    $codigo=limpiar_texto($body['codigo_docente']??'',20);
    if(!preg_match('/^[A-Za-z0-9_-]{2,20}$/',$codigo)) throw new InvalidArgumentException('Código docente inválido.');
    if($accion==='archivar' || $accion==='restaurar') {
        $q=$conexion->prepare('UPDATE docente SET activo=? WHERE codigo_docente=?');
        $q->execute([$accion==='restaurar'?1:0,$codigo]);
        if(!$q->rowCount()) {
            $check=$conexion->prepare('SELECT 1 FROM docente WHERE codigo_docente=?');$check->execute([$codigo]);
            if(!$check->fetchColumn()) throw new InvalidArgumentException('No existe ese docente.');
        }
        responder_json(['ok'=>true,'mensaje'=>$accion==='archivar'?'Docente archivado (conservando su historial).':'Docente restaurado.']);
    }
    if(!in_array($accion,['crear','editar'],true)) throw new InvalidArgumentException('Acción inválida.');
    $nombres=limpiar_texto($body['nombres']??'',120);
    $apellido_paterno=limpiar_texto($body['apellido_paterno']??'',90);
    $apellido_materno=limpiar_texto($body['apellido_materno']??'',100);
    $dni=limpiar_texto($body['dni']??'',8);
    $correo=limpiar_texto($body['correo_ficha']??'',180);
    $fecha=limpiar_texto($body['fecha_ingreso']??'',10);
    $condicion=limpiar_texto($body['codigo_condicion']??'',3);
    $categoria=limpiar_texto($body['codigo_categoria']??'',3);
    $contrato=limpiar_texto($body['codigo_tipo_contrato']??'',2);
    $jornada=limpiar_texto($body['codigo_jornada']??'',10);
    $pension=limpiar_texto($body['codigo_pension']??'',8);
    $departamento=filter_var($body['id_departamento']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$nombres || !$apellido_paterno || !$apellido_materno) throw new InvalidArgumentException('Ingresa nombres y los dos apellidos.');
    if(!preg_match('/^\d{8}$/D',$dni)) throw new InvalidArgumentException('El DNI debe tener exactamente 8 dígitos.');
    if($correo!=='' && !filter_var($correo,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Correo electrónico inválido.');
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$fecha);
    if(!$dt || $dt->format('Y-m-d')!==$fecha) throw new InvalidArgumentException('Fecha de ingreso inválida.');
    if($departamento===false) throw new InvalidArgumentException('Selecciona un departamento.');
    requerido_catalogo($conexion,'condicion_docente','codigo_condicion',$condicion);
    requerido_catalogo($conexion,'jornada_dedicacion','codigo_jornada',$jornada);
    requerido_catalogo($conexion,'regimen_pensionario','codigo_pension',$pension);
    requerido_catalogo($conexion,'departamento','id_departamento',$departamento);
    if($condicion==='NOM') {
        if(!$categoria || $contrato) throw new InvalidArgumentException('Nombrado requiere categoría académica y no tipo de contrato.');
        requerido_catalogo($conexion,'categoria_docente','codigo_categoria',$categoria);
        $contrato=null;
    } else {
        if(!$contrato || $categoria) throw new InvalidArgumentException('Contratado requiere B1/B2 y no categoría académica.');
        requerido_catalogo($conexion,'tipo_contrato','codigo_tipo_contrato',$contrato);
        $categoria=null;
    }
    if($accion==='crear') {
        $q=$conexion->prepare('INSERT INTO docente(codigo_docente,nombres,apellido_paterno,apellido_materno,dni,edad_ficha,fecha_referencia_edad,correo_ficha,fecha_ingreso,codigo_condicion,codigo_categoria,codigo_tipo_contrato,codigo_jornada,codigo_pension,id_departamento) VALUES(?,?,?,?,?,NULL,CURRENT_DATE(),?,?,?,?,?,?,?,?)');
        $q->execute([$codigo,$nombres,$apellido_paterno,$apellido_materno,$dni,$correo?:null,$fecha,$condicion,$categoria,$contrato,$jornada,$pension,$departamento]);
        responder_json(['ok'=>true,'mensaje'=>'Docente agregado correctamente.','codigo'=>$codigo]);
    }
    $q=$conexion->prepare('UPDATE docente SET nombres=?,apellido_paterno=?,apellido_materno=?,dni=?,correo_ficha=?,fecha_ingreso=?,codigo_condicion=?,codigo_categoria=?,codigo_tipo_contrato=?,codigo_jornada=?,codigo_pension=?,id_departamento=? WHERE codigo_docente=?');
    $q->execute([$nombres,$apellido_paterno,$apellido_materno,$dni,$correo?:null,$fecha,$condicion,$categoria,$contrato,$jornada,$pension,$departamento,$codigo]);
    $c=$conexion->prepare('SELECT 1 FROM docente WHERE codigo_docente=?');$c->execute([$codigo]);
    if(!$c->fetchColumn()) throw new InvalidArgumentException('Ese docente ya no existe.');
    responder_json(['ok'=>true,'mensaje'=>'Datos del docente actualizados.','codigo'=>$codigo]);
} catch (PDOException $e) {
    error_log('UNT API Docentes PDO: '.$e->getMessage());
    $msg=$e->getCode()==='23000' ? 'El código docente o DNI ya está registrado, o algún dato no cumple una relación.' : 'No se pudo guardar la información. Verifica los datos.';
    responder_json(['ok'=>false,'error'=>$msg],409);
} catch (Throwable $e) {
    $msg=($e instanceof InvalidArgumentException || $e instanceof RuntimeException) ? $e->getMessage() : 'Error al procesar la solicitud.';
    responder_json(['ok'=>false,'error'=>$msg],422);
}
