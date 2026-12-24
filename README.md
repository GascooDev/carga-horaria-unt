# Carga horaria UNT

Sistema web para asignar la carga académica de los docentes y armar los horarios de la Escuela de Informática de la Universidad Nacional de Trujillo.

Hecho para los períodos **2026-I** y **2026-II** de Informática.

## Qué hace

- **Horarios.** Arma la semana por ciclo, docente o aula. Impide que un docente, una sección o un aula queden ocupados dos veces.
- **Propuesta automática.** Busca lugar para las horas pendientes según los cruces y la disponibilidad de cada docente. No guarda nada hasta que se acepta.
- **Carga.** Asigna qué docente dicta cada sección y cuántas horas, en borrador o aprobada.
- **Jornada.** Suma clases, preparación y carga no lectiva, y avisa qué falta o qué se pasa de los límites de la RCU 157-2024/UNT.
- **Declaración.** Genera el formato F01-CAD listo para imprimir y firmar.
- **Docentes y aulas.** Fichas, estudios, disponibilidad, tipo de aula y capacidad.
- **Importar y exportar.** Lee horarios en Excel o CSV, revisa cada fila antes de guardar y exporta en el mismo formato.
- **Reportes.** Resume la jornada de todos los docentes y la exporta en CSV.
- **Cuentas.** Registro de usuarios con aprobación.

## Tecnologías

PHP 8.2, MariaDB, JavaScript y CSS, sin dependencias externas ni compilación.

## Instalación

Necesitas XAMPP con PHP 8.2.

1. Copia el proyecto en `C:\xampp\htdocs\carga_horariaUNT`.
2. En phpMyAdmin, importa `sql/base_ejemplo.sql`. Crea la base `sistema_carga_horaria_unt_v4`.
3. Para cargar el horario de ejemplo de 2026-II, importa también `sql/horarios_ejemplo_2026_II.sql`.
4. Abre `http://localhost/carga_horariaUNT` y crea la primera cuenta.
5. Pulsa **Actualizar base de datos**.

La conexión se configura en `config.php`. Las variables de entorno `UNT_DB_HOST`, `UNT_DB_PORT`, `UNT_DB_NAME`, `UNT_DB_USER` y `UNT_DB_PASS` tienen prioridad.

Para leer archivos `.xlsx`, activa `extension=zip` en `php.ini` y reinicia Apache. Los CSV funcionan sin eso.

## Cuentas

La primera cuenta se crea desde la misma computadora donde está instalado el sistema y entra directamente. Las demás personas se registran desde la pantalla de inicio de sesión y esperan a que alguien con acceso las apruebe en **Cuentas**.

Si nadie recuerda su contraseña, borra las cuentas desde phpMyAdmin y el sistema volverá a pedir la primera. Los horarios y las cargas no se pierden.

```sql
DELETE FROM usuario_sistema;
```

## Actualizar una versión anterior

1. Exporta una copia de la base desde phpMyAdmin.
2. Reemplaza los archivos del proyecto.
3. Inicia sesión y pulsa **Actualizar base de datos**. Solo agrega tablas y columnas.

## Estructura

| Carpeta | Contenido |
|---|---|
| `/` | Páginas del sistema |
| `api/` | Respuestas en JSON para las páginas |
| `lib/` | Reglas de horarios, jornada, propuesta y cuentas |
| `assets/` | Estilos, JavaScript, tipografía e imágenes |
| `sql/` | Base de ejemplo y actualizaciones |

Los límites de horas del reglamento están en `lib/jornada.php`.

## Límites conocidos

- Todas las cuentas aprobadas tienen los mismos permisos.
- La carga no lectiva se registra en horas por semana, sin día ni hora.
- No se registra el número de alumnos ni el tipo de curso: en la declaración se completan a mano.
- 59 de los 60 cursos del catálogo usan un código temporal (`TMP-…`).

## Datos de ejemplo

Los docentes de este repositorio son ficticios: nombres, códigos, DNI, correos, fechas, estudios, condición y jornada. No corresponden a personas reales. Los cursos, las aulas y los bloques de horario siguen los de Informática 2026-II.

La base de datos real la conserva el autor y no forma parte de este repositorio.
