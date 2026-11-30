# Fluent Pace

Plataforma web gratuita, ligera y *Mobile-First* para el autoaprendizaje de inglés (**CEFR A1–B2**) con explicaciones breves en español y práctica interactiva sin cronómetros estresantes.

Diseñada con arquitectura limpia en capas sobre **PHP 8+ y MySQL (`InnoDB`)**, optimizada para el plan gratuito de **InfinityFree** y lista para ejecutarse en **XAMPP** local.

---

## Características Principales

- **Explicación clara antes de practicar:** Cada lección presenta reglas clave, ejemplos bilingües y vocabulario antes de iniciar los ejercicios.
- **Motor interactivo sin límite de tiempo (5 modos):**
  1. **Opción múltiple** con explicación inmediata del **porqué** cada respuesta es correcta o incorrecta.
  2. **Completar espacios (*Fill in the blanks*)** con pista opcional y normalización de contracciones (`don't` / `do not`, `I'm` / `I am`).
  3. **Constructor de oraciones (*Sentence Builder*)** táctil por bloques, pensado para móvil.
  4. **Flashcards de vocabulario** con clasificación (*Dominada* / *Repasar luego*) y mazo dedicado (`/flashcards`).
  5. **Listening y Speaking** con la **Web Speech API** del navegador (`speechSynthesis` a velocidad normal `1.0x` y lenta `0.7x`, y `SpeechRecognition` con alternativa no bloqueante).
- **Diccionario instantáneo gratuito:** Integración con **Free Dictionary API** (`dictionaryapi.dev`) y caché de 7 días en `localStorage` para mostrar fonética IPA, audio y ejemplos.
- **Sistema de rachas diarias:** Contabiliza días consecutivos de práctica sin presión temporal.
- **Perfiles seguros y control total de datos:** Hash con `password_hash()`, regeneración de sesión, y eliminación permanente de cuenta verificada con contraseña y borrado en cascada (`ON DELETE CASCADE`).
- **Panel de Administración (`/admin`):**
  - Analíticas: usuarios totales, nuevos (7d), activos (7d/30d), promedio/récord de rachas, tasa de finalización por nivel y lecciones más practicadas.
  - Buzón de feedback estudiantil con filtros y cambio de estado.
  - Importador JSON con vista previa + **Generador IA híbrido desde el navegador** (Google Gemini API o Groq) usando la API Key gratuita del administrador almacenada únicamente en `localStorage` (evitando bloqueos de `cURL` saliente en InfinityFree).

---

## Arquitectura y Seguridad

- **Flujo obligatorio en capas:** `Router -> Middleware -> Controller -> Service -> Repository -> PDO (MySQL)`.
- **Cero SQL fuera de `/app/Repositories/`:** Todas las consultas usan *Prepared Statements* PDO con `ATTR_EMULATE_PREPARES => false` (sin procedimientos almacenados ni *triggers*).
- **Protección XSS y CSRF:** Escape sistemático con `View::e()` en vistas, construcción segura de DOM en JS (`textContent`) y validación `CsrfMiddleware` en toda petición `POST`/`DELETE`.
- **Ahorro de *Daily Hits* (InfinityFree):** Validación de ejercicios 100% en navegador, 1 sola petición `POST` al terminar una lección, cero dependencias CDN externas y caché estática/compresión en `.htaccess`.
- **Memoria viva para IA:** Consulta [AI_CONTEXT.md](AI_CONTEXT.md) para ver el mapa completo de archivos, esquema SQL y endpoints.

---

## Requisitos

- PHP **8.0+** con extensión `pdo_mysql` y `mbstring`.
- MySQL **5.7+** o MariaDB **10.3+** con soporte `InnoDB` y `utf8mb4`.
- Servidor Apache con `mod_rewrite` habilitado (`.htaccess`).

---

## Instalación Local (XAMPP)

1. Clona o copia este repositorio dentro de `htdocs/fluent-pace`.
2. Inicia **Apache** y **MySQL** en el panel de control de XAMPP.
3. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`) y crea la base de datos:
   ```sql
   CREATE DATABASE fluent_pace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Selecciona `fluent_pace` e importa:
   - `database/schema.sql` (estructura de las 8 tablas `InnoDB`).
   - `database/seeds/initial_lessons.sql` (8 lecciones iniciales de A1 a B2).
5. Crea tus archivos de configuración local copiando las plantillas (ignorados en Git):
   - `config/app.example.php` → `config/app.php`
   - `config/database.example.php` → `config/database.php` (ajusta usuario/contraseña si tu MySQL local los requiere).
6. Visita `http://localhost/fluent-pace/` en tu navegador.

---

## Despliegue en InfinityFree

1. En el **VistaPanel** de InfinityFree, crea una base de datos MySQL (anota el host, nombre de BD, usuario y contraseña).
2. Abre **phpMyAdmin** desde VistaPanel sobre esa base de datos e importa `database/schema.sql` y luego `database/seeds/initial_lessons.sql`.
3. Copia localmente `config/app.example.php` a `config/app.php` y configura para producción:
   ```php
   'env' => 'production',
   'debug' => false,
   ```
4. Copia `config/database.example.php` a `config/database.php` con las credenciales de VistaPanel.
5. Sube todo el contenido del proyecto a la carpeta `htdocs/` de tu dominio mediante FTP (FileZilla o administrador de archivos).
   - *Nota:* El enrutador y `.htaccess` detectan automáticamente si el proyecto corre en la raíz (`/`) o en una subcarpeta (`/fluent-pace`).

---

## Crear tu Primer Administrador

1. Registra un usuario normalmente desde `/register`.
2. En phpMyAdmin, ejecuta sobre tu base de datos:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'tu-correo@ejemplo.com';
   ```
3. Entra a `/admin` para ver analíticas, gestionar el buzón de feedback o importar/generar nuevas lecciones.

---

## Formato JSON para Contribuir Lecciones

Puedes añadir lecciones desde `/admin/lessons/import` o mediante semillas SQL siguiendo esta estructura en `content_json`:

```json
{
  "theory": {
    "intro": "Explicación breve y clara en español...",
    "key_rules": ["Regla 1...", "Regla 2..."],
    "examples": [{"en": "I work every day.", "es": "Trabajo todos los días."}],
    "vocabulary": ["schedule", "commute"]
  },
  "exercises": [
    {
      "type": "multiple_choice",
      "prompt": "Pregunta...",
      "options": ["Opción A", "Opción B"],
      "answer": 0,
      "explanation": "Explicación clara de por qué la opción elegida es correcta o incorrecta."
    },
    {
      "type": "fill_blanks",
      "sentence": "She ___ to work by bus.",
      "accepted_answers": ["goes"],
      "hint": "go en 3ra persona"
    },
    {
      "type": "sentence_builder",
      "translation": "Ellos no trabajan los domingos.",
      "tokens": ["They", "do", "not", "work", "on", "Sundays."]
    },
    {
      "type": "flashcard",
      "word": "commute",
      "meaning": "Trayecto diario al trabajo",
      "example": "My morning commute takes 20 minutes."
    },
    {
      "type": "listening_speaking",
      "mode": "both",
      "phrase": "Could you repeat that slowly, please?",
      "translation": "¿Podrías repetir eso despacio, por favor?"
    }
  ]
}
```

---

## Licencia

Distribuido bajo la licencia **MIT**. Consulta [LICENSE](LICENSE) para más detalles.
