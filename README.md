# OftalmoVisión — Sistema de información clínica y reservas

Proyecto para la materia **Sistemas de Información Avanzada**. Desarrollado en PHP + MySQL (PDO), compatible con entornos locales (XAMPP) y alojamiento en producción.

* **Demostración en vivo:** http://oftalmovision.wuaze.com
* **Repositorio:** https://github.com/7r67ggmc2m-jpg/ofalmovision

## 1. Instalación local (XAMPP)

1. Copia toda la carpeta `oftalmovision` dentro de `htdocs` de tu XAMPP (en Windows `C:\xampp\htdocs\`, en macOS `/Applications/XAMPP/xamppfiles/htdocs/`).
2. Abre el **Panel de control de XAMPP** y enciende **Apache** y **MySQL**.
3. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`):
   - **Instalación nueva:** crea la base de datos `oftalmovision` (cotejamiento `utf8mb4_unicode_ci`), entra a ella, ve a la pestaña **Importar**, selecciona `database/oftalmovision.sql` y pulsa **Continuar**.
   - **Actualización desde v1:** entra a `oftalmovision`, ve a la pestaña **SQL**, pega el contenido de `database/migracion_v2.sql` y ejecútalo.
4. Abre `config/db.php` y confirma que las credenciales coincidan con tu MySQL local (por defecto en XAMPP: usuario `root` sin contraseña).
5. Abre en el navegador **http://localhost/oftalmovision/** para ver el catálogo público o **http://localhost/oftalmovision/login.php** para acceder al panel clínico.

## 2. Cuentas de prueba

La contraseña es **`clinica2026`** para todas las cuentas del personal:

| Usuario     | Rol           | Especialidad               |
|-------------|---------------|----------------------------|
| `admin`     | Administrador | —                          |
| `msuarez`   | Médico        | Retina y Vítreo            |
| `apalacios` | Médico        | Glaucoma                   |
| `creyes`    | Médico        | Córnea y Superficie Ocular |
| `izambrano` | Médico        | Cirugía Refractiva         |
| `pvera`     | Médico        | Oftalmología Pediátrica    |
| `lchavez`   | Médico        | Oculoplástica              |

## 3. Funcionalidades por perfil

**Paciente / Visitante (Acceso público)**
- Consulta el catálogo de 8 servicios oftalmológicos con precios y detalles — `index.php`
- Agrega servicios al carrito, ajusta cantidades y genera órdenes de reserva — `carrito.php`

**Administrador**
- Crea cuentas de médico, las activa/desactiva y restablece contraseñas — `admin/usuarios.php`
- Define los horarios de atención de cada médico — `admin/horarios.php`
- Ve y gestiona el estado de todas las citas de la clínica — `admin/citas.php`
- Ve y registra pacientes — `admin/pacientes.php`

**Médico (solo ve y gestiona su propia consulta)**
- Panel principal con resumen y agenda del día — `medico/dashboard.php`
- Catálogo compartido de pacientes — `medico/pacientes.php`
- Agenda médica: crea citas y actualiza su estado — `medico/citas.php`
- Historias clínicas vinculadas a sus citas atendidas — `medico/historias.php`

## 4. Estructura del proyecto

```text
oftalmovision/
├── config/
│   └── db.php                  # Conexión PDO a MySQL
├── includes/
│   ├── auth.php                # Sesiones y control de acceso por rol
│   ├── validaciones.php        # Reglas de negocio (cédula EC, horarios, cruces)
│   ├── header.php              # Encabezado compartido
│   └── footer.php              # Pie de página compartido
├── admin/                      # Vistas exclusivas del administrador
├── medico/                     # Vistas exclusivas del médico
├── assets/
│   ├── css/style.css           # Hoja de estilos principal
│   └── js/app.js               # Interacciones y menú móvil
├── database/
│   └── oftalmovision.sql       # Esquema relacional InnoDB + datos iniciales
├── index.php                   # Portada y catálogo de servicios
├── carrito.php                 # Carrito de servicios y generación de órdenes
├── login.php                   # Inicio de sesión por roles
└── logout.php                  # Cierre seguro de sesión
