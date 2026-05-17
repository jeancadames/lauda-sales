# Lauda Sales — Fase 5

Landing público + Status page con monitoreo real + páginas estáticas (Privacy, Terms, Docs).

## Qué se agrega en esta fase

- **Landing** (`/`): reemplaza el `Welcome.vue` placeholder. Hero con animación cíclica (POS → Mostrador → Factura), features, "cómo funciona" en 3 pasos, sección de ecosistema Lauda, footer con links.
- **Status page** (`/status`): monitoreo real del sistema. Chequea DB, caché, almacenamiento, queue y scheduler. Auto-refresh cada 30s. Resultado cacheado 30s para no martillar la DB.
- **Privacy** (`/privacy`), **Terms** (`/terms`), **Docs** (`/docs`): páginas estáticas con contenido inicial razonable. Docs incluye guía de roles, modos de facturación, atajos del POS, etc.
- **PublicNav**: componente reutilizable para el nav superior de las páginas públicas. Detecta si estás logueado y muestra el botón apropiado (Crear cuenta vs Ir al panel).

## Archivos nuevos / modificados

### Backend
```
app/Services/Status/SystemHealthService.php       [NUEVO]
app/Http/Controllers/Public/PublicController.php  [NUEVO]
routes/web.php                                     [REEMPLAZA — agrega /status, /privacy, /terms, /docs]
```

**Nota:** El `HomeController.php` de Fase 1 queda obsoleto pero NO lo borramos en el sync — solo dejamos de usarlo. La ruta `/` ahora apunta a `PublicController@landing`.

### Frontend
```
resources/js/components/PublicNav.vue
resources/js/pages/public/Landing.vue
resources/js/pages/public/Status.vue
resources/js/pages/public/Privacy.vue
resources/js/pages/public/Terms.vue
resources/js/pages/public/Docs.vue
```

**Sin migraciones, sin paquetes nuevos.**

## Instalación

```bash
# 1. Subir el zip al VPS en /tmp/
cd /tmp
unzip lauda-sales-fase5.zip -d lauda-sales-fase5
ls lauda-sales-fase5/   # debe mostrar: app/  resources/  routes/  README.md

# 2. Sync (BARRA FINAL en origen)
rsync -av /tmp/lauda-sales-fase5/ /home/laudaerp/laravel/lauda-sales-2/

# 3. Limpiar caches
cd /home/laudaerp/laravel/lauda-sales-2
php artisan route:clear
php artisan config:clear
php artisan view:clear

# 4. Si tienes composer run dev: párelo (Ctrl+C) y reinícialo para que Vite tome los nuevos .vue
```

No requiere migraciones, ni `composer install`, ni paquetes nuevos.

## Qué probar

### Landing
1. Abre la raíz de tu app `/` (en incógnito o deslogueado).
2. Debes ver el landing nuevo con la animación cíclica (POS → Mostrador → Factura emitida) cambiando cada 3 segundos.
3. Botones "Crear cuenta gratis" y "Cómo funciona" funcionan. El segundo hace scroll suave a la sección.
4. Scrollea: secciones de cómo funciona (3 pasos), features (6 cards), ecosistema Lauda (con link a status), footer con links a privacy/terms/docs/status.
5. Logueate. Vuelve a `/`. Ahora el PublicNav muestra "Ir al panel" en lugar de "Crear cuenta".

### Status page
1. Ir a `/status`. Banner grande verde "Todos los sistemas funcionan correctamente".
2. Lista de componentes con sus latencias en ms:
   - **Base de datos** — verde con latencia
   - **Caché** — verde con latencia
   - **Almacenamiento** — verde con latencia
   - **Cola de trabajos** — verde con "Sin trabajos en cola" (asumiendo que tu queue es sync o no hay jobs)
   - **Programador (cron)** — verde con "Sin heartbeat configurado" (es OK, no rompe nada)
3. Espera 30 segundos sin recargar: la página se actualiza sola.
4. Click en "Actualizar ahora" → debería reflejar nuevos datos al instante.

### Páginas estáticas
- `/privacy`, `/terms`, `/docs` deben renderizar con contenido inicial. El nav superior tiene links a todas.

### Probar comportamiento de "Caché backend"
Si abres `/status` y refrescas rápido 5 veces seguidas, la latencia de DB debería ser similar — porque el snapshot está cacheado 30s. Después de 30s las latencias deberían cambiar ligeramente (chequeos reales nuevos).

## Notas técnicas

### Status page — cache de 30s
El `SystemHealthService::snapshot()` está envuelto en `Cache::remember('status:snapshot', 30, ...)`. Esto evita que cada visita ejecute 5 queries a la DB, ping al storage, etc. El frontend hace auto-refresh cada 30s para mantenerse sincronizado con el TTL del cache.

Si quieres forzar un check fresco al instante para debug:
```bash
php artisan cache:forget status:snapshot
```

### Status page — heartbeat opcional del scheduler
El check del scheduler busca un valor en cache llamado `scheduler:heartbeat`. Si no existe, reporta "Sin heartbeat configurado" pero no como error. Para activarlo, agrega esta línea en `routes/console.php`:

```php
\Illuminate\Support\Facades\Schedule::call(function () {
    \Illuminate\Support\Facades\Cache::put('scheduler:heartbeat', now(), 3600);
})->everyMinute();
```

Y asegúrate de que el cron de Laravel esté corriendo (`* * * * * php /path/artisan schedule:run`).

### Status page — driver de queue
Si tu `.env` tiene `QUEUE_CONNECTION=sync` (el default), el check de queue reporta "Modo síncrono" en verde y no consulta la tabla `jobs`. Si cambias a `database`, empieza a contar jobs pendientes y fallidos automáticamente.

### Landing — animación
La animación cíclica usa `setInterval` + `<Transition>` de Vue. Se limpia automáticamente con `onUnmounted`. No usa librerías externas.

### El viejo HomeController.php
Lo dejé en el código pero la ruta ya no lo usa. Si quieres limpiar, puedes borrarlo manualmente después del sync:
```bash
rm /home/laudaerp/laravel/lauda-sales-2/app/Http/Controllers/HomeController.php
```

Tampoco hace falta — no rompe nada que quede ahí.

## Eso completa el MVP

Con esta fase quedan cubiertas todas las funcionalidades del plan original:

- ✅ **Fase 1** — Base multi-tenant + Auth + Roles
- ✅ **Fase 2** — Onboarding + Carga CSV
- ✅ **Fase 3** — POS Directo + Factura PDF
- ✅ **Fase 4** — Mostrador → Caja
- ✅ **Fase 5** — Landing + Status + estáticas

El siguiente paso natural es el rediseño visual que mencionaste para alinear con los lineamientos de tus otras apps Lauda.
