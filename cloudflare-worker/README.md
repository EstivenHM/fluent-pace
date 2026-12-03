# Puente IA en Cloudflare Workers (Groq + Gemini con respaldo automático)

Este Worker permite que tus estudiantes autorizados usen **Tutor de escritura (`/writing`)**, **Roleplay (`/roleplay`)** y **"Explícamelo de otra forma"** **sin ingresar ninguna API key** y sin mover tu sitio de **InfinityFree**.

## Paso 1 — Crear el Worker (gratis, sin tarjeta)
1. Crea una cuenta gratuita en [dash.cloudflare.com](https://dash.cloudflare.com).
2. En el menú izquierdo entra a **Workers & Pages** → **Create** → **Create Worker**.
3. Ponle un nombre (ej. `fluent-pace-ai`) y pulsa **Deploy**.
4. Pulsa **Edit code**, borra el código de ejemplo, pega todo el contenido de `cloudflare-worker/worker.js` y pulsa **Deploy**.
5. Copia la URL que te asigna Cloudflare (ej. `https://fluent-pace-ai.tu-usuario.workers.dev`).

## Paso 2 — Configurar tus claves secretas en Cloudflare
En tu Worker ve a **Settings** → **Variables and Secrets** → **Add**:

| Nombre | Tipo | Valor |
|---|---|---|
| `GROQ_API_KEY` | **Secret** | Tu clave gratuita de `console.groq.com` |
| `GEMINI_API_KEY` | **Secret** | Tu clave gratuita de `aistudio.google.com` |
| `AI_PROXY_SECRET` | **Secret** | Inventa una frase secreta larga (ej. 32+ caracteres aleatorios) |
| `ALLOWED_ORIGINS` | **Text** | `https://tu-dominio.infinityfreeapp.com,http://localhost` |
| `DAILY_LIMIT_PER_USER` | **Text** *(opcional)* | `25` (límite diario por alumno) |
| `GROQ_MODEL` | **Text** *(opcional)* | `llama-3.3-70b-versatile` |
| `GEMINI_MODEL` | **Text** *(opcional)* | `gemini-3.5-flash-lite` |

> Si Groq devuelve límite (`429`) o falla, el Worker cambia automáticamente a Gemini sin que el alumno note el corte.

## Paso 3 — Conectar Fluent Pace (`config/app.php`)
En tu archivo local/servidor `config/app.php` (ignorado en Git), agrega:

```php
'ai_proxy_url' => 'https://fluent-pace-ai.tu-usuario.workers.dev',
'ai_proxy_secret' => 'la-misma-frase-secreta-de-AI_PROXY_SECRET',
```

## Paso 4 — Elegir qué estudiantes tienen acceso a la IA
1. Importa la migración `database/migrations/009_users_ai_access.sql` en phpMyAdmin.
2. Entra a **`/admin/users`** en tu panel de administración.
3. Activa o desactiva el acceso IA alumno por alumno con un clic.
   - Solo los usuarios con **IA Activa** verán **Escritura**, **Roleplay** y **"Explícamelo de otra forma"**.
   - El cambio aplica de inmediato (el alumno no necesita cerrar sesión).
