# FinTrack · Administrador de finanzas personales

Proyecto semestral de **Desarrollo Web** (Guía de Actividad N°13, UTP · FISC).
Aplicación web en **HTML5, CSS3, JavaScript nativo, PHP y MySQL/MariaDB** que corre localmente en **XAMPP**.

---

## 1. Instalación (XAMPP en Windows)

1. Copia la carpeta `FinTrack` dentro de `C:\xampp\htdocs\`.
2. Abre el **XAMPP Control Panel** e inicia **Apache** y **MySQL**.
3. Entra a **phpMyAdmin**: <http://localhost/phpmyadmin>.
4. Pestaña **Importar**, selecciona `FinTrack/database/fintrack.sql` y pulsa **Continuar**.
   El script crea la base de datos `fintrack`, las 7 tablas, los procedimientos almacenados,
   las categorías predefinidas y el usuario administrador.
5. Abre la aplicación: <http://localhost/FinTrack/>

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `adminX1473` | Administrador |

> Si tu MySQL usa otra contraseña, o la carpeta tiene otro nombre, edita `config/config.php`
> (`DB_PASS`, `BASE_URL`).

---

## 2. Cumplimiento de los requisitos de la guía

| Requisito | Implementación |
|---|---|
| Login para acceder | `vistas/login.php`, contraseñas con `password_hash()` y `password_verify()` |
| No navegar ninguna sección sin sesión | Cada página privada incluye `includes/auth.php`, que redirige al login **en el servidor** |
| Registro de nuevos usuarios | `vistas/registro.php`, que usa el procedimiento `sp_registrar_usuario` |
| Perfil: actualizar datos excepto la llave primaria | `vistas/perfil.php`: `id_usuario` (PK) y `username` en solo lectura; el `UPDATE` nunca los incluye |
| Mínimo 5 secciones en el menú | Dashboard, Ingresos, Gastos, Presupuestos, Ahorros, Categorías y Mi perfil |
| Diseño consistente, limpio y atractivo | Estilo fintech: fondo grafito, acento #108C80 y tipografía Manrope; sidebar plegable, tarjetas, gráficos SVG y diseño responsive |
| Cambio de idioma (Español + 1) | Español / Inglés (`lang/es.php`, `lang/en.php`); se mantiene al navegar |
| Mostrar siempre el usuario con sesión | En la barra superior y en el sidebar de todas las páginas |
| Usuario `admin` / `adminX1473` | Se crea en `fintrack.sql` (contraseña guardada en hash) |
| Menú "Administrar usuarios" (listar y eliminar) | `vistas/usuarios.php`, solo para el rol admin; el admin no puede eliminarse a sí mismo |
| Base de datos con 2 o 3 tablas como mínimo | 7 tablas relacionadas con llaves foráneas |
| *Opcional:* procedimientos almacenados | 8 procedimientos, invocados con `CALL` desde PHP (ver sección 5) |

---

## 3. Estructura del proyecto

Sigue la misma organización de los laboratorios y parciales del curso
(`index.php` en la raíz, `css/`, `js/`, `img/` y las páginas en `vistas/`),
más las carpetas que necesita una aplicación con base de datos.

```
FinTrack/
├── index.php            Página de inicio pública (landing animada con el scroll)
├── css/
│   ├── estilos.css      Estilos de toda la aplicación
│   └── landing.css      Estilos de la página de inicio
├── js/
│   ├── app.js           Menú, notificaciones, confirmaciones, contadores y barras animadas
│   ├── graficos.js      Gráficos SVG del dashboard (barras y dona)
│   └── landing.js       Animaciones de la página de inicio
├── img/                 favicon.svg
├── fuentes/             manrope-latin.woff2 (tipografía local, funciona sin internet)
├── vistas/              Páginas de la aplicación
│   ├── login.php · registro.php · salir.php
│   ├── dashboard.php · ingresos.php · gastos.php · presupuestos.php · ahorros.php
│   ├── categorias.php · perfil.php
│   └── usuarios.php     Administrar usuarios (solo rol admin)
│
│   ── Carpetas adicionales (no estaban en los laboratorios) ──
├── config/              config.php (constantes) · database.php (conexión MySQLi)
├── includes/            Partes de PHP compartidas por todas las vistas
│   ├── bootstrap.php    Arranque: sesión segura, idioma, verificación CSRF
│   ├── session.php      Funciones de autenticación
│   ├── auth.php         PROTECCIÓN: se incluye al inicio de cada página privada
│   ├── helpers.php      Consultas preparadas, escapado, formato, mensajes
│   ├── i18n.php · icons.php · movimientos.php
│   └── header.php · sidebar.php · footer.php · guest_header.php · guest_footer.php · toasts.php
├── lang/                es.php · en.php (textos en español e inglés)
├── database/
│   ├── fintrack.sql     Crea la base, las tablas, los procedimientos y el admin
│   ├── datos_prueba.sql Usuarios de ejemplo con 6 meses de movimientos
│   └── cargar_datos.bat Carga la base con doble clic (MySQL de XAMPP)
├── pruebas/
│   ├── prueba_funcional.ps1  48 pruebas automáticas de punta a punta
│   └── ejecutar_pruebas.bat  Las ejecuta con doble clic
├── GUIA_USUARIO.md      Funcionalidades por tipo de usuario, paso a paso
└── README.md
```

Las carpetas `config`, `includes`, `lang`, `database` y `pruebas` tienen un `.htaccess` con
`Require all denied`, así que no se pueden abrir desde el navegador.

**¿Por qué las carpetas adicionales?** En los laboratorios cada página tenía todo su código. Aquí
hay base de datos, sesiones y dos idiomas, así que la conexión, la seguridad y las partes comunes
(cabecera, menú, pie) se escriben una sola vez en `config/` e `includes/` y cada vista las incluye
con `require`. `database/` guarda los scripts SQL y `pruebas/` las pruebas automáticas.
---

## 4. Base de datos `fintrack`

| Tabla | Descripción | Relaciones |
|---|---|---|
| `usuarios` | Cuentas (PK `id_usuario`, `username` y `email` únicos, `rol`, `idioma`) | — |
| `categorias` | `id_usuario` NULL = predefinida; con valor = propia del usuario | FK → usuarios (CASCADE) |
| `ingresos` | Descripción, monto, fecha y categoría | FK → usuarios (CASCADE), categorias (SET NULL) |
| `gastos` | Descripción, monto, fecha y categoría | FK → usuarios (CASCADE), categorias (SET NULL) |
| `presupuestos` | Límite mensual por categoría (único por usuario/categoría/año/mes) | FK → usuarios, categorias (CASCADE) |
| `metas_ahorro` | Nombre, monto objetivo y fecha límite | FK → usuarios (CASCADE) |
| `aportaciones_ahorro` | Aportes a una meta | FK → metas_ahorro (CASCADE) |

Restricciones `CHECK`: montos mayores que 0, mes entre 1 y 12, idioma `es` o `en`.
Al eliminar un usuario se eliminan en cascada todos sus datos.

**Aislamiento de datos:** todas las consultas filtran por el `id_usuario` de la sesión,
nunca por uno enviado desde el formulario. Así, un usuario no puede ver, editar ni borrar
registros de otro, aunque cambie los IDs en la URL o en el formulario.

---

## 5. Procedimientos almacenados

Se crean en `database/fintrack.sql` (bloque `DELIMITER $$`). Desde PHP se llaman con
**sentencias preparadas** mediante la función `db_query()` de `includes/helpers.php`, que también
consume el conjunto de resultados extra que devuelve un `CALL`:

```php
// Ejemplo: registrar un gasto (includes/movimientos.php)
$res = db_query('CALL sp_registrar_gasto(?, ?, ?, ?, ?)', 'iisds',
                [$idUsuario, $idCategoria, $descripcion, $monto, $fecha]);
$ok = $res[0]['filas'] > 0;   // 0 = la categoría no era válida para ese usuario
```

| Procedimiento | Parámetros | Uso | Llamado desde |
|---|---|---|---|
| `sp_registrar_usuario` | username, nombre, email, hash, idioma | Alta de usuario | `vistas/registro.php` |
| `sp_registrar_ingreso` | id_usuario, id_categoria, descripción, monto, fecha | Alta de ingreso (valida la categoría) | `includes/movimientos.php` |
| `sp_registrar_gasto` | igual que el anterior | Alta de gasto (valida la categoría) | `includes/movimientos.php` |
| `sp_registrar_aportacion` | id_usuario, id_meta, monto, fecha, nota | Aporte solo si la meta es del usuario | `vistas/ahorros.php` |
| `sp_resumen_financiero` | id_usuario, año, mes | Totales, saldo y totales del mes | `vistas/dashboard.php` |
| `sp_estado_presupuestos` | id_usuario, año, mes | Límite, gastado, disponible y % por categoría | `dashboard.php`, `presupuestos.php` |
| `sp_guardar_presupuesto` | id_usuario, id_categoria, año, mes, límite | Crea o actualiza un presupuesto | `vistas/presupuestos.php` |
| `sp_eliminar_usuario` | id_a_eliminar, id_admin | Borra al usuario si no es admin ni uno mismo | `vistas/usuarios.php` |

**Saldo disponible** = ingresos − gastos − aportaciones a metas de ahorro.

---

## 6. Diseño y recursos

- **Tipografía Manrope:** se aloja en `fuentes/` y se carga con `@font-face` de CSS3, sin CDN, así que funciona sin internet. Su licencia es libre (SIL Open Font License 1.1).
- **Colores:** el acento `#108C80` se usa en botones principales, elementos seleccionados e indicadores. En gráficos y enlaces se usa su variante clara `#17A597`, que se lee mejor sobre el fondo grafito y se distingue del naranja de gastos también con daltonismo.
- **Barra lateral plegable:** el control junto al logo la contrae (solo íconos; el nombre de cada sección aparece al pasar el cursor) o la expande. El estado se recuerda en la cookie `ft_sidebar`.

### Página de inicio animada (`index.php` + `js/landing.js`)

Ocho mecánicas de scroll adaptadas a finanzas personales, con JavaScript nativo (sin librerías).
`p` es el progreso de cada escena, de 0 a 1, según cuánto se ha recorrido con el scroll.

| # | Mecánica | Adaptación en FinTrack | Cómo se calcula |
|---|---|---|---|
| 1 | Letra-objeto | El punto de la "i" de *FinTrack* es una moneda | La "i" se dibuja con CSS (palo + moneda) |
| 2 | Objeto guía | La moneda se despega del logo y baja por la orilla derecha | `y = 16 % + 68 % · progreso de la página`; balanceo `sin(t · 1.25) · 0.014` |
| 3 | Pantalla dividida | Arriba una moneda 3D avanza por un riel; abajo pasan las tarjetas de los módulos | Tarjetas: `translateX(−p · ancho sobrante)` |
| 4 | Giro realista | La moneda rueda sin resbalar | `ángulo = distancia / radio` |
| 5 | Portal | La cámara entra por la ranura de la alcancía; a oscuras aparece el dashboard | Zoom `1 + p³ · 34`; cambio de escena en `p = 0.5` con la pantalla en negro |
| 6 | Construcción progresiva | Se apila una moneda por mes; las etiquetas van 3 capas detrás | `detalles = capas − 3` (se ponen al día al final) |
| 7 | Contador | "Mes 1 de 12" hasta $3,000, con hitos en los meses 3, 6, 9 y 12 | `valor = round(1 + p · (N − 1))` |
| 8 | Selector | Las categorías se iluminan y muestran su nombre; al hacer clic se abre un cajón con su detalle | Cajón con `grid-template-rows: 0fr → 1fr` |

Con la opción del sistema *reducir movimiento*, o sin JavaScript, todo se muestra completo y sin animación.
Dentro de la aplicación, los montos del dashboard cuentan desde cero y las barras de progreso crecen al cargar.

---

## 7. Seguridad aplicada

- Contraseñas con `password_hash()` (bcrypt) y `password_verify()`.
- Consultas preparadas con MySQLi en todas las operaciones (evitan la inyección SQL).
- Token **CSRF** en todos los formularios POST, verificado en `includes/bootstrap.php`.
- Salida escapada con `htmlspecialchars()` (función `e()`), contra XSS.
- `session_regenerate_id()` al iniciar sesión y cookie de sesión `HttpOnly` / `SameSite=Lax`.
- Verificación de sesión y de rol **en el servidor**: `require_login()` y `require_admin()`.
- Si el administrador elimina una cuenta con la sesión abierta, ese usuario es expulsado en su siguiente petición.

---

## 8. Pruebas

Con Apache y MySQL iniciados y los datos de prueba cargados, haz doble clic en
`pruebas/ejecutar_pruebas.bat` (o ejecuta `powershell -ExecutionPolicy Bypass -File pruebas\prueba_funcional.ps1`).

Las 48 pruebas revisan: sintaxis de todos los PHP, páginas públicas, redirección al login sin sesión,
carpetas internas bloqueadas (403), inicio de sesión, alta y baja de un gasto, protección CSRF,
que un usuario no pueda tocar datos de otro, permisos del administrador, *Primeros pasos* y el cambio de idioma.

---
## 9. Entrega

1. En phpMyAdmin, selecciona la base `fintrack` → **Exportar** → **Rápido / SQL**. Guarda el archivo dentro de `database/`.
2. Comprime la carpeta `FinTrack` en un `.zip`.
3. Adjunta el enlace al video con la navegación de la aplicación.
