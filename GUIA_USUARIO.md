# FinTrack · Guía de usuario

Esta guía explica qué puede hacer cada tipo de usuario en FinTrack y cómo hacerlo paso a paso.

- **Dirección:** <http://localhost/FinTrack/> (con Apache y MySQL iniciados en XAMPP)
- **Usuarios de prueba:** vienen en `database/fintrack_phpmyadmin.sql` (sección 6)

---

## 1. Tipos de usuario

| Funcionalidad | Visitante | Usuario | Administrador |
|---|:-:|:-:|:-:|
| Ver la página de inicio animada | ✅ | ✅ | ✅ |
| Cambiar el idioma (español / inglés) | ✅ | ✅ | ✅ |
| Crear una cuenta | ✅ | — | — |
| Iniciar y cerrar sesión | ✅ | ✅ | ✅ |
| Ver el dashboard con su resumen y gráficos | — | ✅ | ✅ |
| Registrar, editar, buscar y eliminar ingresos | — | ✅ | ✅ |
| Registrar, editar, buscar y eliminar gastos | — | ✅ | ✅ |
| Crear presupuestos mensuales por categoría | — | ✅ | ✅ |
| Crear metas de ahorro y registrar aportaciones | — | ✅ | ✅ |
| Crear categorías propias | — | ✅ | ✅ |
| Editar su perfil y cambiar su contraseña | — | ✅ | ✅ |
| Ver la lista de usuarios registrados | — | — | ✅ |
| Eliminar cuentas de otros usuarios | — | — | ✅ |

> Cada usuario solo ve **su propia** información. El administrador ve cuántos registros tiene cada usuario, pero no sus montos.

---

## 2. Visitante (sin sesión)

### 2.1 Recorrer la página de inicio
1. Abre <http://localhost/FinTrack/>.
2. Desliza hacia abajo (rueda del ratón o el dedo en el celular). Cada sección se anima con el scroll:
   - **Inicio:** el punto de la "i" de *FinTrack* es una moneda. Al bajar, se despega del logo y te acompaña por la orilla derecha.
   - **Tu dinero en movimiento:** arriba una moneda rueda por un riel; abajo pasan las tarjetas de los módulos de la app.
   - **Alcancía:** una moneda entra por la ranura y la cámara entra con ella; adentro aparece un ejemplo del dashboard.
   - **Tu meta crece capa por capa:** se apilan monedas mes a mes y el contador sube de 1 a 12 hasta los $3,000.
   - **¿En qué se va tu dinero?:** pasa el ratón sobre un bloque para ver el nombre de la categoría; haz clic para abrir el cajón con su detalle. Se cierra con la ✕, con la tecla `Esc` o haciendo clic otra vez en el bloque.
3. Usa los enlaces del menú superior (*Cómo funciona*, *Metas*, *Categorías*) para saltar a una sección.

> Si en tu sistema activaste *reducir movimiento* (accesibilidad), la página se muestra completa y sin animaciones.

### 2.2 Cambiar el idioma
1. Haz clic en **ES** o **EN** en la parte superior.
2. El idioma se mantiene mientras navegas. Si inicias sesión, también queda guardado en tu perfil.

### 2.3 Crear una cuenta
1. En la página de inicio, haz clic en **Crear cuenta gratis**.
2. Completa nombre completo, nombre de usuario, correo, contraseña y su confirmación.
   - El usuario lleva de 3 a 30 caracteres (letras, números, punto o guion bajo) y **no se puede cambiar después**.
   - La contraseña necesita al menos 8 caracteres, con una letra y un número.
3. Pulsa **Crear cuenta**. Volverás al login con un mensaje de confirmación.

### 2.4 Iniciar sesión
1. Haz clic en **Iniciar sesión**.
2. Escribe tu usuario **o** tu correo y tu contraseña, y pulsa **Entrar**.
3. Para probar rápido, el recuadro **Usuarios de prueba** tiene un botón **Usar** que llena el formulario por ti.

---

## 3. Usuario

Al entrar llegas al **Dashboard**. El menú lateral lleva a todas las secciones; el botón **«** junto al logo lo contrae para dejar solo los íconos. En el celular se abre con el botón ☰.

### 3.1 Primeros pasos (cuentas nuevas)
Si tu cuenta está vacía, el dashboard muestra la tarjeta **Primeros pasos** con cuatro tareas:
1. Registra tu primer ingreso.
2. Registra tu primer gasto.
3. Crea un presupuesto para este mes.
4. Crea una meta de ahorro.

Cada tarea tiene un botón **Ir →** que te lleva al formulario. Al completarla se marca como **Hecho**, y la tarjeta desaparece cuando terminas las cuatro.

### 3.2 Dashboard
Muestra, para el mes actual:
- **Saldo disponible** = ingresos − gastos − aportes a metas de ahorro.
- Totales de ingresos, gastos y ahorros (los montos se animan al cargar).
- Gráfico de **ingresos vs. gastos** de los últimos 6 meses.
- **Resumen del mes** y la **tasa de ahorro**.
- **Gastos por categoría** (gráfico de dona).
- Estado de los **presupuestos** y las **últimas transacciones**.
- Una alerta roja si superaste algún presupuesto.

Los botones **Nuevo ingreso** y **Nuevo gasto** llevan directo al formulario.

### 3.3 Registrar un ingreso o un gasto
1. Entra a **Ingresos** (o **Gastos**) en el menú.
2. En el formulario escribe la descripción (ej. *Salario de diciembre*), el monto, la fecha y la categoría.
3. Pulsa **Guardar**. El movimiento aparece en el historial del mes de esa fecha.

### 3.4 Buscar, editar y eliminar movimientos
1. En el historial, usa los filtros:
   - **Mes** (o *Todo el historial*).
   - **Categoría**.
   - **Buscar** por descripción.
2. Para **editar**, pulsa el ícono del lápiz: el formulario se llena con los datos, los cambias y pulsas **Guardar cambios**.
3. Para **eliminar**, pulsa el ícono de la papelera y confirma en la ventana que aparece. No se puede deshacer.

### 3.5 Presupuestos
1. Entra a **Presupuestos** y elige el **período** (mes).
2. En **Nuevo presupuesto**, elige una categoría de gasto y escribe el **límite mensual**. Pulsa **Guardar**.
   - Si ya había un presupuesto para esa categoría en ese mes, se actualiza su límite.
3. Cada presupuesto muestra lo gastado, lo disponible y su estado:
   - 🟢 **En control:** menos del 80 % del límite.
   - 🟡 **Cerca del límite:** del 80 % al 100 %.
   - 🔴 **Límite superado:** más del 100 %.
4. Puedes editar o eliminar cada presupuesto con sus botones.

### 3.6 Metas de ahorro
1. Entra a **Ahorros**.
2. En **Nueva meta**, escribe el nombre (ej. *Fondo de emergencia*), el monto objetivo y, si quieres, una fecha límite. Pulsa **Guardar**.
3. Para ahorrar, escribe el monto y la fecha en el campo **Aportar** de la meta y pulsa el botón. Puedes añadir una nota.
4. La barra muestra el progreso. Al llegar al objetivo, la meta se marca como **Meta alcanzada**.
5. En el **historial de aportaciones** puedes eliminar un aporte. También puedes editar o eliminar la meta completa.

> Las aportaciones se descuentan de tu saldo disponible.

### 3.7 Categorías
1. Entra a **Categorías**. Verás las **predefinidas** (las mismas para todos) y las **personales** (solo tuyas).
2. En **Nueva categoría**, escribe el nombre, elige si es de **ingreso** o de **gasto** y escoge un color. Pulsa **Guardar**.
3. Puedes editar el nombre y el color de tus categorías (el tipo no cambia una vez creada) o eliminarlas.

> Las categorías predefinidas no se pueden modificar.

### 3.8 Mi perfil
1. Haz clic en tu nombre arriba a la derecha, o en **Mi perfil** en el menú.
2. **Información personal:** cambia tu nombre, tu correo y tu idioma preferido, y pulsa **Guardar cambios**.
   - El ID de usuario y el nombre de usuario son de solo lectura.
3. **Cambiar contraseña:** escribe la contraseña actual y la nueva, y pulsa **Guardar**.

### 3.9 Cerrar sesión
Pulsa **Cerrar sesión** al final del menú lateral (o en *Mi perfil*).

---

## 4. Administrador

El administrador tiene **todo lo del usuario** (sección 3) más el menú **Administrar usuarios**.

### 4.1 Ver los usuarios
1. Inicia sesión como `admin`.
2. Entra a **Administrar usuarios**, en la sección *Administración* del menú.
3. Verás los totales (usuarios registrados, administradores y nuevos del mes) y la tabla de usuarios.
4. Usa **Buscar** para filtrar por usuario, nombre o correo.
5. Pulsa el ícono del ojo (**Ver**) en un usuario para abrir su detalle: cuántos ingresos, gastos, metas, presupuestos y categorías propias tiene. No se muestran montos.

### 4.2 Eliminar un usuario
1. En la fila del usuario, pulsa el ícono de la papelera (**Eliminar**) y confirma.
2. Se borran la cuenta y **toda** su información financiera. No se puede deshacer.

> No se puede eliminar al propio administrador ni a otros administradores: aparecen como **Protegido**.

---

## 5. Recorrido sugerido para una demostración

1. **Landing:** abre <http://localhost/FinTrack/> y baja despacio por todas las secciones. Abre una categoría en el selector.
2. **Login con datos:** entra como `demo` y muestra el dashboard (gráficos, alerta de presupuesto, últimas transacciones).
3. **Registrar:** agrega un gasto de *Entretenimiento* y vuelve al dashboard para ver cómo cambian los montos.
4. **Presupuestos:** muestra los tres estados (en control, cerca del límite y superado).
5. **Ahorros:** registra una aportación a *Laptop nueva*.
6. **Idioma:** cambia a **EN** y navega a otra sección.
7. **Cuenta nueva:** cierra sesión, entra como `carlos` y muestra la guía de **Primeros pasos**.
8. **Administrador:** entra como `admin`, abre **Administrar usuarios**, consulta el detalle de `ana` y, si quieres, elimina a `carlos`. Para recuperarlo, vuelve a cargar los datos de prueba.

---

## 6. Usuarios de prueba

Ya vienen incluidos en `database/fintrack_phpmyadmin.sql`. Si se importó `fintrack.sql`, se cargan importando `database/datos_prueba.sql` en phpMyAdmin (pestaña **Importar**).

| Usuario | Contraseña | Rol | Qué tiene |
|---|---|---|---|
| `admin` | `adminX1473` | Administrador | Se crea con `fintrack.sql`; acceso a *Administrar usuarios* |
| `demo` | `Demo1234` | Usuario | 6 meses de ingresos y gastos, 7 presupuestos este mes (uno superado), 3 metas de ahorro y una categoría propia (*Mascotas*) |
| `ana` | `Demo1234` | Usuario | 3 meses de datos y la interfaz en inglés |
| `carlos` | `Demo1234` | Usuario | Cuenta vacía, para mostrar *Primeros pasos* |

Las fechas se calculan a partir del día en que cargas el script, así el mes actual siempre tiene información. Puedes volver a cargarlo cuando quieras: reemplaza a esos tres usuarios y no toca a los demás.
