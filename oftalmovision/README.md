# OftalmoVisión — Sistema de información clínica

Proyecto para la materia **Sistemas de Información Avanzada**. PHP + MySQL,
pensado para correr en XAMPP y editarse en Visual Studio Code.

## 1. Instalar

1. Copia toda la carpeta `oftalmovision-php` dentro de `htdocs` de tu XAMPP
   (en Windows normalmente `C:\xampp\htdocs\`). Puedes renombrarla si quieres,
   por ejemplo a `oftalmovision`.
2. Abre el **Panel de control de XAMPP** y enciende **Apache** y **MySQL**.
3. Abre **phpMyAdmin** (http://localhost/phpmyadmin):
   - **Instalación nueva** (no tenías el proyecto antes): crea la base
     `oftalmovision`, entra a ella, pestaña **Importar**, selecciona
     `database/oftalmovision.sql` y dale a **Continuar**.
   - **Ya tenías la base de la versión anterior** y quieres conservar tus
     datos: entra a `oftalmovision`, pestaña **SQL**, pega el contenido de
     `database/migracion_v2.sql` y ejecútalo. Léelo primero — trae
     instrucciones para cada paso.
4. Abre `config/db.php` y confirma que `$DB_USER` y `$DB_PASS` coincidan con
   tu MySQL (por defecto en XAMPP es usuario `root` sin contraseña, así que
   no deberías tener que tocar nada).
5. Ve a **http://localhost/oftalmovision/login.php** (ajusta el nombre de
   carpeta si la renombraste).

## 2. Cuentas de prueba

La contraseña es **`clinica2026`** para todas:

| Usuario     | Rol      | Especialidad               |
|-------------|----------|-----------------------------|
| `admin`     | Administrador | —                       |
| `msuarez`   | Médico   | Retina y Vítreo             |
| `apalacios` | Médico   | Glaucoma                    |
| `creyes`    | Médico   | Córnea y Superficie Ocular  |
| `izambrano` | Médico   | Cirugía Refractiva          |
| `pvera`     | Médico   | Oftalmología Pediátrica     |
| `lchavez`   | Médico   | Oculoplástica               |

## 3. Qué hace cada rol

**Administrador**
- Crea cuentas de médico (usuario + contraseña), las activa/desactiva y
  restablece contraseñas — `admin/usuarios.php`
- Define los horarios de atención de cada médico — `admin/horarios.php`
- Ve y gestiona el estado de todas las citas de la clínica — `admin/citas.php`
- Ve y registra pacientes — `admin/pacientes.php`

**Médico** (solo ve y gestiona lo suyo)
- Su propio panel con la agenda del día — `medico/dashboard.php`
- Catálogo de pacientes (compartido) — `medico/pacientes.php`
- Su agenda: crea citas y cambia su estado — `medico/citas.php`
- Historias clínicas que él mismo registró — `medico/historias.php`

## 4. Estructura del proyecto

```
oftalmovision-php/
├── config/db.php              conexión PDO a MySQL
├── includes/
│   ├── auth.php                sesiones, control de acceso por rol
│   ├── header.php / footer.php layout compartido
├── admin/                      páginas exclusivas del administrador
├── medico/                     páginas exclusivas del médico
├── assets/css/style.css        estilos
├── assets/js/app.js            menú móvil
├── database/oftalmovision.sql  esquema + datos de ejemplo
├── login.php / logout.php / index.php
```

## 5. Cómo funciona el acceso (para tu análisis de clase)

- Todos los usuarios (admin y médicos) están en **una sola tabla** `usuarios`,
  diferenciados por la columna `rol`. Es el patrón más simple de login con
  roles.
- Las contraseñas se guardan con `password_hash()` (bcrypt) — nunca en texto
  plano.
- `includes/auth.php` tiene `requerir_rol('admin')` / `requerir_rol('medico')`,
  que se llama al inicio de cada página para cortar el acceso si el rol no
  corresponde.
- `pacientes` es una tabla compartida (cualquier médico puede verla y
  agregar), mientras que `citas` e `historias_clinicas` tienen `medico_id`,
  así que cada médico solo ve y edita las suyas (el administrador ve todas).

## 6. Mejoras de esta versión (Tarea 1 — Análisis de fuentes de datos)

A partir del análisis de calidad de datos de la Tarea Autónoma N.º 1 se
corrigieron tres riesgos concretos que detectó ese informe:

**R1 — Validación de agenda** (`includes/validaciones.php`, función
`validarCita()`). Antes se podían crear citas a cualquier hora, incluso
dos citas del mismo médico a la misma hora. Ahora, al crear una cita:
- se verifica que la hora caiga dentro de algún horario registrado del
  médico ese día de la semana (contra `horarios_medico`);
- se verifica que no choque con otra cita activa del mismo médico a la
  misma fecha y hora (además hay un `UNIQUE(medico_id, fecha, hora)` en
  la base, como última barrera si algo se saltara la validación de PHP).

**R2 — Identificador único de paciente** (`pacientes.cedula`,
`pacientes.fecha_nacimiento`). Antes los pacientes se distinguían solo
por nombre y la edad se guardaba como número fijo (quedaba desactualizado
con el tiempo). Ahora:
- la cédula es obligatoria, única, y se valida con el algoritmo oficial
  de módulo 10 del Ecuador (`cedulaValidaEcuador()` en
  `includes/validaciones.php`);
- se guarda la fecha de nacimiento y la edad se calcula al momento de
  mostrarla (`edadDesde()`), así que nunca queda vieja.

**R3 — Vínculo historia clínica ↔ cita** (`historias_clinicas.cita_id`,
`citas.actualizado_por`). Antes una historia podía registrarse con un
paciente o fecha que no correspondían a ninguna cita real, y nada
marcaba la cita como atendida. Ahora, al registrar una historia desde
`medico/historias.php`:
- puedes elegir a qué cita corresponde (o marcarla como "consulta
  espontánea" si no vino de una cita agendada);
- si eliges una cita, el paciente y la fecha de la historia se toman
  **de la cita**, no de lo que se escriba en el formulario — así las dos
  fuentes nunca pueden quedar inconsistentes entre sí;
- al guardar, esa cita pasa automáticamente a estado "atendida";
- cada cambio de estado de una cita (manual o automático) queda
  registrado en `citas.actualizado_por`, visible en la columna "Últ.
  cambio por" de `admin/citas.php`.

Si quieres seguir el rastro en el código: `includes/validaciones.php`
tiene las tres funciones nuevas con comentarios que citan qué recomendación
de la Tarea 1 implementan.

## 7. Siguientes pasos posibles

Con esto resuelto, lo que falte durante el semestre (reportes, gráficos
de los indicadores que ya calculaste en la Tarea 1 — tasa de cancelación,
cumplimiento, ocupación de agenda —, exportar a PDF, notificaciones) se
agrega sobre esta misma base sin tener que rehacer nada de lo ya hecho.
