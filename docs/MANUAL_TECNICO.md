# 📘 Manual Técnico Detallado – Sistema de Gestión Bibliotecaria Librarium

**Nombre del Sistema:** Librarium – Gestión Bibliotecaria Escolar  
**Versión del Software:** 1.0.0 (Producción)  
**Paradigma de Desarrollo:** Programación Orientada a Objetos (POO)  
**Lenguaje y Motor:** PHP 8.2 (Tipado estricto) y MySQL 8.0 / MariaDB (PDO)  
**Infraestructura Cloud:** Microsoft Azure App Service (Linux) + Azure Database for MySQL  
**Repositorio Oficial:** https://github.com  
**URL de Despliegue:** https://azurewebsites.net  

---

## 1. Introducción y Propósito del Documento

Este Manual Técnico describe la arquitectura interna, el modelo de datos relacional, el diseño de clases bajo el paradigma de **Programación Orientada a Objetos (POO)**, los controles de seguridad y los procedimientos de despliegue continuo del sistema **Librarium**. Está dirigido a desarrolladores, administradores de sistemas e ingenieros encargados del soporte, mantenimiento preventivo o escalamiento funcional del software en instituciones educativas de la localidad de Bosa (Bogotá D.C.).

---

## 2. Arquitectura Lógica y Física del Sistema

El software implementa una **arquitectura en tres capas (Presentation, Business Logic, Data Access)** bajo un esquema de **Controlador Frontal por Módulo**, lo que evita la mezcla de consultas SQL dentro de la interfaz visual y facilita el mantenimiento evolutivo.

```text
+-----------------------------------------------------------------------+

|                     CAPA DE PRESENTACIÓN (Vistas)                     |
|  - index.php (Autenticación y enrutamiento por perfil)                |
|  - views/dashboard.php (Panel Administrador y Bibliotecario)          |
|  - views/estudiante.php (Portal Autoservicio OPAC y Reservas)         |
+-----------------------------------+-----------------------------------+
                                    | Peticiones HTTP (POST / GET)
                                    v
+-----------------------------------------------------------------------+

|                  CAPA DE LÓGICA DE NEGOCIO (Models POO)               |
|  - Persona (Clase Abstracta) <--- UsuarioSistema / Lector             |
|  - MaterialBibliografico          - Ejemplar                          |
|  - Circulacion (Transacciones)    - Inventario (Confrontación)        |
|  - Reserva (Autoservicio)                                             |
+-----------------------------------+-----------------------------------+
                                    | Sentencias Preparadas (PDO)
                                    v
+-----------------------------------------------------------------------+

|               CAPA DE PERSISTENCIA Y SEGURIDAD (Config / DB)          |
|  - config/conexiondb.php (Patrón Singleton + SSL Automático)          |
|  - Motor MySQL 8.0 (Local XAMPP / Azure Flexible Server)              |
+-----------------------------------------------------------------------+
```

### 2.1 Flujo de Comunicación y Seguridad en la Nube
1. El cliente web realiza una petición HTTPS hacia **Microsoft Azure App Service**.
2. PHP 8.2 valida la sesión activa (`$_SESSION['usuario']`) y el rol autorizado antes de ejecutar cualquier operación.
3. La clase `ConexionBD` detecta automáticamente si el entorno corresponde a **Azure** (leyendo `MYSQLCONNSTR_AZURE_MYSQL_CONNECTIONSTRING`) o a **localhost** (XAMPP), estableciendo conexión cifrada mediante TLS/SSL (`/etc/ssl/certs/ca-certificates.crt`) cuando opera en la nube.
---

## 3. Diccionario de Datos y Modelo Relacional (`librarium_bosa`)

La base de datos relacional está normalizada hasta la **Tercera Forma Normal (3FN)**, evitando redundancia entre la descripción intelectual de una obra (`materiales_bibliograficos`) y cada copia física disponible en estantería (`ejemplares`).

### 3.1 Tabla `usuarios_sistema` (Personal Administrativo y Bibliotecario)
* **`id_usuario`** (`INT`, `PK`, `AUTO_INCREMENT`): Identificador único interno del funcionario.
* **`nombre_completo`** (`VARCHAR(120)`, `NOT NULL`): Nombres y apellidos del funcionario.
* **`correo_institucional`** (`VARCHAR(120)`, `UNIQUE`, `NOT NULL`): Credencial única de acceso.
* **`password_hash`** (`VARCHAR(255)`, `NOT NULL`): Contraseña cifrada irreversiblemente mediante algoritmo Bcrypt.
* **`perfil`** (`ENUM('Administrador', 'Bibliotecario')`, `NOT NULL`): Define los permisos de navegación y escritura.
* **`activo`** (`TINYINT(1)`, `DEFAULT 1`): Bandera de habilitación lógica (`1` = activo, `0` = inactivo).
* **`fecha_creacion`** (`TIMESTAMP`, `DEFAULT CURRENT_TIMESTAMP`): Auditoría de creación del registro.

### 3.2 Tabla `lectores` (Comunidad Educativa: Estudiantes y Docentes)
* **`id_lector`** (`INT`, `PK`, `AUTO_INCREMENT`): Identificador único del usuario de biblioteca.
* **`nombres` / `apellidos`** (`VARCHAR(80)`, `NOT NULL`): Datos nominales del estudiante o docente.
* **`documento`** (`VARCHAR(30)`, `UNIQUE`, `NOT NULL`): Tarjeta de identidad o cédula; funciona también como credencial inicial en el portal estudiantil.
* **`tipo_usuario`** (`ENUM('Estudiante', 'Docente')`, `NOT NULL`): Clasificación del lector.
* **`grado_area`** (`VARCHAR(50)`, `NOT NULL`): Curso académico (ej. `1002`) o departamento docente (ej. `Lengua Castellana`).
* **`correo` / `telefono`** (`VARCHAR(120)` / `VARCHAR(20)`, `NOT NULL`): Datos de contacto y notificación.
* **`password_hash`** (`VARCHAR(255)`, `NULL`): Clave personalizada opcional para acceso al portal.
* **`estado`** (`ENUM('Activo', 'Sancionado')`, `DEFAULT 'Activo'`): Controla la habilitación para solicitar préstamos.

### 3.3 Tabla `materiales_bibliograficos` (Catalogación Grado 1)
* **`id_material`** (`INT`, `PK`, `AUTO_INCREMENT`): Identificador único del título catalogado.
* **`titulo`** (`VARCHAR(200)`, `NOT NULL`): Título propiamente dicho de la obra.
* **`autor`** (`VARCHAR(150)`, `NOT NULL`): Responsable principal (formato Apellidos, Nombres).
* **`editorial`** (`VARCHAR(120)`, `NOT NULL`): Casa editorial responsable de la publicación.
* **`anio_publicacion`** (`YEAR`, `NOT NULL`): Año de edición del material.
* **`isbn`** (`VARCHAR(20)`, `UNIQUE`, `NOT NULL`): Número Internacional Normalizado del Libro, evita duplicidad de títulos.
* **`clasificacion_dewey`** (`VARCHAR(30)`, `NOT NULL`): Notación temática según el Sistema de Clasificación Decimal Dewey.
* **`signatura_topografica`** (`VARCHAR(50)`, `NOT NULL`): Código de localización física en estantería.
* **`materias`** (`TEXT`, `NOT NULL`): Descriptores temáticos separados por punto y coma (`;`).

### 3.4 Tabla `ejemplares` (Inventario Físico Individual)
* **`id_ejemplar`** (`INT`, `PK`, `AUTO_INCREMENT`): Identificador único de la copia física.
* **`id_material`** (`INT`, `FK -> materiales_bibliograficos.id_material`, `ON DELETE RESTRICT`): Impide eliminar un título mientras existan copias físicas vinculadas.
* **`codigo_barras`** (`VARCHAR(30)`, `UNIQUE`, `NOT NULL`): Etiqueta física correlativa (ej. `LB-00101`).
* **`ubicacion_fisica`** (`VARCHAR(80)`, `NOT NULL`): Sala, módulo y entrepaño donde reposa la copia.
* **`estado`** (`ENUM('Disponible', 'Prestado', 'Perdido', 'En reparacion')`, `DEFAULT 'Disponible'`): Estado operativo en tiempo real.

### 3.5 Tablas Transaccionales y de Auditoría (`prestamos`, `jornadas_inventario`, `detalle_inventario`, `reservas`)
* **`prestamos`**: Relaciona `id_ejemplar`, `id_lector` e `id_bibliotecario`, registrando `fecha_prestamo`, `fecha_prevista_devolucion`, `fecha_devolucion_real`, contador de `renovaciones`, `estado_prestamo` (`Activo`, `Devuelto`, `Vencido`) y `observacion_devolucion`.
* **`jornadas_inventario` y `detalle_inventario`**: Permiten abrir auditorías periódicas (`En progreso` / `Finalizada`) y almacenar cada código leído mediante escáner óptico, clasificando el cruce automático en `Encontrado`, `No registrado` o `Con novedades` (`ON DELETE CASCADE`).
* **`reservas`**: Almacena las solicitudes efectuadas desde el portal estudiantil vinculando `id_material` e `id_lector` con estado `Activa`, `Atendida` o `Cancelada`.
---

## 4. Diseño Detallado en Programación Orientada a Objetos (POO)

Todas las clases incorporan `declare(strict_types=1);` para garantizar integridad de tipos en tiempo de ejecución y aplican los cuatro pilares fundamentales de la POO:

### 4.1 Encapsulamiento y Patrón Singleton: `ConexionBD` (`config/conexiondb.php`)
* **Responsabilidad:** Centralizar la creación de la conexión `PDO` evitando múltiples conexiones simultáneas que saturen el servidor MySQL.
* **Funcionamiento interno:** Su constructor es privado (`private function __construct() {}`) y expone únicamente el método estático `obtenerConexion(): PDO`. Al ejecutarse por primera vez, analiza las variables de entorno de Azure (`MYSQLCONNSTR_AZURE_MYSQL_CONNECTIONSTRING`), extrae servidor, usuario y contraseña mediante expresiones regulares, activa el certificado raíz SSL de Linux y garantiza la existencia del esquema `librarium_bosa`.

### 4.2 Abstracción, Herencia y Polimorfismo: `Persona`, `UsuarioSistema` y `Lector`
```text
             +---------------------------------------+

             |         <<abstract>> Persona          |
             |---------------------------------------|
             | # id: ?int                            |
             | # nombre: string                      |
             | # correo: string                      |
             |---------------------------------------|
             | + getNombre(): string                 |
             | + getCorreo(): string                 |
             | + obtenerRolDescriptivo(): string     |
             +-------------------+-------------------+
                                 ^
                 +---------------+---------------+

                 |                               |
+----------------+---------------+ +-------------+-------------------+

|         UsuarioSistema         | |             Lector              |
|--------------------------------| |---------------------------------|
| - perfil: string               | | - documento: string             |
| - activo: bool                 | | - tipoUsuario: string           |
|--------------------------------| | - gradoArea: string             |
| + iniciarSesion()              | |---------------------------------|
| + registrar()                  | | + registrar() / buscar()        |
| + obtenerRolDescriptivo()      | | + iniciarSesion()               |
+--------------------------------+ | + obtenerRolDescriptivo()      |
                                   +---------------------------------+
```

* **`Persona` (`models/persona.php`):** Define la estructura base protegida (`protected`) y obliga a las subclases a sobrescribir `obtenerRolDescriptivo()`.
* **`UsuarioSistema` (`models/usuariosistema.php`):** Gestiona la autenticación del personal mediante `password_verify()` y el registro seguro mediante `password_hash($passwordPlano, PASSWORD_BCRYPT)`.
* **`Lector` (`models/lector.php`):** Gestiona estudiantes y docentes, permitiendo consultas filtradas con conteo de préstamos activos (`buscar()`) y autenticación en el portal estudiantil (`iniciarSesion()`).

### 4.3 Gestión Catalográfica y de Copias: `MaterialBibliografico` y `Ejemplar`
* **`MaterialBibliografico` (`models/materialbibliografico.php`):** Valida en su constructor que `titulo`, `autor` e `isbn` no estén vacíos (lanzando `InvalidArgumentException` en caso contrario). Sus métodos `guardar()`, `buscar()` y `eliminar()` controlan el ciclo de vida del título, impidiendo bajas si existen ejemplares físicos vinculados (`RuntimeException`).
* **`Ejemplar` (`models/ejemplar.php`):** Implementa `registrarLote()`, método que descompone mediante expresiones regulares el prefijo alfabético y el consecutivo numérico del código inicial (ej. `LB-00101`) para generar de forma atómica múltiples ejemplares con códigos correlativos únicos (`str_pad`).

### 4.4 Control Transaccional (ACID) y Auditoría: `Circulacion`, `Inventario` y `Reserva`
* **`Circulacion` (`models/circulacion.php`):**
  * `registrarPrestamo()`: Utiliza `beginTransaction()`, bloquea la fila del ejemplar (`SELECT ... FOR UPDATE`) para evitar condiciones de carrera, valida que esté `Disponible` y que el lector no supere el tope de **3 préstamos simultáneos**, inserta el préstamo y cambia el ejemplar a `Prestado` antes de ejecutar `commit()`. Si ocurre cualquier excepción, ejecuta `rollBack()`.
  * `registrarDevolucion()`: Cierra el préstamo y actualiza el estado físico del ejemplar (`Disponible` o `En reparacion`) junto con la observación de novedad.
  * `renovarPrestamo()`: Verifica vigencia del préstamo y límite máximo de **1 renovación**, sumando los días configurados a `fecha_prevista_devolucion`.
* **`Inventario` (`models/inventario.php`):**
  * `escanearYConfrontar()`: Recibe la lectura del código de barras en una jornada activa y determina automáticamente si el ejemplar está `Encontrado`, `Con novedades` (cuando figura prestado/perdido en sistema pero aparece físicamente) o `No registrado`.
  * `obtenerResumenConfrontacion()`: Calcula en tiempo real los totales de ejemplares encontrados, faltantes, con novedades y no registrados.
* **`Reserva` (`models/reservas.php`):** Valida mediante `crear()` que un mismo estudiante no genere reservas duplicadas activas sobre el mismo título.

---

## 5. Controles de Seguridad y Calidad del Software

1. **Integridad y Prevención de Inyección SQL:** Uso estricto de sentencias preparadas (`PDO::prepare`) con `PDO::ATTR_EMULATE_PREPARES => false` en el 100 % de las consultas.
2. **Prevención de Cross-Site Scripting (XSS):** Escapado sistemático de todas las salidas HTML mediante `htmlspecialchars()`.
3. **Cifrado en Tránsito y en Reposo:** Contraseñas cifradas con Bcrypt y comunicación cifrada TLS/SSL obligatoria hacia Azure Database for MySQL.
4. **Control de Acceso Basado en Roles (RBAC):** Cada vista verifica la sesión activa y restringe las acciones según el perfil (`Administrador`, `Bibliotecario` o `Estudiante`).

---

## 6. Despliegue Continuo (CI/CD) y Mantenimiento

* **Canalización GitHub -> Azure:** El repositorio está vinculado mediante un flujo de trabajo de **GitHub Actions** (`.github/workflows/main_librariumbosa.yml`). Cada `push` hacia la rama `main` compila y despliega automáticamente los cambios en Azure App Service.
* **Procedimiento de Respaldo:** Se recomienda programar exportaciones periódicas de la base de datos `librarium_bosa` mediante `mysqldump` o desde la consola de administración de Azure MySQL, además de utilizar la función nativa **Descargar Reporte CSV** disponible en el panel del Administrador.
