# Tienda Carrito de Compras con Sistema

Tienda online con carrito de compras y sistema administrativo para el personal. Proyecto de portafolio.

> ✅ **Proyecto terminado:** disculpa la tardanza, pero vivo en Venezuela y la energía eléctrica acá es grave, solo trato de seguir adelante :D

## Tecnologías

**Frontend:** Blade, CSS vanilla, JavaScript (`EventSource` / SSE, Vite)

**Backend:** PHP 8.4 con Laravel 13, Livewire/Volt, MySQL, [Prism](https://prismphp.com/) (Gemini)

## Asistente de compras con IA

Burbuja de chat integrada en la tienda pública conectada al inventario real en **MySQL**:

- **Streaming en tiempo real (SSE):** respuestas progresivas desde Laravel (`/asistente/stream`) sin datos de catálogo quemados en JavaScript.
- **Consultas reales a MySQL:** herramienta `buscar_productos_tienda` y búsqueda semántica con embeddings (`RETRIEVAL_DOCUMENT` / `RETRIEVAL_QUERY`) sobre productos activos, precios y stock en `batches`.
- **Restricciones de alcance (2 capas):** filtros locales inmediatos + clasificación estructurada (`Prism::structured()`) para bloquear preguntas de programación, comandos SQL y operaciones/ejercicios matemáticos, extrayendo presupuesto máximo y cantidad deseada.
- **Caché en Laravel con invalidación automática:** caché para el prompt del catálogo, clasificaciones y vectores semánticos, limpiado automáticamente por `InvalidateAssistantCatalogCacheObserver` al modificar `Product`, `Batch`, `Category` o `InventoryLog`.

## Estructura

```
├── compose.yaml               # Orquestación Docker (app PHP 8.4 + MySQL 8.4)
└── tiendaCompras/             # Aplicación Laravel
    ├── Dockerfile.vercel     # Build multi-stage para Docker local y Vercel (MySQL / PostgreSQL)
    ├── docker/                # Configuración limpia de Apache, PHP y arranque para Vercel/Neon
    ├── app/
    │   ├── Actions/           # Casos de uso (streaming SSE, prompt, herramienta de catálogo, inventario)
    │   ├── Catalog/           # Sucursales físicas de la tienda
    │   ├── Http/Controllers/  # Tienda pública, carrito, checkout, inventario y stream del asistente
    │   ├── Models/            # Product, Batch, Category, InventoryLog, Order, Cart
    │   ├── Observers/         # Invalidación automática de caché al cambiar productos o stock
    │   └── Support/           # Guardrail, búsqueda semántica (embeddings) e historial de conversación
    ├── config/prism.php       # Configuración de proveedor Gemini, modelo de chat y embeddings
    ├── resources/
    │   ├── css/               # app.css (entrypoint), admin.css, storefront.css, chat-burbuja.css
    │   ├── js/                # main.js (entrypoint) y chat-burbuja.js (cliente SSE)
    │   └── views/
    │       ├── components/             # Componentes Blade (layouts, forms, storefront, chat-bubble)
    │       ├── partials/               # Fragmentos incluidos (@include)
    │       ├── livewire/               # Componentes Volt (auth, settings, categorías)
    │       └── pages/                  # Páginas que ve el usuario
    │           ├── storefront/         # Tienda pública (StorefrontController)
    │           ├── products/           # Productos (ProductController)
    │           ├── batches/            # Lotes (BatchController)
    │           ├── inventory/          # Inventario (InventoryController)
    │           └── dashboard.blade.php # Panel
    └── routes/web.php
```

## Páginas y endpoints

| Ruta                    | Descripción                                                      |
| ----------------------- | ---------------------------------------------------------------- |
| `/`                     | Portada                                                          |
| `/productos`            | Catálogo con carrito                                             |
| `/sucursales`           | Sucursales y delivery                                            |
| `/nosotros`             | Misión y visión                                                  |
| `/contacto`             | Formulario de contacto                                           |
| `/asistente/stream`     | Flujo SSE del asistente de compras con IA                        |
| `/asistente/reiniciar`  | Reinicia el historial de conversación en sesión                  |
| `/personal/dashboard`   | Panel del personal (requiere autenticación y correo verificado)  |
| `/personal/categories`  | Gestión de categorías                                            |

## Desarrollo

```bash
cd tiendaCompras
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

En `.env` configura tu base de datos MySQL y tu clave de Google Gemini para habilitar el asistente:

```env
GEMINI_API_KEY=tu_clave_aqui
GEMINI_MODEL=gemini-3.5-flash-lite
GEMINI_EMBEDDING_MODEL=gemini-embedding-001
```

Para desarrollo de estilos/scripts: `npm run dev` (recarga) o `npm run build` (producción).
Para ejecutar las pruebas: `.\vendor\bin\pest.bat` (o `./vendor/bin/pest`).

### Con Docker (desde la raíz del repositorio)

```bash
cp tiendaCompras/.env.example tiendaCompras/.env
# Configura APP_KEY y tu GEMINI_API_KEY en tiendaCompras/.env
docker compose up -d --build
docker compose exec --user www-data app php artisan migrate --seed --force
```

La tienda quedará disponible en `http://localhost:8000`.
