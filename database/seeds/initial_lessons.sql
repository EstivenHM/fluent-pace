-- Fluent Pace - Initial Seed Lessons (CEFR A1 - B2)
-- Run after importing database/schema.sql.

SET NAMES utf8mb4;

INSERT INTO `lessons` (`slug`, `cefr_level`, `title`, `summary`, `sort_order`, `content_json`, `is_published`) VALUES
(
    'a1-verb-to-be-introductions',
    'A1',
    'Verbo To Be y Presentaciones',
    'Aprende a presentarte, decir tu profesión y hablar de estados básicos usando am, is y are.',
    1,
    '{
      "theory": {
        "intro": "El verbo to be significa ser o estar. En presente cambia según el sujeto: am con I, is con he/she/it, y are con you/we/they.",
        "key_rules": [
          "Usa am únicamente con I (I am / I''m).",
          "Usa is para singular en tercera persona: he, she, it.",
          "Usa are para you, we y they (tanto singular formal como plural).",
          "Para negar, agrega not después del verbo: is not (isn''t), are not (aren''t)."
        ],
        "examples": [
          {"en": "I am a student from Mexico.", "es": "Soy estudiante de México."},
          {"en": "She is very friendly.", "es": "Ella es muy amable."},
          {"en": "We are not ready yet.", "es": "Todavía no estamos listos."}
        ],
        "vocabulary": ["student", "friendly", "teacher", "ready"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Elige la forma correcta: Maria ___ an engineer.",
          "options": ["am", "is", "are"],
          "answer": 1,
          "explanation": "Con sujetos en tercera persona singular como Maria (she), el verbo to be en presente es is."
        },
        {
          "type": "fill_blanks",
          "sentence": "They ___ very happy today.",
          "accepted_answers": ["are", "''re"],
          "hint": "to be con they"
        },
        {
          "type": "sentence_builder",
          "translation": "Yo no soy profesor.",
          "tokens": ["I", "am", "not", "a", "teacher."]
        },
        {
          "type": "flashcard",
          "word": "friendly",
          "meaning": "Amable, simpático/a",
          "example": "Our new neighbor is very friendly."
        },
        {
          "type": "multiple_choice",
          "prompt": "¿Cuál oración es correcta para preguntar la nacionalidad?",
          "options": ["Are you from Spain?", "Is you from Spain?", "You are from Spain?"],
          "answer": 0,
          "explanation": "En preguntas con to be, el verbo va antes del sujeto y con you siempre usamos are."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "Hello, nice to meet you.",
          "translation": "Hola, mucho gusto en conocerte."
        }
      ]
    }',
    1
),
(
    'a1-present-simple-daily-routines',
    'A1',
    'Present Simple y Rutinas Diarias',
    'Describe hábitos y actividades cotidianas con verbos regulares y auxiliares do/does.',
    2,
    '{
      "theory": {
        "intro": "El Present Simple se usa para hábitos, rutinas y hechos permanentes. Solo cambia el verbo en tercera persona singular (he, she, it) agregando -s o -es.",
        "key_rules": [
          "Con I, you, we, they el verbo mantiene su forma base: I work, we study.",
          "Con he, she, it agrega -s o -es: she works, he goes.",
          "En negaciones y preguntas usa don''t / doesn''t + verbo en forma base (sin -s)."
        ],
        "examples": [
          {"en": "I drink coffee every morning.", "es": "Tomo café todas las mañanas."},
          {"en": "He goes to work by bus.", "es": "Él va al trabajo en autobús."},
          {"en": "She does not like Mondays.", "es": "A ella no le gustan los lunes."}
        ],
        "vocabulary": ["routine", "commute", "morning", "breakfast"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Completa la rutina: Carlos ___ at 7:00 AM.",
          "options": ["wake up", "wakes up", "waking up"],
          "answer": 1,
          "explanation": "Carlos equivale a he (tercera persona singular), por lo que el verbo lleva -s: wakes up."
        },
        {
          "type": "fill_blanks",
          "sentence": "She ___ to work by train.",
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
          "meaning": "Trayecto diario de casa al trabajo",
          "example": "My morning commute takes twenty minutes."
        },
        {
          "type": "fill_blanks",
          "sentence": "He ___ eat meat.",
          "accepted_answers": ["doesn''t", "does not"],
          "hint": "negación con he"
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "I usually have breakfast at eight.",
          "translation": "Normalmente desayuno a las ocho."
        }
      ]
    }',
    1
),
(
    'a2-past-simple-everyday-stories',
    'A2',
    'Past Simple para Contar Experiencias',
    'Habla de acciones terminadas en el pasado usando verbos regulares, irregulares y did.',
    1,
    '{
      "theory": {
        "intro": "Usamos el Past Simple para acciones que empezaron y terminaron en un momento definido del pasado (yesterday, last week, in 2022).",
        "key_rules": [
          "Los verbos regulares añaden -ed: walked, visited, studied.",
          "Los verbos irregulares cambian su forma en afirmativo: go -> went, see -> saw.",
          "Para negar o preguntar usa didn''t / did + verbo en forma base."
        ],
        "examples": [
          {"en": "We visited a museum yesterday.", "es": "Visitamos un museo ayer."},
          {"en": "I went to bed early last night.", "es": "Me acosté temprano anoche."},
          {"en": "Did you enjoy the movie?", "es": "¿Disfrutaste la película?"}
        ],
        "vocabulary": ["yesterday", "trip", "arrive", "forget"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Elige la forma correcta: Last weekend we ___ to the beach.",
          "options": ["go", "went", "gone"],
          "answer": 1,
          "explanation": "Go es un verbo irregular y su pasado simple afirmativo es went."
        },
        {
          "type": "fill_blanks",
          "sentence": "She ___ call me yesterday.",
          "accepted_answers": ["didn''t", "did not"],
          "hint": "negación en pasado"
        },
        {
          "type": "sentence_builder",
          "translation": "¿A qué hora llegaste?",
          "tokens": ["What", "time", "did", "you", "arrive?"]
        },
        {
          "type": "flashcard",
          "word": "forget",
          "meaning": "Olvidar (pasado: forgot)",
          "example": "I forgot my umbrella at the office."
        },
        {
          "type": "multiple_choice",
          "prompt": "¿Cuál pregunta en pasado está bien construida?",
          "options": ["Did he bought the tickets?", "Did he buy the tickets?", "Bought he the tickets?"],
          "answer": 1,
          "explanation": "Cuando ya usamos el auxiliar did, el verbo principal vuelve a su forma base (buy)."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "We had a great time last weekend.",
          "translation": "La pasamos muy bien el fin de semana pasado."
        }
      ]
    }',
    1
),
(
    'a2-comparatives-and-superlatives',
    'A2',
    'Comparativos y Superlativos',
    'Compara lugares, objetos y personas con fluidez usando -er, more, the -est y the most.',
    2,
    '{
      "theory": {
        "intro": "Los comparativos contrastan dos elementos (X is faster than Y), mientras que los superlativos destacan el grado máximo dentro de un grupo (the fastest).",
        "key_rules": [
          "Adjetivos cortos (1 sílaba): agrega -er / the -est (tall -> taller -> the tallest).",
          "Adjetivos largos (2+ sílabas): usa more ... than / the most ... (more useful, the most useful).",
          "Irregulares clave: good -> better -> the best; bad -> worse -> the worst."
        ],
        "examples": [
          {"en": "This train is faster than the bus.", "es": "Este tren es más rápido que el autobús."},
          {"en": "Learning step by step is more effective.", "es": "Aprender paso a paso es más efectivo."},
          {"en": "That was the best meal of the trip.", "es": "Esa fue la mejor comida del viaje."}
        ],
        "vocabulary": ["quiet", "crowded", "convenient", "affordable"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Completa la comparación: My new apartment is ___ than the old one.",
          "options": ["more quiet", "quieter", "quietest"],
          "answer": 1,
          "explanation": "Quiet suele formar el comparativo con -er: quieter than."
        },
        {
          "type": "fill_blanks",
          "sentence": "This is the ___ book I have ever read.",
          "accepted_answers": ["best"],
          "hint": "superlativo de good"
        },
        {
          "type": "sentence_builder",
          "translation": "Esta calle es más tranquila por la noche.",
          "tokens": ["This", "street", "is", "quieter", "at", "night."]
        },
        {
          "type": "flashcard",
          "word": "affordable",
          "meaning": "Accesible en precio, económico",
          "example": "Public transport here is very affordable."
        },
        {
          "type": "multiple_choice",
          "prompt": "Elige la forma correcta para comparar un adjetivo largo:",
          "options": ["This route is more convenient than the highway.", "This route is convenienter than the highway.", "This route is most convenient than the highway."],
          "answer": 0,
          "explanation": "Convenient tiene varias sílabas, por lo que forma el comparativo con more + adjetivo + than."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "Traveling by train is more comfortable than driving.",
          "translation": "Viajar en tren es más cómodo que conducir."
        }
      ]
    }',
    1
),
(
    'b1-present-perfect-experiences',
    'B1',
    'Present Perfect: Experiencias y Logros',
    'Conecta el pasado con el presente usando have/has + participio, yet, already y ever.',
    1,
    '{
      "theory": {
        "intro": "El Present Perfect (have/has + participio pasado) expresa experiencias de vida sin fecha exacta o acciones pasadas con impacto actual.",
        "key_rules": [
          "Usa have con I/you/we/they y has con he/she/it.",
          "Usa ever en preguntas sobre experiencias (Have you ever...?) y never para negar sin not.",
          "Already indica que algo ya ocurrió; yet se usa al final de negaciones y preguntas."
        ],
        "examples": [
          {"en": "I have visited London twice.", "es": "He visitado Londres dos veces."},
          {"en": "Have you ever tried sushi?", "es": "¿Has probado alguna vez el sushi?"},
          {"en": "She has not finished her report yet.", "es": "Ella aún no ha terminado su informe."}
        ],
        "vocabulary": ["already", "recently", "achieve", "experience"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Elige la opción correcta: Have you ___ worked in another country?",
          "options": ["ever", "yet", "yesterday"],
          "answer": 0,
          "explanation": "Ever significa alguna vez y se coloca entre el sujeto y el participio en preguntas de experiencia."
        },
        {
          "type": "fill_blanks",
          "sentence": "She ___ lived in Canada since 2021.",
          "accepted_answers": ["has", "''s"],
          "hint": "auxiliar con she"
        },
        {
          "type": "sentence_builder",
          "translation": "Todavía no hemos visto esa película.",
          "tokens": ["We", "have", "not", "seen", "that", "movie", "yet."]
        },
        {
          "type": "flashcard",
          "word": "achieve",
          "meaning": "Lograr, alcanzar una meta",
          "example": "You can achieve fluency with consistent practice."
        },
        {
          "type": "multiple_choice",
          "prompt": "¿Por qué es incorrecta la frase: I have seen him yesterday?",
          "options": ["Porque seen no es participio.", "Porque yesterday indica un tiempo pasado cerrado y exige Past Simple.", "Porque falta already."],
          "answer": 1,
          "explanation": "Cuando especificamos un momento terminado como yesterday o last year, debemos usar Past Simple (I saw him yesterday)."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "I have already finished the first module.",
          "translation": "Ya he terminado el primer módulo."
        }
      ]
    }',
    1
),
(
    'b1-first-and-second-conditional',
    'B1',
    'Condicionales Primero y Segundo',
    'Distingue entre situaciones reales probables y escenarios hipotéticos o imaginarios.',
    2,
    '{
      "theory": {
        "intro": "El Primer Condicional describe consecuencias futuras reales (If + presente, will + verbo). El Segundo Condicional plantea hipótesis improbables o imaginarias en el presente (If + pasado simple, would + verbo).",
        "key_rules": [
          "1er Condicional (posible): If it rains, we will stay home.",
          "2do Condicional (hipotético): If I had more time, I would learn piano.",
          "En el 2do condicional formal se prefiere were para todos los sujetos: If I were you..."
        ],
        "examples": [
          {"en": "If you practice daily, your pronunciation will improve.", "es": "Si practicas a diario, tu pronunciación mejorará."},
          {"en": "If I lived near the sea, I would swim every morning.", "es": "Si viviera cerca del mar, nadaría todas las mañanas."}
        ],
        "vocabulary": ["schedule", "unlikely", "improve", "outcome"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Completa el Primer Condicional: If we leave now, we ___ on time.",
          "options": ["would arrive", "will arrive", "arrived"],
          "answer": 1,
          "explanation": "Con una condición real en presente (leave), el resultado futuro usa will + verbo."
        },
        {
          "type": "fill_blanks",
          "sentence": "If I ___ you, I would accept the offer.",
          "accepted_answers": ["were", "was"],
          "hint": "verbo to be en 2do condicional"
        },
        {
          "type": "sentence_builder",
          "translation": "Si tuviera un coche, viajaría más.",
          "tokens": ["If", "I", "had", "a", "car,", "I", "would", "travel", "more."]
        },
        {
          "type": "flashcard",
          "word": "outcome",
          "meaning": "Resultado o desenlace",
          "example": "Preparation strongly influences the final outcome."
        },
        {
          "type": "multiple_choice",
          "prompt": "¿Qué oración expresa un escenario hipotético actual?",
          "options": ["If she studies tonight, she will pass.", "If she spoke French, she would apply for that role.", "If she arrives early, call me."],
          "answer": 1,
          "explanation": "El uso de Past Simple (spoke) junto con would + verbo marca una situación hipotética en el presente."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "If I had more free time, I would read more books.",
          "translation": "Si tuviera más tiempo libre, leería más libros."
        }
      ]
    }',
    1
),
(
    'b2-passive-voice-formal-english',
    'B2',
    'Voz Pasiva en Contextos Formales',
    'Enfoca la atención en la acción o el resultado en reportes, noticias y textos académicos.',
    1,
    '{
      "theory": {
        "intro": "La voz pasiva (be + participio pasado) se emplea cuando el objeto de la acción es más importante que quien la realiza, o cuando el agente es desconocido o evidente.",
        "key_rules": [
          "El tiempo verbal recae sobre el verbo to be: is made, was built, has been updated, will be announced.",
          "Si necesitas mencionar quién realizó la acción, agrega by + agente al final.",
          "Es muy frecuente en correos corporativos, documentación técnica y noticias."
        ],
        "examples": [
          {"en": "The report was reviewed by the committee.", "es": "El informe fue revisado por el comité."},
          {"en": "New features are released every month.", "es": "Se lanzan nuevas funciones cada mes."},
          {"en": "The schedule has been updated.", "es": "El horario ha sido actualizado."}
        ],
        "vocabulary": ["committee", "announce", "release", "maintain"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "Transforma a pasiva en pasado: They built this bridge in 1998.",
          "options": ["This bridge was built in 1998.", "This bridge is built in 1998.", "This bridge has built in 1998."],
          "answer": 0,
          "explanation": "La oración activa está en Past Simple (built), por lo que la pasiva requiere was/were + participio (was built)."
        },
        {
          "type": "fill_blanks",
          "sentence": "The results will be ___ tomorrow morning.",
          "accepted_answers": ["announced", "published"],
          "hint": "participio pasado de announce"
        },
        {
          "type": "sentence_builder",
          "translation": "La reunión ha sido pospuesta hasta el viernes.",
          "tokens": ["The", "meeting", "has", "been", "postponed", "until", "Friday."]
        },
        {
          "type": "flashcard",
          "word": "maintain",
          "meaning": "Mantener o conservar en buen estado",
          "example": "Strict security standards are maintained across the platform."
        },
        {
          "type": "multiple_choice",
          "prompt": "¿Cuál frase usa correctamente la pasiva en Present Continuous?",
          "options": ["The server is being upgraded right now.", "The server is upgraded being right now.", "The server has being upgraded right now."],
          "answer": 0,
          "explanation": "En Present Continuous pasivo la estructura es am/is/are + being + participio pasado."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "All applications are carefully reviewed before the interview.",
          "translation": "Todas las solicitudes son revisadas cuidadosamente antes de la entrevista."
        }
      ]
    }',
    1
),
(
    'b2-phrasal-verbs-workplace',
    'B2',
    'Phrasal Verbs en el Entorno Laboral',
    'Domina expresiones naturales como carry out, put off, bring up y figure out.',
    2,
    '{
      "theory": {
        "intro": "Los phrasal verbs combinan un verbo con una o más partículas creando un significado propio. En el trabajo diario suenan mucho más naturales que sus equivalentes latinos.",
        "key_rules": [
          "Put off = posponer; call off = cancelar.",
          "Carry out = llevar a cabo (un plan o estudio); figure out = descifrar o resolver.",
          "Cuando un phrasal verb es separable y usas un pronombre (it, them), el pronombre va en medio: figure it out."
        ],
        "examples": [
          {"en": "We had to put off the launch until Monday.", "es": "Tuvimos que posponer el lanzamiento hasta el lunes."},
          {"en": "She brought up an important concern.", "es": "Ella planteó una inquietud importante."},
          {"en": "Let us figure it out together.", "es": "Resolvámoslo juntos."}
        ],
        "vocabulary": ["put off", "bring up", "carry out", "figure out"]
      },
      "exercises": [
        {
          "type": "multiple_choice",
          "prompt": "¿Qué significa bring up en una reunión?",
          "options": ["Cancelar el evento", "Mencionar o sacar un tema a discusión", "Subir archivos a la nube"],
          "answer": 1,
          "explanation": "Bring up equivale a introducir o mencionar un tema para conversarlo."
        },
        {
          "type": "fill_blanks",
          "sentence": "The team will ___ out a usability test next week.",
          "accepted_answers": ["carry"],
          "hint": "carry out = llevar a cabo"
        },
        {
          "type": "sentence_builder",
          "translation": "Logramos resolver el problema rápidamente.",
          "tokens": ["We", "managed", "to", "figure", "it", "out", "quickly."]
        },
        {
          "type": "flashcard",
          "word": "put off",
          "meaning": "Posponer, aplazar para más tarde",
          "example": "Never put off important feedback until the last minute."
        },
        {
          "type": "multiple_choice",
          "prompt": "Elige la colocación correcta del pronombre en un phrasal verb separable:",
          "options": ["Please look over it before noon.", "Please look it over before noon.", "Please it look over before noon."],
          "answer": 1,
          "explanation": "Los pronombres objeto (it, them) deben colocarse entre el verbo y la partícula en phrasal verbs separables: look it over."
        },
        {
          "type": "listening_speaking",
          "mode": "both",
          "phrase": "We need to figure out a practical solution before Friday.",
          "translation": "Necesitamos encontrar una solución práctica antes del viernes."
        }
      ]
    }',
    1
)
ON DUPLICATE KEY UPDATE
    `cefr_level` = VALUES(`cefr_level`),
    `title` = VALUES(`title`),
    `summary` = VALUES(`summary`),
    `sort_order` = VALUES(`sort_order`),
    `content_json` = VALUES(`content_json`),
    `is_published` = VALUES(`is_published`);
