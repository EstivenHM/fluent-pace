# Migraciones de Base de Datos — Fluent Pace

Este directorio contiene migraciones incrementales de esquema SQL diseñadas para ejecutarse manualmente desde **phpMyAdmin** (compatible con XAMPP y InfinityFree, donde no existe CLI).

## Convención de nombres

```text
NNN_descripcion.sql
```

- `NNN`: prefijo numérico de 3 dígitos con ceros a la izquierda (`001`, `002`, …).
- `descripcion`: identificador en minúsculas con guiones bajos (`snake_case`).
- `php bin/check.php` verifica el formato de nombres y detecta prefijos duplicados.

## Reglas obligatorias

1. **Motor y charset:** únicamente `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.
2. **Claves foráneas:** usar `ON DELETE CASCADE` hacia `users` (y hacia `lessons` cuando aplique) para mantener la eliminación completa de cuentas.
3. **Sin triggers ni procedimientos almacenados:** incompatibles con el plan gratuito de InfinityFree.
4. **Migraciones aditivas:** nunca usar `DROP TABLE`, `DROP COLUMN` ni `TRUNCATE`. Toda nueva columna debe tener un valor `DEFAULT` o aceptar `NULL` para preservar compatibilidad con datos existentes.
5. **Consolidación:** al cerrar la Fase 6 (T60), las migraciones se consolidan en `database/schema.sql`, manteniendo estos archivos para instalaciones existentes.

## Números reservados

| Nº | Tarea | Cambio |
|---|---|---|
| `001` | T02 | `lessons.lesson_kind ENUM('lesson','checkpoint','placement','story') NOT NULL DEFAULT 'lesson'` + índice `(lesson_kind, cefr_level, is_published, sort_order)` |
| `002` | T21 | `user_flashcards`: `ease_factor DECIMAL(4,2) DEFAULT 2.50`, `interval_days SMALLINT DEFAULT 0`, `next_review_at DATE NULL`, índice `(user_id, next_review_at)` |
| `003` | T22 | Nueva tabla `user_exercise_mistakes` (`user_id` FK CASCADE, `lesson_id` FK CASCADE, `exercise_key CHAR(16)`, `exercise_type`, `wrong_count`, `last_wrong_at`, `resolved_at`) UNIQUE(`user_id`, `lesson_id`, `exercise_key`) |
| `004` | T24 | Nueva tabla `user_goals` (`user_id` PK/FK CASCADE, `daily_lessons_goal`, `daily_exercises_goal`, `updated_at`) |
| `005` | T25 | Nueva tabla `user_achievements` (`user_id` FK CASCADE, `achievement_key`, `unlocked_at`) UNIQUE(`user_id`, `achievement_key`) |
| `006` | T26 | `user_streaks`: `freezes_available TINYINT DEFAULT 1`, `last_freeze_used_at DATE NULL` |
| `007` | T32 | Nueva tabla `exercise_stats` (`lesson_id` FK CASCADE, `exercise_key`, `attempts`, `wrong`) UNIQUE(`lesson_id`, `exercise_key`) |
| `008` | T35 | `feedback_messages.exercise_key CHAR(16) NULL` |
| `009`–`019` | Reservadas | Solicitar número al integrador antes de usarlas |
