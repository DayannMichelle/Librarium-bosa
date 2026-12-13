# 📖 Librarium – Sistema de Gestión Bibliotecaria Escolar

**Librarium** es un sistema web de gestión bibliotecaria diseñado a la medida para bibliotecas escolares de la localidad de **Bosa (Bogotá D.C.)**, enfocado en optimizar los procesos técnicos de **Catalogación Grado 1**, **gestión de ejemplares físicos**, **circulación (préstamos, devoluciones, renovaciones y reservas)** e **inventario automatizado mediante escaneo y confrontación física**.

Este repositorio contiene el código fuente desarrollado bajo el paradigma de **Programación Orientada a Objetos (POO)** en **PHP 8** y **MySQL (PDO)**, junto con la documentación técnica y de formulación del proyecto en normas APA 7.ª edición.

---

## 🏗️ Arquitectura y Principios de POO Aplicados

El sistema sigue una arquitectura modular separando la capa de conexión, los modelos de negocio orientados a objetos, la persistencia relacional y las vistas por perfil de usuario:

* **Encapsulamiento:** Atributos privados y protegidos (`private` / `protected`) en todas las entidades (`Persona`, `UsuarioSistema`, `Lector`, `MaterialBibliografico`, `Ejemplar`, `Circulacion`, `Inventario`, `Reserva`), con validaciones estrictas en constructores y métodos.
* **Abstracción y Herencia:** Clase abstracta base `Persona` de la cual heredan `UsuarioSistema` (personal administrativo y bibliotecario) y `Lector` (estudiantes y docentes).
* **Polimorfismo:** Implementación del método abstracto `obtenerRolDescriptivo()` adaptado según el tipo de actor del sistema.
* **Patrón Singleton y Seguridad:** Clase `ConexionBD` con conexión única `PDO`, consultas preparadas (`prepare`/`execute`) para prevenir inyección SQL y cifrado de contraseñas mediante `password_hash()` (`BCRYPT`) y `password_verify()`.
* **Integridad Transaccional (ACID):** Operaciones críticas de préstamos y devoluciones encapsuladas en transacciones (`beginTransaction()`, `commit()`, `rollBack()`).

---

## 👥 Perfiles de Usuario y Funcionalidades

### 1. Perfil Administrador
* **Panel de Estadísticas:** Indicadores institucionales en tiempo real (títulos catalogados, total de ejemplares, tasa de disponibilidad, préstamos activos y vencidos).
* **Gestión de Usuarios (HU06 / HU13):** Creación y administración del directorio de estudiantes y docentes habilitados para el servicio de biblioteca.

### 2. Perfil Bibliotecario
* **Dashboard Operativo (HU02):** Resumen métrico diario de la colección y estado de circulación.
* **Catalogación Grado 1 (HU03 – HU04):** Registro normalizado (Título, Autor, Editorial, Año, ISBN, Clasificación Dewey, Signatura topográfica y Materias) y control de bajas.
* **Gestión de Ejemplares (HU05):** Generación individual o por lotes de copias físicas con código de barras correlativo único (`LB-00xxx`) y ubicación en estantería.
* **Circulación (HU07 – HU09):** Registro de préstamos con validación de disponibilidad y límite simultáneo, devoluciones con reporte de estado físico/novedades y renovaciones.
* **Inventario Automatizado (HU10 – HU11):** Apertura de jornadas de inventario y escaneo de códigos de barras con confrontación inmediata contra el catálogo (`Encontrado`, `Con novedades`, `No registrado`).

### 3. Perfil Estudiante (Portal Autoservicio)
* **Consulta de Catálogo (OPAC):** Búsqueda por título, autor o ISBN con visualización de disponibilidad en tiempo real.
* **Reservas en Línea:** Solicitud de reserva sobre títulos del catálogo institucional.
* **Mis Préstamos y Renovaciones:** Consulta de ejemplares en su poder, fechas previstas de devolución y renovación en línea.

---

## 📂 Estructura del Repositorio

```text
Librarium-bosa/
├── config/
│   └── conexiondb.php             # Clase Singleton de conexión PDO a MySQL
├── database/
│   └── librarium_schema.sql       # Script DDL de tablas, llaves foráneas y restricciones
├── models/
│   ├── persona.php                # Clase abstracta base (Abstracción y Herencia)
│   ├── usuariosistema.php         # Autenticación y gestión de personal (HU01, HU13)
│   ├── lector.php                 # Gestión y autenticación de estudiantes/docentes (HU06)
│   ├── materialbibliografico.php  # Catalogación Grado 1 y consultas (HU03, HU04)
│   ├── ejemplar.php               # Alta por lotes y códigos de barras únicos (HU05)
│   ├── circulacion.php            # Préstamos, devoluciones y renovaciones ACID (HU07-HU09)
│   ├── inventario.php             # Jornadas y confrontación física por escaneo (HU10-HU11)
│   └── reservas.php               # Gestión de reservas estudiantiles
├── views/
│   ├── dashboard.php              # Interfaz de Administrador y Bibliotecario
│   └── estudiante.php             # Portal web para Estudiantes
├── docs/
│   └── Proyecto_Librarium_APA7.pdf # Documento final: Formulación, Prototipo y Manual Técnico
├── index.php                      # Controlador de inicio de sesión por perfil
└── README.md                      # Documentación general e instrucciones de despliegue
```

---

## ⚙️ Requisitos e Instalación Local (XAMPP / Laragon)

1. **Requisitos previos:**
   * Servidor local con **PHP 8.0 o superior** y **MySQL / MariaDB** (XAMPP, Laragon o WAMP).
   * Navegador web actualizado.

2. **Clonar o descargar el proyecto:**
   Ubica la carpeta `Librarium-bosa` dentro del directorio público de tu servidor local:
   * En XAMPP: `C:\xampp\htdocs\Librarium-bosa`
   * En Laragon: `C:\laragon\www\Librarium-bosa`

3. **Configurar la base de datos:**
   * Inicia los servicios **Apache** y **MySQL**.
   * Ingresa a `http://localhost/phpmyadmin`.
   * Ejecuta el script SQL ubicado en `database/librarium_schema.sql` para crear la base de datos `librarium_bosa` y sus tablas.
   * Si tu entorno MySQL utiliza una contraseña distinta a vacía en `root`, ajústala en `config/conexiondb.php`.

4. **Ejecutar la aplicación:**
   Abre tu navegador e ingresa a:
   ```text
   http://localhost/Librarium-bosa/
   ```

---

## 📄 Documentación del Proyecto

En la carpeta `docs/` se encuentra el documento técnico en formato **PDF (Normas APA 7.ª edición)** que integra:
* Formulación del proyecto (diagnóstico institucional en Bosa, alcance, EDT, objetivos, justificación, matriz de riesgos, cronograma y presupuesto).
* Ciclo de vida del prototipo funcional (historias de usuario, criterios de aceptación, evaluación y refinamiento).
* Manual Técnico de implementación en Programación Orientada a Objetos (diagrama relacional, explicación de clases y evidencias de ejecución).

---

## ✒️ Autoría

* **Dayanna Michelle Caldón** – Desarrollo, arquitectura POO y documentación técnica.
* **Programa:** Ingeniería de Software · Asignatura: Proyecto de Software.
