
# 📗 Manual de Usuario – Sistema de Gestión Bibliotecaria Librarium

**Sistema:** Librarium – Gestión Bibliotecaria Escolar (Localidad de Bosa, Bogotá D.C.)  
**Dirigido a:** Administradores, Bibliotecarios y Estudiantes  
**Acceso Web:** https://librariumbosa-duh3hrf7bsaac0gp.chilecentral-01.azurewebsites.net/index.php

---

## 1. Ingreso al Sistema

1. Abra su navegador web (Chrome, Edge, Firefox o Safari) e ingrese a la URL institucional de **Librarium**.
2. En la pantalla **Inicia sesión**, diligencie:
   * **Usuario o correo institucional:** Su correo registrado en el sistema.
   * **Contraseña:** Su clave asignada *(para estudiantes, el número de documento de identidad como clave inicial)*.
   * **Perfil de acceso:** Seleccione su rol (**Bibliotecario**, **Administrador** o **Estudiante**).
3. Haga clic en **Ingresar al sistema →**.
4. Para salir de forma segura al finalizar su jornada, haga clic en **Cerrar sesión →** en la esquina inferior izquierda.

---

## 2. Guía para el Perfil Administrador

El **Administrador** gestiona los indicadores institucionales y habilita a los usuarios de la comunidad educativa.

### 2.1 Consulta de Estadísticas y Exportación de Reportes
1. Al ingresar, visualizará el panel **Estadísticas** con cinco tarjetas métricas: *Estudiantes / Docentes*, *Títulos catalogados*, *Total ejemplares*, *Préstamos activos* y *Préstamos vencidos*.
2. En la tabla **Indicadores de Gestión Institucional**, consulte la tasa de disponibilidad de la colección.
3. Haga clic en **⬇ Descargar Reporte CSV** para obtener una copia del catálogo e inventario compatible con Microsoft Excel.

### 2.2 Creación de Usuarios (Estudiantes y Docentes)
1. En el menú lateral, seleccione **Usuarios / Estudiantes**.
2. Complete el formulario con *Nombres*, *Apellidos*, *Documento de identidad*, *Tipo de usuario* (`Estudiante` o `Docente`), *Grado o Área*, *Correo electrónico* y *Teléfono*.
3. Haga clic en **+ Crear usuario**. El usuario quedará activo inmediatamente para solicitar préstamos o ingresar al portal estudiantil.

---

## 3. Guía para el Perfil Bibliotecario

El **Bibliotecario** administra los procesos técnicos de catalogación, ejemplares, circulación e inventario físico.

### 3.1 Catalogación Grado 1 y Gestión del Catálogo
1. Seleccione **Catalogación** en el menú izquierdo.
2. Diligencie los 8 campos normalizados: *Título*, *Autor*, *Editorial*, *Año*, *ISBN*, *Clasificación Dewey*, *Signatura topográfica* y *Materias* (separadas por punto y coma `;`).
3. Haga clic en **+ Guardar en catálogo**.
4. Para dar de baja un título obsoleto que no tenga copias físicas asociadas, haga clic en el botón rojo **Eliminar** en la tabla del catálogo.

### 3.2 Alta de Ejemplares Físicos por Lote
1. Ingrese al módulo **Ejemplares**.
2. Seleccione un título previamente catalogado, indique la **cantidad de copias**, el **código de barras inicial** (ej. `LB-00101`) y la **ubicación física** en estantería.
3. Haga clic en **+ Generar ejemplares**. El sistema creará los códigos consecutivos únicos automáticamente.

### 3.3 Circulación: Préstamos, Devoluciones y Renovaciones
1. Entre al módulo **Circulación**.
2. **Registrar préstamo:** Seleccione un ejemplar disponible, elija al estudiante o docente, defina los días de préstamo (14 días por defecto) y haga clic en **Confirmar préstamo**.
3. **Registrar devolución:** En la tabla de préstamos activos, seleccione el estado físico del libro (`Buen estado` o `Con daño / Reparación`), escriba una observación si aplica y haga clic en **Devolver**.
4. **Renovar préstamo:** Haga clic en **+14 días** junto al préstamo vigente (permitido hasta 1 renovación si no está vencido).

### 3.4 Inventario Automatizado por Escaneo
1. Abra el módulo **Inventario**.
2. Cree una nueva auditoría escribiendo el nombre del periodo (ej. *Inventario Semestre I - 2026*) y haciendo clic en **+ Abrir jornada**.
3. Seleccione la jornada activa, ubique el cursor en el campo de código de barras y escanee cada libro con el lector óptico (o digite el código).
4. Haga clic en **Confrontar ejemplar** para ver el estado (`Encontrado`, `Con novedades` o `No registrado`) y el conteo acumulado de faltantes.

---

## 4. Guía para el Perfil Estudiante (Portal Autoservicio)

1. **Consultar Catálogo y Reservar:** En la pestaña **Consultar Catálogo**, busque libros por título, autor o ISBN, verifique los ejemplares disponibles y haga clic en **Reservar**.
2. **Mis Préstamos y Renovación:** En **Mis Préstamos**, revise los libros que tiene en su poder, su fecha exacta de vencimiento y haga clic en **Renovar (+14 días)** si necesita extender el plazo.
3. **Mis Reservas:** En **Mis Reservas**, consulte el estado de las solicitudes realizadas para reclamarlas en el mostrador de la biblioteca.
