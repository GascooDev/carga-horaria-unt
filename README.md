# Carga horaria UNT

Sistema web para asignar la carga académica de los docentes y armar los horarios de la Escuela de Informática de la Universidad Nacional de Trujillo.

Hecho para los períodos **2026-I** y **2026-II** de Informática.

## Qué hace

- **Horarios.** Arma la semana por ciclo, docente o aula. Impide que un docente, una sección o un aula queden ocupados dos veces.
- **Propuesta automática.** Busca lugar para las horas pendientes según los cruces y la disponibilidad de cada docente. No guarda nada hasta que se acepta.
- **Carga.** Asigna qué docente dicta cada sección y cuántas horas, en borrador o aprobada. Guarda el tipo de curso y el número de alumnos de cada sección.
- **Jornada.** Suma clases, preparación y carga no lectiva, y avisa qué falta o qué se pasa de los límites de la RCU 157-2024/UNT. La carga no lectiva puede llevar día, hora y lugar, y no se cruza con las clases.
- **Formatos.** Genera la declaración F01-CAD y el horario semanal F03-CAD, listos para imprimir y firmar.
- **Docentes y aulas.** Fichas, estudios, disponibilidad, tipo de aula y capacidad.
- **Importar y exportar.** Lee horarios en Excel o CSV, revisa cada fila antes de guardar y exporta en el mismo formato.
- **Reportes.** Resume la jornada de todos los docentes y la exporta en CSV.
- **Cuentas.** Registro de usuarios con aprobación y permisos según el tipo de cuenta.

## Capturas

Tomadas con los docentes ficticios de la base de ejemplo.

**Inicio.** La semana completa y las horas que faltan ubicar.

![Página de inicio con el mosaico semanal de clases](docs/inicio.png)

**Horarios.** Vista por ciclo y sección. Las clases se mueven arrastrándolas.

![Horario del ciclo VI, sección A](docs/horarios.png)

**Jornada.** Clases, preparación y carga no lectiva de un docente en la misma semana.

![Horario semanal de un docente con sus clases y su carga no lectiva](docs/jornada.png)

**Formato F03-CAD.** Se llena solo y queda listo para imprimir.

![Formato F03-CAD de un docente](docs/f03-cad.png)

**En el celular.** El horario se consulta día por día.

<img src="docs/celular.png" alt="Horario de un docente visto en un celular" width="300">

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

La primera cuenta se crea desde la misma computadora donde está instalado el sistema y entra directamente. Las demás personas se registran desde la pantalla de inicio de sesión y esperan a que un administrador las apruebe en **Cuentas**. Al aprobar se elige el tipo de cuenta:

| Tipo | Qué puede hacer |
|---|---|
| Administrador | Todo, incluidas las cuentas y la actualización de la base de datos |
| Dirección | Horarios, carga, jornada, docentes, aulas, importación y reportes |
| Docente | Consultar los horarios, registrar su disponibilidad y su carga no lectiva, e imprimir sus formatos |

La cuenta de un docente se vincula con su ficha y no muestra la jornada, el DNI ni los estudios de los demás.

Si nadie recuerda su contraseña, borra las cuentas desde phpMyAdmin y el sistema volverá a pedir la primera. Los horarios y las cargas no se pierden.

```sql
DELETE FROM usuario_sistema;
```

## Sesiones

Al entrar, el sistema entrega un JSON Web Token (JWT) firmado con HMAC-SHA256 que vence a las 8 horas. Viaja en una cookie `HttpOnly`, que JavaScript no puede leer.

En cada solicitud se comprueban la firma, el vencimiento, la cuenta y que la sesión siga abierta. Por eso un token deja de servir al salir, al cambiar la contraseña o al desactivar la cuenta, aunque no haya vencido. La base de datos guarda solo su hash.

La clave de la firma se genera sola en `clave_jwt.php` la primera vez que se abre el sistema. Ese archivo es propio de cada instalación y no se publica. En un servidor se puede usar la variable de entorno `UNT_JWT_SECRET`, con 32 caracteres o más. Si la clave cambia, todos deben volver a entrar.

El código está en `lib/jwt.php` y `lib/sesion.php`.

## Actualizar una versión anterior

1. Exporta una copia de la base desde phpMyAdmin.
2. Reemplaza los archivos del proyecto.
3. Inicia sesión como administrador y pulsa **Actualizar base de datos**. No borra datos. Las cuentas anteriores a los tipos de cuenta quedan como administrador, y los demás usuarios tendrán que volver a entrar.

## Estructura

| Carpeta | Contenido |
|---|---|
| `/` | Páginas del sistema |
| `api/` | Respuestas en JSON para las páginas |
| `lib/` | Reglas de horarios, jornada, propuesta, cuentas y sesiones |
| `assets/` | Estilos, JavaScript, tipografía e imágenes |
| `sql/` | Base de ejemplo y actualizaciones |
| `docs/` | Capturas de este archivo |

Los límites de horas del reglamento están en `lib/jornada.php`.

## Límites conocidos

- 59 de los 60 cursos del catálogo usan un código temporal (`TMP-…`).

## Datos de ejemplo

Los docentes de este repositorio son ficticios: nombres, códigos, DNI, correos, fechas, estudios, condición y jornada. No corresponden a personas reales. Los cursos, las aulas y los bloques de horario siguen los de Informática 2026-II.

La base de datos real la conserva el autor y no forma parte de este repositorio.
