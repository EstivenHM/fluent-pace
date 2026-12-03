# Fluent Pace

**Fluent Pace** es una aplicación web gratuita para el autoaprendizaje de inglés dirigida a personas hispanohablantes, diseñada para aprender de forma clara, práctica y completamente a tu propio ritmo.

---

## ¿Cuál es su propósito?

Aprender un idioma no debería sentirse como una carrera contra el reloj. Muchas aplicaciones actuales generan estrés mediante cronómetros, penalizaciones o dinámicas apresuradas que dificultan la comprensión real.

El propósito de **Fluent Pace** es ofrecer un espacio accesible, tranquilo y efectivo donde puedas:

- **Entender antes de practicar**, con explicaciones breves y directas en español.
- **Avanzar sin presión**, sin límites de tiempo ni penalizaciones por equivocarte.
- **Construir un hábito constante**, fomentando el aprendizaje diario de manera natural y sostenible.
- **Estudiar desde cualquier lugar**, gracias a una experiencia cómoda tanto en teléfono móvil como en computadora.

---

## ¿Para qué sirve?

Fluent Pace te acompaña desde los fundamentos del inglés hasta un nivel intermedio alto (**niveles A1 a B2 del Marco Común Europeo**), combinando teoría clara con práctica variada en cada lección:

- **Explicaciones claras en español:** Cada lección introduce los puntos clave, ejemplos bilingües y vocabulario esencial antes de pasar a los ejercicios.
- **Práctica interactiva sin cronómetros:**
  - **Opción múltiple:** Responde y recibe explicaciones inmediatas sobre por qué una opción es correcta o incorrecta.
  - **Completar espacios:** Refuerza la gramática y el vocabulario escribiendo las respuestas con ayuda de pistas opcionales.
  - **Constructor de oraciones:** Ordena bloques de palabras para formar frases correctamente de manera intuitiva.
  - **Tarjetas de vocabulario (Flashcards):** Repasa palabras nuevas y clasifícalas según las domines o necesites volver a practicarlas.
  - **Escucha y pronunciación:** Escucha frases a velocidad normal o lenta y practica tu pronunciación a tu ritmo.
- **Diccionario instantáneo:** Consulta definiciones, pronunciación y ejemplos de uso mientras estudias sin salir de la plataforma.
- **Seguimiento de progreso y rachas diarias:** Visualiza tu avance por niveles y mantén la motivación registrando tus días consecutivos de práctica.
- **Privacidad y control de tu cuenta:** Gestiona tu perfil con tranquilidad y mantén el control total sobre tu información personal.

---

## ¿Para quién está pensada?

- Personas que quieren empezar a aprender inglés desde cero con explicaciones fáciles de entender en español.
- Estudiantes autodidactas que buscan reforzar su gramática, vocabulario, comprensión auditiva y pronunciación.
- Quienes prefieren un método de estudio sereno, práctico y enfocado en comprender realmente el idioma.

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
   - `database/schema.sql` (estructura completa de las 12 tablas `InnoDB`).
   - `database/seeds/initial_lessons.sql` (8 lecciones iniciales de A1 a B2).
   - *(Si actualizas una base de datos existente anterior a Beta 1.0.1.2, importa en orden los archivos `database/migrations/001_*.sql` hasta `009_*.sql` en phpMyAdmin.)*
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
