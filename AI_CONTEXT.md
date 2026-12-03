# AI_CONTEXT.md — Fluent Pace

> **Propósito:** Memoria técnica viva del proyecto **Fluent Pace** (agnóstica al asistente o agente de IA).
> **Regla obligatoria:** Todo agente o desarrollador que complete una tarea con cambios en archivos, esquema SQL, rutas o endpoints DEBE actualizar este documento antes de dar por cerrada su intervención.

---

## 1. Resumen y Restricciones del Entorno
- **Producto:** Plataforma web gratuita de autoaprendizaje de inglés (A1–B2) con teoría breve y práctica sin límite de tiempo.
- **Hosting objetivo:** InfinityFree (Apache, PHP 8+, MySQL/MariaDB con InnoDB, límite estricto de *Daily Hits*, sin procedimientos almacenados).
- **Base de datos:** `fluent_pace` (`utf8mb4`, `InnoDB`).
- **Entorno local:** XAMPP (`http://localhost/fluent-pace`), soporte automático de subcarpeta vía `BASE_URL`.
- **Repositorio:** GitHub público (prohibido subir credenciales, `config/database.php` o `config/app.php`).
- **Generación IA Admin (Fase 5):** Híbrida desde el navegador (`localStorage` para API Key gratuita Gemini/Groq + `fetch` directo desde `assets/js/admin.js` + vista previa + guardado en MySQL; nunca en servidor ni BD) con importación JSON manual como respaldo.

## 2. Convenciones de Arquitectura y Código
1. **Separación estricta:**
   - Raíz: Solo `index.php` como script ejecutable.
   - Estilos: `/assets/css/` | Scripts: `/assets/js/` | Vistas y parciales: `/views/`.
2. **Flujo obligatorio en capas:** `Router -> Middleware -> Controller -> Service -> Repository -> PDO (MySQL)`.
   - Prohibido escribir SQL en Controladores, Servicios o Vistas.
   - Prohibido usar Procedimientos Almacenados, Triggers o `ATTR_EMULATE_PREPARES = true`.
3. **Seguridad obligatoria:**
   - SQL: Consultas preparadas PDO en `app/Repositories/`.
   - XSS: Toda salida dinámica en vistas debe pasar por `View::e($value)`.
   - CSRF: Toda petición `POST` o `DELETE` (formulario o `fetch` JSON con header `X-CSRF-Token`) es validada por `CsrfMiddleware`.
   - Contraseñas: `password_hash()` (`PASSWORD_DEFAULT` / Bcrypt) + `session_regenerate_id(true)` en login/logout.
4. **Estilo de código:**
   - Identificadores en inglés descriptivo (`camelCase` métodos/variables, `PascalCase` clases, `snake_case` columnas SQL). Copy de interfaz en español/inglés pedagógico.
   - Comentarios solo para decisiones de negocio o algoritmos no obvios (cero comentarios redundantes línea por línea).
5. **Optimización de Hits:**
   - Ejercicios evaluados 100% en navegador (`assets/js/engine/`).
   - Guardado al backend únicamente al concluir un bloque/lección completa.
   - Consultas a `dictionaryapi.dev` cacheadas en `localStorage`.

## 3. Mapa de Directorios Actual
- `/index.php` — Punto de entrada único (`Bootstrap` + redirección opcional `force_https` + `Router` + manejador global de excepciones).
- `/.htaccess`, `/.gitignore`, `/robots.txt` y `/.github/workflows/deploy.yml` — Reglas Apache (front-controller, bloqueo de carpetas privadas, bloque opcional de redirección HTTPS, compresión `mod_deflate`, caché estática), exclusiones Git, directivas de rastreo y despliegue automático/manual vía FTP con GitHub Actions.
- `/LICENSE` y `/README.md` — Licencia MIT y guía pública de instalación (XAMPP e InfinityFree).
- `/config/` — `app.example.php` (incluye `force_https`), `database.example.php` (contrapartes locales ignoradas en Git), `features.php` (33 *feature flags* versionadas) y `navigation.php`.
- `/routes/` — Rutas modulares (`00_core.php`, `20_review.php`, `21_practice.php`, `22_goals.php`, `30_admin_stats.php`, `31_exams.php`, `32_placement.php`, `40_reference.php`, `41_export.php`, `42_pwa.php`, `43_stories.php`, `50_writing.php`, `51_roleplay.php`).
- `/bin/` — `check.php` (solo CLI, bloqueado por `.htaccess`: lint PHP recursivo, validación de tipos, fixtures, plantillas y migraciones).
- `/cloudflare-worker/` — `worker.js` y `README.md` (puente Cloudflare Worker opcional con respaldo automático Groq → Gemini, verificación HMAC `X-FP-Token` y límite por usuario; bloqueado por `.htaccess`).
- `/database/` — `schema.sql` (`InnoDB`, 12 tablas con `ON DELETE CASCADE`), `migrations/001–009_*.sql` (migraciones aditivas para instalaciones existentes), `fixtures/exercises/*.json` y `seeds/initial_lessons.sql`.
- `/app/Core/` — `Autoloader`, `Database`, `Router`, `Request`, `Response`, `Session`, `Csrf`, `View`, `Feature`, `AiAccess`.
- `/app/Middleware/` — `CsrfMiddleware`, `AuthMiddleware`, `GuestMiddleware`, `AdminMiddleware`.
- `/app/Controllers/` — `HomeController`, `AuthController`, `ProfileController`, `DashboardController`, `LessonController`, `FlashcardController`, `FeedbackController`, `ReviewController`, `PracticeController`, `GoalController`, `ExamController`, `PlacementController`, `ReferenceController`, `ExportController`, `PwaController`, `StoryController`, `WritingController`, `RoleplayController` y `Admin/` (`AdminDashboardController`, `AdminLessonController`, `AdminFeedbackController`, `AdminStatsController`).
- `/app/Services/` — `AuthService`, `ProfileService`, `LessonService`, `ProgressService`, `StreakService`, `FlashcardService`, `FeedbackService`, `AdminAnalyticsService`, `MistakeService`, `PracticeService`, `GoalService`, `AchievementService`, `PlacementService`, más registros autodescubiertos: `Exercises/` (`ExerciseTypeRegistry` + 13 `Types/*Type.php`), `Lessons/` (`LessonTemplateRegistry` + 5 `Templates/*Template.php`), `Completion/` (`CompletionHandlerRegistry` + `Handlers/*Handler.php`), `Widgets/` (`WidgetRegistry` + `*Provider.php`), `Srs/Sm2Scheduler.php`, `Achievements/catalog.php`.
- `/app/Repositories/` — `UserRepository`, `LessonRepository`, `ProgressRepository`, `StreakRepository`, `FlashcardRepository`, `FeedbackRepository`, `AnalyticsRepository`, `MistakeRepository`, `PracticeRepository`, `GoalRepository`, `AchievementRepository`, `ExerciseStatsRepository`.
- `/views/` — `layouts/` (`main`, `admin`), `partials/` (`navbar` con etiqueta `Beta 1.0.1.2`, `footer`, `flash_messages`, `dictionary_drawer`, `widgets/{dashboard,profile}/*`, `lesson_slots/{aside,after_summary}/*`), `home/landing.php`, `auth/`, `learning/` (`dashboard`, `level_lessons`, `lesson`, `flashcards`, `review`, `practice`, `exam`, `placement`, `stories`, `story`, `writing`, `roleplay`), `reference/` (`index`, `tenses`, `irregular_verbs`, `prepositions`, `phrasal_verbs`), `profile/index.php`, `feedback/create.php`, `admin/` (`dashboard`, `lessons_index`, `lessons_import`, `feedback_index`, `stats`), `errors/`.
- `/assets/` — `manifest.webmanifest`, `css/` (`main.css`, `exercises.css`, `admin.css`, `reference.css`, `exercises/*.css`, `widgets/goals.css`) y `js/` (`app.js`, `dictionary.js`, `admin.js`, `ai-client.js`, `sw.js`, `engine/` con `hooks.js`, `lessonRunner.js` y 13 renderizadores, `features/` con `mistakesCollector`, `achievementToast`, `resultsCollector`, `reportExercise`, `dictionaryAddCard`, `lessonNotes`, `irregularVerbs`, `writingTutor`, `roleplay`, `explainAgain`, `pronunciationScore`).

## 4. Esquema de Base de Datos Activo (`InnoDB`, `utf8mb4`)
- `users` (`id`, `display_name`, `email` UNIQUE, `password_hash`, `role`, `current_level`, `last_login_at`, timestamps)
- `user_streaks` (`user_id` PK/FK CASCADE, `current_streak`, `longest_streak`, `last_activity_date`, `freezes_available`, `last_freeze_used_at`, `updated_at`)
- `user_daily_activity` (`id`, `user_id` FK CASCADE, `activity_date`, `lessons_completed`, `exercises_solved`) — UNIQUE(`user_id`, `activity_date`)
- `lessons` (`id`, `slug` UNIQUE, `lesson_kind`, `cefr_level`, `title`, `summary`, `sort_order`, `content_json`, `is_published`, `created_by` FK SET NULL, timestamps)
- `user_lesson_progress` (`id`, `user_id` FK CASCADE, `lesson_id` FK CASCADE, `best_score`, `attempts_count`, `is_completed`, `first_completed_at`, `last_practiced_at`)
- `user_flashcards` (`id`, `user_id` FK CASCADE, `word`, `translation_hint`, `cefr_level`, `status`, `review_count`, `last_reviewed_at`, `ease_factor`, `interval_days`, `next_review_at`)
- `feedback_messages` (`id`, `user_id` FK CASCADE, `category`, `subject`, `message`, `lesson_reference`, `exercise_key`, `status`, `created_at`, `resolved_at`)
- `ai_generation_cache` (`id`, `prompt_hash` UNIQUE, `cefr_level`, `topic`, `generated_json`, `created_at`)
- `user_exercise_mistakes` (`id`, `user_id` FK CASCADE, `lesson_id` FK CASCADE, `exercise_key`, `exercise_type`, `wrong_count`, `last_wrong_at`, `resolved_at`) — UNIQUE(`user_id`, `lesson_id`, `exercise_key`)
- `user_goals` (`user_id` PK/FK CASCADE, `daily_lessons_goal`, `daily_exercises_goal`, `updated_at`)
- `user_achievements` (`id`, `user_id` FK CASCADE, `achievement_key`, `unlocked_at`) — UNIQUE(`user_id`, `achievement_key`)
- `exercise_stats` (`id`, `lesson_id` FK CASCADE, `exercise_key`, `exercise_type`, `attempts`, `wrong`, `updated_at`) — UNIQUE(`lesson_id`, `exercise_key`)

## 5. Rutas Web y Endpoints API Activos
*(Se irán marcando como `[ACTIVO]` conforme avance la implementación)*
- `[ACTIVO]` `GET /` — Landing page (`HomeController::index`)
- `[ACTIVO]` `GET /login`, `POST /login`, `GET /register`, `POST /register`, `POST /logout` (`AuthController`)
- `[ACTIVO]` `GET /dashboard` — Mapa de aprendizaje (vista previa de hasta 3 clases por bloque) y racha actual (`DashboardController::index`)
- `[ACTIVO]` `GET /levels/{level}` — Lista general paginada (20 clases por página) de un bloque CEFR (`DashboardController::showLevel`)
- `[ACTIVO]` `GET /lessons/{slug}` — Teoría y motor interactivo de ejercicios (`LessonController::show`)
- `[ACTIVO]` `POST /api/lessons/{id}/complete` — Guarda progreso del bloque, actualiza racha y sincroniza flashcards (`LessonController::complete`)
- `[ACTIVO]` `GET /flashcards`, `POST /api/flashcards/sync` — Repaso de vocabulario en lote (`FlashcardController`)
- `[ACTIVO]` `GET /profile`, `POST /profile/update`, `POST /profile/password`, `POST /profile/delete` — Perfil y borrado permanente (`ON DELETE CASCADE`) (`ProfileController`)
- `[ACTIVO]` `GET /feedback`, `POST /feedback` — Buzón de feedback estudiantil (`FeedbackController`)
- `[ACTIVO]` `GET /admin`, `GET /admin/lessons`, `GET/POST /admin/lessons/import`, `POST /admin/lessons/cache-check`, `POST /admin/lessons/{id}/toggle`, `POST /admin/lessons/{id}/delete`, `GET /admin/feedback`, `POST /admin/feedback/{id}/status`, `GET /admin/stats`, `GET /admin/users`, `POST /admin/users/{id}/ai-toggle` (`Admin\*Controller`)
- `[ACTIVO]` `GET /review`, `POST /api/review/complete` (`ReviewController`)
- `[ACTIVO]` `GET /practice`, `GET /practice/{level}`, `POST /api/practice/complete` (`PracticeController`)
- `[ACTIVO]` `POST /goals` (`GoalController`)
- `[ACTIVO]` `GET /levels/{level}/checkpoint`, `POST /api/exams/{id}/complete` (`ExamController`)
- `[ACTIVO]` `GET /placement`, `POST /api/placement/complete` (`PlacementController`)
- `[ACTIVO]` `GET /reference`, `GET /reference/{topic}` (`ReferenceController`)
- `[ACTIVO]` `GET /flashcards/export.csv`, `GET /flashcards/export.txt` (`ExportController`)
- `[ACTIVO]` `GET /sw.js`, `GET /manifest.webmanifest` (`PwaController`)
- `[ACTIVO]` `GET /stories`, `GET /stories/{slug}` (`StoryController`)
- `[ACTIVO]` `GET /writing` (`WritingController`), `GET /roleplay` (`RoleplayController`)

## 6. Estado de Fases de Desarrollo
- [x] **Fase 1:** Fundación, Core MVC/Capas, Seguridad y Base de Datos.
- [x] **Fase 2:** Autenticación Segura, Perfil de Usuario y Eliminación de Cuenta.
- [x] **Fase 3:** Catálogo CEFR, Semillas JSON y Motor de Ejercicios JS (Core + Flashcards).
- [x] **Fase 4:** Audio/Voz (Web Speech API), Free Dictionary API y Sistema de Rachas.
- [x] **Fase 5:** Feedback Estudiantil, Panel de Administración, Analíticas e Importador JSON/IA Frontend.
- [x] **Fase 6:** Endurecimiento de Seguridad, Optimización InfinityFree y Documentación Pública.

## 7. Registro de Cambios Recientes (Changelog Técnico)
- `Fase 1` — Implementados `.gitignore`, `.htaccess`, `LICENSE`, plantillas `config/*.example.php`, esquema `database/schema.sql` (`InnoDB`), micro-core PHP (`Autoloader`, `Database`, `Router`, `Request`, `Response`, `Session`, `Csrf`, `View`), `CsrfMiddleware`, `HomeController`, diseño *Mobile-First* (`main.css`, `app.js`) y vistas base (`landing`, `403`, `404`).
- `Fase 2` — Implementados `AuthMiddleware`, `GuestMiddleware`, `UserRepository`, `AuthService`, `ProfileService`, `AuthController`, `ProfileController`, vistas `auth/login`, `auth/register`, `profile/index` (con estadísticas, cambio de contraseña y eliminación permanente en cascada) y rutas activas en `index.php`.
- `Fase 3` — Implementados `LessonRepository`, `ProgressRepository`, `LessonService`, `ProgressService`, `DashboardController`, `LessonController`, semilla `database/seeds/initial_lessons.sql` (8 lecciones A1–B2), vistas `learning/dashboard` y `learning/lesson`, estilos `exercises.css` y motor JS (`lessonRunner`, `multipleChoice`, `fillBlanks`, `sentenceBuilder`, `flashcards`).
- `Fase 4` — Implementados `StreakRepository`, `StreakService`, `FlashcardRepository`, `FlashcardService`, `FlashcardController`, `views/learning/flashcards.php`, `views/partials/dictionary_drawer.php`, `assets/js/dictionary.js` (Free Dictionary API + caché `localStorage`), `assets/js/engine/speechPractice.js` (Web Speech API) e integración en `ProgressService`, `LessonController`, `navbar` y `lessonRunner`.
- `Fase 5` — Implementados `AdminMiddleware`, `FeedbackRepository`, `FeedbackService`, `FeedbackController`, `AnalyticsRepository`, `AdminAnalyticsService`, `AdminDashboardController`, `AdminFeedbackController`, `AdminLessonController`, `layouts/admin.php`, `admin.css`, `assets/js/admin.js` (generador IA desde navegador con `localStorage` para Gemini/Groq + caché `ai_generation_cache` + importador JSON manual) y vistas de feedback y administración.
- `Fase 6` — Endurecimiento en `.htaccess` (bloqueo `/views/`, `mod_deflate`, `Cache-Control`, `Permissions-Policy`), manejador global de excepciones + `views/errors/500.php` en `index.php`, auditoría integral CSRF/XSS/SQL/secretos y documentación pública completa en `README.md`.
- `Actualización IA Admin` — `View::asset()` con cache-busting `?v=<filemtime>`, generación automática por nivel con validación de títulos duplicados, modelo Gemini actualizado a `gemini-3.8-flash` y carga dinámica de modelos de Groq (`GET https://api.groq.com/openai/v1/models`, filtrando audio/transcripción, con respaldo por defecto `openai/gpt-oss-120b`).
- `Mejora Voz y Pronunciación` — Nuevo helper compartido `window.FluentPace.speech` en `assets/js/app.js` que prioriza voces femeninas naturales/neurales en inglés (`Aria`, `Jenny`, `Ava`, `Google US English`, `Samantha`, `Zira`, etc.) con suscripción a `voiceschanged` y persistencia en `localStorage` (`fp_tts_voice_v1`), integrado en `speechPractice.js` (con selector de voz) y `dictionary.js`. En `assets/js/engine/speechPractice.js` se corrigió el reconocimiento de voz: calentamiento previo del micrófono vía `getUserMedia`, cancelación de TTS antes de escuchar, `continuous` + `interimResults` con transcripción en vivo, normalización de contracciones en inglés, mensajes específicos por tipo de error y limpieza automática de audio/micrófono al cambiar de ejercicio en `lessonRunner.js`.
- `Lecciones Nuevas de 10 Ejercicios` — `LessonService::REQUIRED_EXERCISES_COUNT = 10` valida que toda lección nueva importada o generada tenga exactamente 10 ejercicios e ignora entradas de `ai_generation_cache` con menos/más de 10 ejercicios. En `assets/js/admin.js` y `views/admin/lessons_import.php` se actualizaron el prompt IA, la plantilla de ejemplo (`SAMPLE_LESSON`), la vista previa y el estado de generación para 10 ejercicios (2 por cada tipo). Sin cambios de esquema SQL (`content_json` es `LONGTEXT`).
- `Vista General por Bloque CEFR y Paginación (20/pág)` — En `/dashboard` (`LessonService::DASHBOARD_PREVIEW_LIMIT = 3`) cada bloque CEFR muestra máximo 3 clases de vista previa y enlaza a la nueva vista dedicada `GET /levels/{level}` (`DashboardController::showLevel`, `views/learning/level_lessons.php`), respaldada por consultas paginadas SQL (`LIMIT`/`OFFSET`) en `LessonRepository::findPublishedByLevelPaginated()` y `getLevelProgressStats()` con 20 clases por página (`LessonService::LEVEL_LESSONS_PER_PAGE = 20`). Estilos añadidos en `assets/css/main.css` (`.fp-lesson-list`, `.fp-lesson-row`, `.fp-level-more`, `.fp-pagination`).

- `Rediseño Interactivo y Simplificación Visual (Estudiantes)` — Se redujo la sobrecarga de tarjetas de texto y se hicieron interactivas las vistas estudiantiles sin aumentar hits al servidor:
  - `HomeController` + `views/home/landing.php`: Hero dividido con mini-prueba interactiva en vivo (`data-landing-demo`, 3 retos con explicación instantánea y audio TTS), flujo visual horizontal de 3 pasos y explorador CEFR con pestañas interactivas (`A1`–`B2`), chips de temas y ejemplos con botón de escucha (`data-speak-text`).
  - `views/learning/dashboard.php`: Banner de foco con recomendación automática de "Tu siguiente clase", barra de herramientas rápidas, tarjetas clicables de acceso directo por nivel CEFR (`GET /levels/{level}`) con barra de progreso y vista previa del nivel actual en filas clicables (`.fp-path-item`).
  - `views/learning/level_lessons.php`: Filas clicables con estado visual + filtro rápido cliente por estado (`Todas`/`Pendientes`/`Completadas`) y buscador instantáneo (`data-lesson-filter-root`).
  - `views/learning/lesson.php` + `assets/js/engine/lessonRunner.js`: Indicador visual de 3 etapas (`Teoría breve` → `Práctica` → `Resultado`) y teoría organizada en pestañas (`Reglas clave`, `Ejemplos con audio`, `Vocabulario`) con reproducción TTS directa en cada ejemplo.
  - `views/learning/flashcards.php` + `views/partials/navbar.php`: Métricas compactas en línea, secciones secundarias colapsables (`<details>`) para mantener el foco en el repaso y resaltado de ruta activa (`.is-active`) en la barra de navegación.
  - `assets/css/main.css`, `assets/css/exercises.css` y `assets/js/app.js`: Nuevos estilos responsivos y controladores `initTabGroups`, `initSpeakButtons`, `initLandingDemo` e `initLessonFilter`.
  - Modo oscuro existente de `main` integrado en `develop` (`views/layouts/main.php`, `views/layouts/admin.php`, `views/partials/navbar.php`, `assets/js/app.js`, `assets/css/main.css`, `assets/css/exercises.css` y `assets/css/admin.css`), incluyendo compatibilidad oscura para los nuevos componentes interactivos.
- `Beta 1.0.1.2 — Expansión Integral de Funciones de Estudio (Fases 0–6)` — Arquitectura extensible por registros autodescubiertos (`ExerciseTypeRegistry`, `LessonTemplateRegistry`, `CompletionHandlerRegistry`, `WidgetRegistry`), rutas modulares (`routes/*.php`), *feature flags* (`config/features.php`), `bin/check.php` y migraciones `001–008` consolidadas en `database/schema.sql`. Se agregaron 8 nuevos tipos de ejercicio (`dictation`, `error_spotting`, `matching_pairs`, `dialogue_order`, `reading_comprehension`, `sentence_transform`, `listen_choose`, `minimal_pairs`), 4 plantillas nuevas (`mixed_extended`, `reading`, `listening_pronunciation`, `exam`) y `lesson_kind` (`lesson`, `checkpoint`, `placement`, `story`); repetición espaciada SM-2, repaso de errores (`/review`), práctica mixta (`/practice`), meta diaria + calendario, logros, protector de racha, examen de bloque, prueba de nivel, estadísticas por ejercicio (`/admin/stats`), reporte de ejercicios, referencias gramaticales (`/reference`), añadir al mazo desde diccionario, notas locales, exportación CSV/Anki, PWA offline, historias graduadas (`/stories`), palabra del día y puntaje de pronunciación (Levenshtein). Etiqueta visible `Beta 1.0.1.2` en barra superior.
- `Puente IA Cloudflare Worker y Control por Usuario` — Se añadió `cloudflare-worker/worker.js` + `cloudflare-worker/README.md` (respaldo automático Groq → Gemini, verificación de origen y token HMAC `X-FP-Token`, límite diario/minuto por usuario), migración `009_users_ai_access.sql` (`users.ai_access_enabled`), `App\Core\AiAccess`, panel `/admin/users` (`AdminUserController`, `routes/33_admin_users.php`, `views/admin/users_index.php`) para activar/desactivar herramientas IA por alumno al instante, e integración automática en `views/layouts/main.php`, `views/partials/navbar.php`, `WritingController`, `RoleplayController`, `LessonController` y `assets/js/ai-client.js` (con reintento automático en HTTP 429). `student_ai` queda en `false` para que el alumno no vea formularios de API keys.
