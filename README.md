# Lubricantes Sapahaqueño · Landing + Tarjeta de Control

Proyecto académico con dos partes que comparten la misma base de datos:

1. **Página pública** (`pagina_web/`): landing de **Lubricantes Sapahaqueño** con servicios, catálogo de aceites, filtros, vehículos, testimonios y formulario de reservas.
2. **Sistema interno** (raíz): **Tarjeta de Control** para registrar vehículos y servicios, ver próximos cambios, reportes y las reservas recibidas desde la web.

## Tecnologías

- **PHP 8.2** (sin frameworks)
- **MySQL / MariaDB 10.4** (XAMPP)
- **HTML5, CSS3 y JavaScript** (sin librerías externas)
- **API JSON** de solo lectura para estadísticas y productos
- Consultas preparadas (`mysqli`), tokens CSRF y escape de salida

## Estructura

```
Mi_proyecto/
├── index.html              # Formulario "Nuevo servicio" (sistema interno)
├── index.php               # Landing (copia compatible en la raíz)
├── guardar.php             # Guarda vehículo + servicio + ítems
├── registros.php           # Lista de servicios
├── ver.php                 # Tarjeta imprimible de un servicio
├── proximos.php            # Próximos cambios / vencidos
├── reporte.php             # Ventas por mes y repuestos más cambiados
├── mensajes.php            # Reservas recibidas desde la landing
├── eliminar.php            # Elimina un servicio
├── menu.php                # Menú compartido del sistema
├── funciones.php           # Helpers (escape, fechas, WhatsApp, parámetros)
├── conexion.php            # Conexión MySQL configurable por variables de entorno
├── style.css / script.js   # Estilos y lógica del sistema interno
├── sql/                    # Esquema y datos de la base
└── pagina_web/              # Landing completa, API y guía de estudio
    ├── index.php
    ├── contacto.php
    ├── landing-*.php
    ├── api/landing.php
    ├── assets/
    ├── img/
    ├── sql/
    └── GUIA-ESTUDIO.pdf
```

## Instalación local (XAMPP)

1. Copia la carpeta en `C:\xampp\htdocs\Mi_proyecto`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. Abre `http://localhost/phpmyadmin` y crea la base de datos `tarjeta_control` (utf8mb4).
4. Importa los scripts en este orden:
   - `sql/01-esquema-base.sql` → tablas `vehiculos`, `servicios`, `servicio_items`.
   - `sql/landing.sql` → tablas `productos_aceite` y `mensajes_contacto` + 8 productos de ejemplo.
5. Abre las páginas:
   - Landing: `http://localhost/Mi_proyecto/pagina_web/`
   - Sistema interno: `http://localhost/Mi_proyecto/index.html`
   - Reservas: `http://localhost/Mi_proyecto/mensajes.php`

> ⚠️ `sql/01-esquema-base.sql` **elimina y vuelve a crear** las tablas del sistema. Úsalo solo en una instalación nueva o para reiniciar la demo. Haz un respaldo antes:
>
> ```bash
> mysqldump -u root tarjeta_control > respaldo.sql
> ```

## Base de datos

Base: `tarjeta_control`

| Tabla | Uso |
|---|---|
| `vehiculos` | Placa, marca, cliente y teléfono |
| `servicios` | Fecha, aceite, SAE, km, próximo cambio, total |
| `servicio_items` | Detalle de ítems revisados/cambiados |
| `productos_aceite` | Catálogo mostrado en la landing |
| `mensajes_contacto` | Reservas y mensajes del formulario web |

La conexión se configura con variables de entorno (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`). En XAMPP usa por defecto `root` sin contraseña; en producción define credenciales propias.

## Seguridad

- Consultas con `prepared statements`.
- Escape de salida con `htmlspecialchars`.
- Token CSRF en la landing y en la eliminación de reservas.
- Honeypot y límite de envíos en el formulario de contacto.
- Cabeceras de seguridad en la landing (CSP, X-Frame-Options, etc.).

> El sistema interno no tiene login: está pensado para uso local. Si se publica en internet, conviene agregar autenticación y CSRF en los formularios internos.

## Publicar la landing en Vercel (demo estática)

Vercel **no ejecuta PHP ni MySQL**. Para mostrar el diseño se genera una versión estática:

```bash
node pagina_web/tools/build-vercel.js
```

Eso crea `pagina_web/index.html`; el formulario abre WhatsApp en lugar de guardar en MySQL.

En Vercel:

1. Importar el repositorio.
2. **Root Directory:** `pagina_web`.
3. **Framework Preset:** Other.
4. **Build Command:** vacío.
5. **Output Directory:** vacío (o `.`).
6. Deploy.

El sistema interno (Tarjeta de Control) y las reservas en MySQL siguen funcionando solo en XAMPP o en un hosting con PHP.

## Nota sobre GitHub Pages

GitHub Pages **no ejecuta PHP ni MySQL**. Este repositorio sirve para guardar y mostrar el código; para una demo en línea se necesita un hosting con PHP y MySQL (por ejemplo, InfinityFree, 000webhost o un VPS).

## Autor

**Eliseo Limachi**  
Proyecto de Lubricantes Sapahaqueño · La Paz, Bolivia
