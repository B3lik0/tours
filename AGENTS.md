# Instrucciones para agentes: tours

## Proyecto

Sitio de reservas de tours. La fuente de verdad de los requisitos es [docs/PRD.md](docs/PRD.md); si algo contradice al PRD, se pregunta antes de implementar.

Stack: **Laravel** (PHP 8.4) con Blade y Livewire, MySQL, Stripe Checkout, correo por SMTP. Despliegue objetivo: VPS con cPanel sin acceso root (sin Docker en producción, sin procesos permanentes: tareas con el programador de Laravel y cron).

**Referencia de comportamiento:** el prototipo en Node del repositorio `tours-app` (Next.js, NestJS, Prisma, Supabase) ya validó con Stripe real el flujo de reserva, pago, webhook, cupo, carrito y correo. Se consulta para entender reglas y casos de prueba, no se copia el código.

## Reglas generales

- Nunca se suben claves ni secretos. Solo se versiona `.env.example`.
- El `.env` real vive fuera del directorio público en producción; la raíz del sitio es `public/`.
- Los importes se guardan como enteros en la unidad menor de la moneda.
- Los desarrollos se verifican con pruebas automáticas contra MySQL (no SQLite), porque el cupo depende de bloqueo de filas.

## Migraciones

- Singular table names (e.g. `presupuesto_ventas`, `tipos_catalogo`).
- No ENUM columns: use VARCHAR + FK to catalog tables.
- No JSON columns for relational data: use pivot tables.
- Catalog tables use `activo BOOLEAN DEFAULT TRUE` (soft delete), not `deleted_at`.

## Ramas y entornos

| Rama | Uso |
|------|-----|
| `main` | Solo producción. Nada llega a `main` sin una decisión explícita del equipo para desplegar a producción |
| `testing` | Integración y pruebas. Las ramas de trabajo se integran aquí con merge local |
| `feat/…`, `fix/…`, `docs/…`, `chore/…` | Una rama por trabajo, creada desde `testing` |

## Commits

- **Locales y directos:** cada trabajo va en su propia rama (`feat/…`, `fix/…`, `docs/…`). Los commits son locales. La integración es un merge local a `testing`; no se hace push, PR ni merge a `main` sin que el equipo lo pida.
- **Idioma:** descripción corta en español con prefijo conventional commit (`feat:`, `fix:`, `docs:`, `refactor:`, `chore:`).
- **Sin atribución AI:** no agregar "Co-Authored-By" ni marcas de IA.
- **Scope:** agrupar por unidad lógica (ej. un controller completo con sus vistas, un seeder, un fix).
- **Sin squash:** cada commit representa un avance verificable.
