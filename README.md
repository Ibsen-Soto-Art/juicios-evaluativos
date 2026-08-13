# Sistema de Gestión de Juicios Evaluativos — SENA

Sistema web académico para cargar, almacenar, consultar y analizar los juicios evaluativos de los aprendices, reemplazando los reportes planos en Excel por una base de datos relacional con interfaz web.

---

## Stack técnico

| Capa       | Tecnología |
|------------|------------|
| Backend    | PHP 8.x puro (sin frameworks) |
| Base de datos | MySQL 8.x / MariaDB |
| Acceso a datos | PDO con prepared statements |
| Frontend   | HTML5 + CSS3 + JavaScript vanilla |
| Servidor   | Apache vía XAMPP (Windows) |
| Fuentes    | Google Fonts — Inter |

---

## Requisitos previos

- XAMPP con Apache y MySQL activos
- PHP 8.1 o superior
- MySQL / MariaDB
- Navegador moderno (Chrome, Firefox, Edge)

---

## Instalación

### 1. Clonar o copiar el proyecto

```
C:\xampp\htdocs\juicios_evaluativos\
```

### 2. Importar la base de datos

1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
2. Crear una base de datos llamada `juicios_evaluativos` con cotejamiento `utf8mb4_unicode_ci`
3. Importar el archivo `sql/juicios_evaluativos_phpmyadmin.sql`

### 3. Verificar la conexión

Editar `config/conexion.php` si es necesario:

```php
private const DSN     = 'mysql:host=localhost;port=3306;dbname=juicios_evaluativos;charset=utf8mb4';
private const USUARIO = 'root';
private const CLAVE   = '';   // contraseña vacía en XAMPP por defecto
```

### 4. Acceder al sistema

```
http://localhost/juicios_evaluativos/public/login.php
```

---

## Credenciales de prueba

| Campo    | Valor                  |
|----------|------------------------|
| Correo   | admin@sena.edu.co      |
| Contraseña | admin123             |

> ⚠️ En producción, reemplazar con autenticación real contra la tabla `funcionario` con contraseñas hasheadas (bcrypt).

---

## Estructura de carpetas

```
juicios_evaluativos/
├── config/
│   └── conexion.php          # Singleton PDO
├── public/
│   ├── index.php             # Dashboard principal
│   ├── login.php             # Autenticación
│   └── logout.php            # Cierre de sesión
├── modulos/
│   ├── aprendices/           # CRUD + vista detalle con avance
│   ├── juicios/              # CRUD + API JSON para selector en cascada
│   ├── competencias/         # CRUD
│   ├── resultados/           # CRUD
│   ├── fichas/               # CRUD
│   ├── funcionarios/         # CRUD
│   └── reportes/
│       ├── dashboard.php          # Dashboard analítico con gráficos
│       ├── avance_aprendiz.php    # Reporte tabular + exportación CSV
│       └── aprobacion_competencia.php  # Reporte + exportación CSV
├── modelos/
│   ├── Aprendiz.php
│   ├── Juicio.php
│   ├── Competencia.php
│   ├── ResultadoAprendizaje.php
│   ├── Ficha.php
│   ├── Funcionario.php
│   └── Reporte.php
├── includes/
│   ├── header.php            # Cabecera HTML + topbar
│   ├── sidebar.php           # Menú lateral con iconos SVG
│   ├── footer.php            # Cierre HTML + carga de JS
│   ├── auth.php              # Control de sesión
│   └── helpers.php           # Funciones de utilidad
├── assets/
│   ├── css/
│   │   └── style.css         # Diseño completo (variables, layout, componentes)
│   └── js/
│       └── app.js            # Sidebar, confirmaciones, validación, filtros
├── sql/
│   └── juicios_evaluativos_phpmyadmin.sql
├── uploads/
├── .htaccess                 # Seguridad + caché + UTF-8
└── README.md
```

---

## Módulos disponibles

| Módulo | Funcionalidades |
|--------|----------------|
| **Dashboard** | KPIs en tiempo real, gráfico de barras, últimos juicios |
| **Aprendices** | CRUD completo, vista detalle con % avance y juicios por competencia |
| **Juicios Evaluativos** | CRUD, filtros múltiples, selector en cascada competencia → resultado |
| **Fichas** | CRUD, conteo de aprendices por ficha |
| **Funcionarios** | CRUD, bloqueo de eliminación si tiene juicios |
| **Competencias** | CRUD, conteo de resultados asociados |
| **Resultados de Aprendizaje** | CRUD, filtro por competencia y programa |
| **Reportes** | Dashboard analítico, avance por aprendiz, aprobación por competencia, exportación CSV |

---

## Seguridad implementada

- Todas las consultas SQL usan **prepared statements con parámetros**
- Toda salida HTML pasa por `htmlspecialchars` (`escapar()`)
- Protección contra fijación de sesión (`session_regenerate_id`)
- `.htaccess` bloquea acceso a `config/`, `modelos/`, `includes/`, `sql/`
- Cabeceras de seguridad: `X-Frame-Options`, `X-Content-Type-Options`, `X-XSS-Protection`
- Mensajes de error de BD solo al log del servidor, nunca al usuario

---

## Capturas de pantalla

> *(Pendiente de agregar imágenes)*

- `docs/login.png` — Pantalla de inicio de sesión
- `docs/dashboard.png` — Dashboard principal con KPIs
- `docs/aprendiz_detalle.png` — Vista detalle con avance académico
- `docs/juicios_listar.png` — Listado de juicios con filtros
- `docs/reportes_dashboard.png` — Dashboard de reportes con gráficos

---

## Notas de desarrollo

- **PHP mínimo requerido:** 8.1 (uso de `readonly`, `never`, `match`, `array|false`)
- **Charset:** UTF-8 sin BOM en todos los archivos
- El módulo de juicios usa un endpoint PHP (`api_resultados.php`) para la carga dinámica del selector de resultados por competencia
- La exportación CSV incluye BOM (`\xEF\xBB\xBF`) para compatibilidad con Microsoft Excel en Windows
- Los colores del sistema siguen la identidad visual del SENA: verde primario `#39A900`
