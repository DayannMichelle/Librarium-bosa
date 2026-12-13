# 📘 Manual Técnico – Sistema de Gestión Bibliotecaria Librarium

**Proyecto:** Librarium – Plataforma de Gestión Bibliotecaria Escolar (Localidad de Bosa, Bogotá D.C.)  
**Versión:** 1.0  
**Paradigma:** Programación Orientada a Objetos (POO)  
**Stack Tecnológico:** PHP 8.2, MySQL / MariaDB (PDO), HTML5, CSS3, Microsoft Azure App Service & GitHub  

---

## 1. Arquitectura General del Sistema

El sistema **Librarium** sigue una arquitectura web de **tres capas** desacopladas, diseñada para garantizar mantenibilidad, escalabilidad y calidad del software:

1. **Capa de Presentación (Vistas - `views/` e `index.php`):** Interfaces responsivas segmentadas por perfil de usuario (`Administrador`, `Bibliotecario` y `Estudiante`), encargadas de capturar entradas, validar campos en cliente y renderizar indicadores dinámicos.
2. **Capa de Lógica de Negocio (Modelos POO - `models/`):** Conjunto de clases en PHP 8 con tipado estricto (`declare(strict_types=1);`) que encapsulan las reglas bibliotecarias (Catalogación Grado 1, generación correlativa de ejemplares, límites de circulación, confrontación física de inventario y reservas).
3. **Capa de Persistencia y Seguridad (`config/` y `database/`):** Conexión única a base de datos relacional mediante el patrón **Singleton** (`ConexionBD`) sobre la extensión **PDO**, empleando consultas preparadas (`prepare`/`execute`) y transacciones ACID.

---

## 2. Requerimientos del Entorno

### 2.1 Entorno Local (Desarrollo y Pruebas)
* **Servidor Web:** Apache 2.4+ (XAMPP / Laragon).
* **Lenguaje Backend:** PHP 8.0 o superior con extensiones `pdo_mysql` y `mbstring` habilitadas.
* **Motor de Base de Datos:** MySQL 8.0 o MariaDB 10.4+.
* **Control de Versiones:** Git y repositorio en GitHub.

### 2.2 Entorno de Producción en la Nube (Microsoft Azure)
* **Hosting Web:** Azure App Service (Linux, PHP 8.2, Plan Básico B1).
* **Base de Datos:** Azure Database for MySQL – Servidor Flexible (con conexión cifrada SSL).
* **Integración Continua (CI/CD):** Despliegue automatizado mediante GitHub Actions conectado a la rama `main`.

---

## 3. Diseño de la Base de Datos Relacional (`librarium_bosa`)

La base de datos utiliza codificación `utf8mb4_unicode_ci` e integridad referencial estricta mediante llaves foráneas (`FOREIGN KEY`):

| Tabla | Descripción | Llave Primaria | Relaciones / Restricciones Clave |
| :--- | :--- | :--- | :--- |
| `usuarios_sistema` | Personal administrativo y bibliotecario (`Administrador`, `Bibliotecario`). | `id_usuario` | `correo_institucional` (`UNIQUE`), `password_hash` (`BCRYPT`). |
| `lectores` | Comunidad educativa habilitada (`Estudiante`, `Docente`). | `id_lector` | `documento` (`UNIQUE`), estado (`Activo`, `Sancionado`). |
| `materiales_bibliograficos` | Registros catalográficos de nivel título (Catalogación Grado 1). | `id_material` | `isbn` (`UNIQUE`), clasificación Dewey y signatura topográfica. |
| `ejemplares` | Copias físicas individuales asociadas a cada título. | `id_ejemplar` | `id_material` (`FK ON DELETE RESTRICT`), `codigo_barras` (`UNIQUE`). |
| `prestamos` | Historial y estado de circulación de ejemplares. | `id_prestamo` | `id_ejemplar` (`FK`), `id_lector` (`FK`), `id_bibliotecario` (`FK`). |
| `jornadas_inventario` | Periodos de auditoría y conteo físico de colección. | `id_jornada` | Control de apertura, cierre y estado (`En progreso`, `Finalizada`). |
| `detalle_inventario` | Registro línea a línea de códigos escaneados en jornada. | `id_detalle` | `id_jornada` (`FK ON DELETE CASCADE`), `id_ejemplar` (`FK NULL`). |
| `reservas` | Solicitudes de reserva realizadas por los estudiantes. | `id_reserva` | `id_material` (`FK`), `id_lector` (`FK`). |

---

## 4. Diseño Orientado a Objetos (Clases y Responsabilidades)

El sistema implementa los cuatro pilares de la **Programación Orientada a Objetos**:

### 4.1 Patrón Singleton – `ConexionBD` (`config/conexiondb.php`)
* **Propósito:** Garantizar una única instancia de conexión `PDO` durante el ciclo de vida de cada petición HTTP, adaptándose dinámicamente entre el entorno local (`localhost`) y las variables de entorno de Azure (`MYSQLCONNSTR_AZURE_MYSQL_CONNECTIONSTRING`).
* **Atributo privado:** `private static ?PDO $instancia = null;`
* **Método principal:** `public static function obtenerConexion(): PDO`

### 4.2 Abstracción, Herencia y Polimorfismo – `Persona`, `UsuarioSistema` y `Lector`
* **`Persona` (`models/persona.php`):** Clase abstracta (`abstract class Persona`) que encapsula los atributos comunes `$id`, `$nombre` y `$correo`, definiendo el contrato polimórfico `abstract public function obtenerRolDescriptivo(): string;`.
* **`UsuarioSistema` (`models/usuariosistema.php`):** Extiende de `Persona`. Implementa `iniciarSesion()` (verificación con `password_verify()`) y `registrar()` (cifrado con `PASSWORD_BCRYPT`).
* **`Lector` (`models/lector.php`):** Extiende de `Persona`. Gestiona estudiantes y docentes mediante `registrar()`, `buscar()`, `iniciarSesion()` y `obtenerHistorialPrestamos()`.

### 4.3 Gestión Técnica y de Colección – `MaterialBibliografico` y `Ejemplar`
* **`MaterialBibliografico` (`models/materialbibliografico.php`):** Encapsula los campos de Catalogación Grado 1. Incluye `guardar()`, `buscar()` (con subconsultas de conteo total y disponible) y `eliminar()` (protegido contra borrado si existen ejemplares físicos vinculados).
* **`Ejemplar` (`models/ejemplar.php`):** Implementa `registrarLote()`, método estático que genera automáticamente códigos de barras correlativos únicos (ej. `LB-00101`, `LB-00102`) a partir de un prefijo y un consecutivo numérico.

### 4.4 Operaciones Transaccionales y Auditoría – `Circulacion`, `Inventario` y `Reserva`
* **`Circulacion` (`models/circulacion.php`):**
  * `registrarPrestamo()`: Ejecuta una transacción ACID (`beginTransaction` / `commit` / `rollBack`) que verifica disponibilidad (`FOR UPDATE`), valida el límite máximo de 3 préstamos activos por lector y actualiza el estado del ejemplar a `Prestado`.
  * `registrarDevolucion()`: Cierra el préstamo y actualiza el estado físico del ejemplar (`Disponible` o `En reparacion`) junto con la observación de novedad.
  * `renovarPrestamo()`: Valida que el préstamo esté vigente y no supere el límite de 1 renovación, extendiendo la fecha prevista.
* **`Inventario` (`models/inventario.php`):**
  * `iniciarJornada()`: Crea una jornada de auditoría física.
  * `escanearYConfrontar()`: Compara el código de barras leído contra la tabla `ejemplares` y clasifica el hallazgo en `Encontrado`, `Con novedades` o `No registrado`.
  * `obtenerResumenConfrontacion()`: Calcula en tiempo real encontrados, faltantes, no registrados y con novedades.
* **`Reserva` (`models/reservas.php`):** Gestiona mediante `crear()` y `listarPorLector()` las reservas en línea efectuadas por los estudiantes, evitando reservas duplicadas activas sobre un mismo título.

---

## 5. Seguridad y Buenas Prácticas Implementadas

1. **Prevención de Inyección SQL:** Todas las consultas dinámicas utilizan sentencias preparadas (`PDO::prepare`) con parámetros nombrados y `PDO::ATTR_EMULATE_PREPARES => false`.
2. **Prevención de XSS (Cross-Site Scripting):** Toda salida de datos en las vistas HTML está sanitizada mediante `htmlspecialchars()`.
3. **Protección de Credenciales:** Uso exclusivo de funciones criptográficas nativas de PHP (`password_hash` con algoritmo Bcrypt y `password_verify`).
4. **Control de Acceso Basado en Roles (RBAC):** Validación de sesión activa (`$_SESSION['usuario']`) y segregación estricta de módulos entre `Administrador`, `Bibliotecario` y `Estudiante`.

---

## 6. Mantenimiento y Respaldo

* **Respaldo de Base de Datos:** Realizar exportación periódica en formato `.sql` desde phpMyAdmin (entorno local) o mediante `mysqldump` con SSL en Azure Database for MySQL.
* **Despliegue de Actualizaciones:** Todo cambio confirmado (`commit`) y enviado (`push`) a la rama `main` del repositorio `DayannMichelle/Librarium-bosa` dispara automáticamente la canalización de GitHub Actions hacia Microsoft Azure.
