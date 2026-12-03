<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\View;

final class ReferenceController
{
    /** @var array<string, array<string, string>> */
    private const TOPICS = [
        'tenses' => [
            'slug' => 'tenses',
            'template' => 'reference/tenses',
            'title' => 'Tiempos verbales',
            'pageTitle' => 'Tiempos verbales — Guía de referencia',
            'badge' => '12 tiempos',
            'summary' => 'Fórmulas afirmativas, negativas e interrogativas, usos clave y palabras señal.',
        ],
        'irregular-verbs' => [
            'slug' => 'irregular-verbs',
            'template' => 'reference/irregular_verbs',
            'title' => 'Verbos irregulares',
            'pageTitle' => 'Verbos irregulares — Guía y práctica',
            'badge' => '50 verbos + Quiz',
            'summary' => 'Lista esencial con buscador por patrón y práctica interactiva inmediata.',
        ],
        'prepositions' => [
            'slug' => 'prepositions',
            'template' => 'reference/prepositions',
            'title' => 'Preposiciones (in / on / at)',
            'pageTitle' => 'Preposiciones in, on, at — Guía de referencia',
            'badge' => 'Tiempo y lugar',
            'summary' => 'Reglas claras de in, on y at para horarios, fechas, lugares y excepciones.',
        ],
        'phrasal-verbs' => [
            'slug' => 'phrasal-verbs',
            'template' => 'reference/phrasal_verbs',
            'title' => 'Phrasal Verbs frecuentes',
            'pageTitle' => 'Phrasal Verbs — Guía de referencia',
            'badge' => '32 esenciales',
            'summary' => 'Los phrasal verbs más usados en conversación, trabajo y viajes con ejemplos.',
        ],
    ];

    public function index(Request $request): void
    {
        if (!Feature::enabled('grammar_reference')) {
            $this->renderNotFound();
            return;
        }

        View::render('reference/index', [
            'pageTitle' => 'Guía de gramática y referencia',
            'topics' => self::TOPICS,
            'extraCss' => ['css/reference.css'],
        ]);
    }

    public function show(Request $request, string $topic): void
    {
        if (!Feature::enabled('grammar_reference')) {
            $this->renderNotFound();
            return;
        }

        $normalized = strtolower(trim($topic));
        if (!isset(self::TOPICS[$normalized])) {
            $this->renderNotFound('Guía no encontrada');
            return;
        }

        $meta = self::TOPICS[$normalized];
        $extraJs = $normalized === 'irregular-verbs'
            ? ['js/features/irregularVerbs.js']
            : [];

        $data = [
            'pageTitle' => $meta['pageTitle'],
            'topics' => self::TOPICS,
            'activeTopic' => $normalized,
            'topicMeta' => $meta,
            'extraCss' => ['css/reference.css'],
            'extraJs' => $extraJs,
        ];

        switch ($normalized) {
            case 'tenses':
                $data['tenseGroups'] = $this->getTenseGroups();
                break;
            case 'irregular-verbs':
                $data['verbs'] = $this->getIrregularVerbs();
                break;
            case 'prepositions':
                $data['timeRules'] = $this->getTimePrepositions();
                $data['placeRules'] = $this->getPlacePrepositions();
                $data['exceptions'] = $this->getPrepositionExceptions();
                break;
            case 'phrasal-verbs':
                $data['phrasalGroups'] = $this->getPhrasalVerbGroups();
                break;
        }

        View::render($meta['template'], $data);
    }

    private function renderNotFound(string $title = 'Página no encontrada'): void
    {
        View::render('errors/404', [
            'pageTitle' => $title,
        ], 'layouts/main', 404);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getTenseGroups(): array
    {
        return [
            [
                'id' => 'present',
                'label' => 'Presente (Present)',
                'items' => [
                    [
                        'name' => 'Present Simple',
                        'es' => 'Presente simple',
                        'affirmative' => 'S + V (he/she/it + s/es)',
                        'negative' => 'S + do/does not + V',
                        'question' => 'Do/Does + S + V?',
                        'use' => 'Rutinas, hábitos, hechos generales y horarios fijos.',
                        'markers' => 'always, usually, every day, on Mondays',
                        'exampleEn' => 'She studies English every morning.',
                        'exampleEs' => 'Ella estudia inglés todas las mañanas.',
                    ],
                    [
                        'name' => 'Present Continuous',
                        'es' => 'Presente continuo',
                        'affirmative' => 'S + am/is/are + V-ing',
                        'negative' => 'S + am/is/are not + V-ing',
                        'question' => 'Am/Is/Are + S + V-ing?',
                        'use' => 'Acciones ocurriendo ahora mismo, situaciones temporales o planes confirmados.',
                        'markers' => 'now, right now, at the moment, this week',
                        'exampleEn' => 'They are practicing pronunciation right now.',
                        'exampleEs' => 'Ellos están practicando pronunciación ahora mismo.',
                    ],
                    [
                        'name' => 'Present Perfect',
                        'es' => 'Presente perfecto',
                        'affirmative' => 'S + have/has + V3 (participio)',
                        'negative' => 'S + have/has not + V3',
                        'question' => 'Have/Has + S + V3?',
                        'use' => 'Experiencias de vida, acciones pasadas con efecto en el presente o tiempo no terminado.',
                        'markers' => 'already, yet, just, ever, never, since, for',
                        'exampleEn' => 'I have lived in this city for five years.',
                        'exampleEs' => 'He vivido en esta ciudad durante cinco años.',
                    ],
                    [
                        'name' => 'Present Perfect Continuous',
                        'es' => 'Presente perfecto continuo',
                        'affirmative' => 'S + have/has been + V-ing',
                        'negative' => 'S + have/has not been + V-ing',
                        'question' => 'Have/Has + S + been + V-ing?',
                        'use' => 'Enfatiza la duración de una acción que empezó en el pasado y continúa ahora.',
                        'markers' => 'for two hours, since 2022, all day, lately',
                        'exampleEn' => 'He has been working here since January.',
                        'exampleEs' => 'Él ha estado trabajando aquí desde enero.',
                    ],
                ],
            ],
            [
                'id' => 'past',
                'label' => 'Pasado (Past)',
                'items' => [
                    [
                        'name' => 'Past Simple',
                        'es' => 'Pasado simple',
                        'affirmative' => 'S + V2 (regular -ed / irregular)',
                        'negative' => 'S + did not (didn\'t) + V',
                        'question' => 'Did + S + V?',
                        'use' => 'Acciones terminadas en un momento específico del pasado.',
                        'markers' => 'yesterday, last week, in 2020, two days ago',
                        'exampleEn' => 'We finished the lesson yesterday.',
                        'exampleEs' => 'Terminamos la lección ayer.',
                    ],
                    [
                        'name' => 'Past Continuous',
                        'es' => 'Pasado continuo',
                        'affirmative' => 'S + was/were + V-ing',
                        'negative' => 'S + was/were not + V-ing',
                        'question' => 'Was/Were + S + V-ing?',
                        'use' => 'Acción en progreso en el pasado, a menudo interrumpida por otra en Past Simple.',
                        'markers' => 'while, when, at 8 p.m. yesterday',
                        'exampleEn' => 'I was cooking when you called me.',
                        'exampleEs' => 'Yo estaba cocinando cuando me llamaste.',
                    ],
                    [
                        'name' => 'Past Perfect',
                        'es' => 'Pasado perfecto',
                        'affirmative' => 'S + had + V3',
                        'negative' => 'S + had not (hadn\'t) + V3',
                        'question' => 'Had + S + V3?',
                        'use' => 'Acción que ocurrió antes de otra acción o momento en el pasado.',
                        'markers' => 'before, after, by the time, already',
                        'exampleEn' => 'The train had left before we arrived.',
                        'exampleEs' => 'El tren se había ido antes de que llegáramos.',
                    ],
                    [
                        'name' => 'Past Perfect Continuous',
                        'es' => 'Pasado perfecto continuo',
                        'affirmative' => 'S + had been + V-ing',
                        'negative' => 'S + had not been + V-ing',
                        'question' => 'Had + S + been + V-ing?',
                        'use' => 'Duración de una actividad previa a otro punto en el pasado.',
                        'markers' => 'for, since, before, until then',
                        'exampleEn' => 'She had been waiting for an hour before the bus came.',
                        'exampleEs' => 'Ella había estado esperando una hora antes de que llegara el autobús.',
                    ],
                ],
            ],
            [
                'id' => 'future',
                'label' => 'Futuro (Future)',
                'items' => [
                    [
                        'name' => 'Future Simple (will)',
                        'es' => 'Futuro simple',
                        'affirmative' => 'S + will + V',
                        'negative' => 'S + will not (won\'t) + V',
                        'question' => 'Will + S + V?',
                        'use' => 'Decisiones espontáneas, promesas, ofrecimientos y predicciones generales.',
                        'markers' => 'tomorrow, next week, soon, I think',
                        'exampleEn' => 'I will help you with the homework.',
                        'exampleEs' => 'Te ayudaré con la tarea.',
                    ],
                    [
                        'name' => 'Future Continuous',
                        'es' => 'Futuro continuo',
                        'affirmative' => 'S + will be + V-ing',
                        'negative' => 'S + won\'t be + V-ing',
                        'question' => 'Will + S + be + V-ing?',
                        'use' => 'Acción que estará en progreso en un momento futuro específico.',
                        'markers' => 'this time tomorrow, at 9 a.m. next Monday',
                        'exampleEn' => 'This time tomorrow, we will be flying to Madrid.',
                        'exampleEs' => 'Mañana a esta hora estaremos volando a Madrid.',
                    ],
                    [
                        'name' => 'Future Perfect',
                        'es' => 'Futuro perfecto',
                        'affirmative' => 'S + will have + V3',
                        'negative' => 'S + won\'t have + V3',
                        'question' => 'Will + S + have + V3?',
                        'use' => 'Acción que ya habrá terminado antes de un momento futuro.',
                        'markers' => 'by Friday, by 2030, by the time',
                        'exampleEn' => 'By June, I will have completed level B1.',
                        'exampleEs' => 'Para junio habré completado el nivel B1.',
                    ],
                    [
                        'name' => 'Future Perfect Continuous',
                        'es' => 'Futuro perfecto continuo',
                        'affirmative' => 'S + will have been + V-ing',
                        'negative' => 'S + won\'t have been + V-ing',
                        'question' => 'Will + S + have been + V-ing?',
                        'use' => 'Enfatiza cuánto tiempo llevará ocurriendo una acción al llegar a un punto futuro.',
                        'markers' => 'for + duración, by next year',
                        'exampleEn' => 'By December, they will have been studying together for two years.',
                        'exampleEs' => 'Para diciembre llevarán dos años estudiando juntos.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getIrregularVerbs(): array
    {
        return [
            ['base' => 'be', 'past' => 'was / were', 'participle' => 'been', 'es' => 'ser / estar', 'pattern' => 'A-B-C'],
            ['base' => 'become', 'past' => 'became', 'participle' => 'become', 'es' => 'llegar a ser / volverse', 'pattern' => 'A-B-A'],
            ['base' => 'begin', 'past' => 'began', 'participle' => 'begun', 'es' => 'empezar', 'pattern' => 'A-B-C'],
            ['base' => 'break', 'past' => 'broke', 'participle' => 'broken', 'es' => 'romper', 'pattern' => 'A-B-C'],
            ['base' => 'bring', 'past' => 'brought', 'participle' => 'brought', 'es' => 'traer', 'pattern' => 'A-B-B'],
            ['base' => 'build', 'past' => 'built', 'participle' => 'built', 'es' => 'construir', 'pattern' => 'A-B-B'],
            ['base' => 'buy', 'past' => 'bought', 'participle' => 'bought', 'es' => 'comprar', 'pattern' => 'A-B-B'],
            ['base' => 'catch', 'past' => 'caught', 'participle' => 'caught', 'es' => 'atrapar / tomar', 'pattern' => 'A-B-B'],
            ['base' => 'choose', 'past' => 'chose', 'participle' => 'chosen', 'es' => 'elegir', 'pattern' => 'A-B-C'],
            ['base' => 'come', 'past' => 'came', 'participle' => 'come', 'es' => 'venir', 'pattern' => 'A-B-A'],
            ['base' => 'cost', 'past' => 'cost', 'participle' => 'cost', 'es' => 'costar', 'pattern' => 'A-A-A'],
            ['base' => 'cut', 'past' => 'cut', 'participle' => 'cut', 'es' => 'cortar', 'pattern' => 'A-A-A'],
            ['base' => 'do', 'past' => 'did', 'participle' => 'done', 'es' => 'hacer', 'pattern' => 'A-B-C'],
            ['base' => 'drink', 'past' => 'drank', 'participle' => 'drunk', 'es' => 'beber', 'pattern' => 'A-B-C'],
            ['base' => 'drive', 'past' => 'drove', 'participle' => 'driven', 'es' => 'conducir', 'pattern' => 'A-B-C'],
            ['base' => 'eat', 'past' => 'ate', 'participle' => 'eaten', 'es' => 'comer', 'pattern' => 'A-B-C'],
            ['base' => 'fall', 'past' => 'fell', 'participle' => 'fallen', 'es' => 'caer', 'pattern' => 'A-B-C'],
            ['base' => 'feel', 'past' => 'felt', 'participle' => 'felt', 'es' => 'sentir', 'pattern' => 'A-B-B'],
            ['base' => 'find', 'past' => 'found', 'participle' => 'found', 'es' => 'encontrar', 'pattern' => 'A-B-B'],
            ['base' => 'fly', 'past' => 'flew', 'participle' => 'flown', 'es' => 'volar', 'pattern' => 'A-B-C'],
            ['base' => 'forget', 'past' => 'forgot', 'participle' => 'forgotten', 'es' => 'olvidar', 'pattern' => 'A-B-C'],
            ['base' => 'get', 'past' => 'got', 'participle' => 'got / gotten', 'es' => 'obtener / llegar', 'pattern' => 'A-B-B'],
            ['base' => 'give', 'past' => 'gave', 'participle' => 'given', 'es' => 'dar', 'pattern' => 'A-B-C'],
            ['base' => 'go', 'past' => 'went', 'participle' => 'gone', 'es' => 'ir', 'pattern' => 'A-B-C'],
            ['base' => 'grow', 'past' => 'grew', 'participle' => 'grown', 'es' => 'crecer / cultivar', 'pattern' => 'A-B-C'],
            ['base' => 'have', 'past' => 'had', 'participle' => 'had', 'es' => 'tener / haber', 'pattern' => 'A-B-B'],
            ['base' => 'hear', 'past' => 'heard', 'participle' => 'heard', 'es' => 'oír', 'pattern' => 'A-B-B'],
            ['base' => 'keep', 'past' => 'kept', 'participle' => 'kept', 'es' => 'guardar / mantener', 'pattern' => 'A-B-B'],
            ['base' => 'know', 'past' => 'knew', 'participle' => 'known', 'es' => 'saber / conocer', 'pattern' => 'A-B-C'],
            ['base' => 'leave', 'past' => 'left', 'participle' => 'left', 'es' => 'salir / dejar', 'pattern' => 'A-B-B'],
            ['base' => 'lose', 'past' => 'lost', 'participle' => 'lost', 'es' => 'perder', 'pattern' => 'A-B-B'],
            ['base' => 'make', 'past' => 'made', 'participle' => 'made', 'es' => 'hacer / fabricar', 'pattern' => 'A-B-B'],
            ['base' => 'meet', 'past' => 'met', 'participle' => 'met', 'es' => 'conocer / reunirse', 'pattern' => 'A-B-B'],
            ['base' => 'pay', 'past' => 'paid', 'participle' => 'paid', 'es' => 'pagar', 'pattern' => 'A-B-B'],
            ['base' => 'put', 'past' => 'put', 'participle' => 'put', 'es' => 'poner', 'pattern' => 'A-A-A'],
            ['base' => 'read', 'past' => 'read', 'participle' => 'read', 'es' => 'leer (pasado /red/)', 'pattern' => 'A-A-A'],
            ['base' => 'run', 'past' => 'ran', 'participle' => 'run', 'es' => 'correr', 'pattern' => 'A-B-A'],
            ['base' => 'say', 'past' => 'said', 'participle' => 'said', 'es' => 'decir', 'pattern' => 'A-B-B'],
            ['base' => 'see', 'past' => 'saw', 'participle' => 'seen', 'es' => 'ver', 'pattern' => 'A-B-C'],
            ['base' => 'send', 'past' => 'sent', 'participle' => 'sent', 'es' => 'enviar', 'pattern' => 'A-B-B'],
            ['base' => 'sit', 'past' => 'sat', 'participle' => 'sat', 'es' => 'sentarse', 'pattern' => 'A-B-B'],
            ['base' => 'sleep', 'past' => 'slept', 'participle' => 'slept', 'es' => 'dormir', 'pattern' => 'A-B-B'],
            ['base' => 'speak', 'past' => 'spoke', 'participle' => 'spoken', 'es' => 'hablar', 'pattern' => 'A-B-C'],
            ['base' => 'spend', 'past' => 'spent', 'participle' => 'spent', 'es' => 'gastar / pasar tiempo', 'pattern' => 'A-B-B'],
            ['base' => 'take', 'past' => 'took', 'participle' => 'taken', 'es' => 'tomar / llevar', 'pattern' => 'A-B-C'],
            ['base' => 'teach', 'past' => 'taught', 'participle' => 'taught', 'es' => 'enseñar', 'pattern' => 'A-B-B'],
            ['base' => 'tell', 'past' => 'told', 'participle' => 'told', 'es' => 'contar / decir a alguien', 'pattern' => 'A-B-B'],
            ['base' => 'think', 'past' => 'thought', 'participle' => 'thought', 'es' => 'pensar', 'pattern' => 'A-B-B'],
            ['base' => 'understand', 'past' => 'understood', 'participle' => 'understood', 'es' => 'entender', 'pattern' => 'A-B-B'],
            ['base' => 'write', 'past' => 'wrote', 'participle' => 'written', 'es' => 'escribir', 'pattern' => 'A-B-C'],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getTimePrepositions(): array
    {
        return [
            [
                'prep' => 'IN',
                'scope' => 'Periodos largos y partes del día',
                'uses' => 'Meses, años, estaciones, siglos, décadas, partes del día y plazo futuro.',
                'examples' => 'in July · in 2026 · in summer · in the morning · in 10 minutes',
                'sentence' => 'I was born in April and I study in the evening.',
            ],
            [
                'prep' => 'ON',
                'scope' => 'Días y fechas específicas',
                'uses' => 'Días de la semana, fechas completas, días festivos con "Day" y día + parte del día.',
                'examples' => 'on Monday · on May 5th · on my birthday · on Friday night',
                'sentence' => 'Our English class is on Wednesday morning.',
            ],
            [
                'prep' => 'AT',
                'scope' => 'Horas exactas y momentos puntuales',
                'uses' => 'Horas del reloj, comidas, momentos específicos y festividades sin "Day".',
                'examples' => 'at 7:30 a.m. · at noon · at midnight · at night · at Christmas',
                'sentence' => 'The meeting starts at 9:00 a.m. sharp.',
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getPlacePrepositions(): array
    {
        return [
            [
                'prep' => 'IN',
                'scope' => 'Espacios cerrados y áreas delimitadas',
                'uses' => 'Países, ciudades, barrios, habitaciones, edificios por dentro, coches y libros.',
                'examples' => 'in Mexico · in Madrid · in the kitchen · in a car · in a box',
                'sentence' => 'My keys are in my backpack.',
            ],
            [
                'prep' => 'ON',
                'scope' => 'Superficies, calles y transporte público',
                'uses' => 'Superficies (mesa, pared, piso), pisos de un edificio, calles/avenidas, bus/tren/avión, pantallas.',
                'examples' => 'on the table · on the second floor · on Main Street · on the bus · on TV',
                'sentence' => 'Leave the notebook on the desk, please.',
            ],
            [
                'prep' => 'AT',
                'scope' => 'Puntos exactos y direcciones completas',
                'uses' => 'Direcciones con número, paradas, entradas, esquinas, eventos y lugares de actividad habitual.',
                'examples' => 'at 42 Oak St · at the bus stop · at the door · at home · at work · at school',
                'sentence' => 'I will meet you at the entrance of the station.',
            ],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function getPrepositionExceptions(): array
    {
        return [
            [
                'contrast' => 'in the morning / afternoon / evening  vs.  at night',
                'note' => 'Usa "in" para casi todas las partes del día, pero "at night" para la noche en general ("in the night" = durante una noche específica).',
            ],
            [
                'contrast' => 'on the weekend (US)  vs.  at the weekend (UK)',
                'note' => 'Ambas formas son correctas; elige una y mantén consistencia.',
            ],
            [
                'contrast' => 'in a car / taxi  vs.  on a bus / train / plane',
                'note' => 'Si puedes caminar dentro del vehículo o vas montado (bike, horse), usa "on". Para autos pequeños, usa "in".',
            ],
            [
                'contrast' => 'on time  vs.  in time',
                'note' => '"On time" = puntual, a la hora exacta. "In time" = con tiempo suficiente antes de que sea tarde.',
            ],
            [
                'contrast' => 'arrive in (ciudad/país)  vs.  arrive at (lugar específico)',
                'note' => 'Ej.: "arrive in London", pero "arrive at the airport". Nunca digas "arrive to".',
            ],
            [
                'contrast' => 'Sin preposición con: today, tomorrow, yesterday, next / last / this / every',
                'note' => 'Di "See you next Monday" (NO "on next Monday") y "every morning" (NO "in every morning").',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getPhrasalVerbGroups(): array
    {
        return [
            [
                'category' => 'Rutina y vida diaria',
                'items' => [
                    ['verb' => 'wake up', 'es' => 'despertarse', 'type' => 'Inseparable', 'en' => 'I usually wake up at 6:30.', 'tr' => 'Normalmente me despierto a las 6:30.'],
                    ['verb' => 'get up', 'es' => 'levantarse de la cama', 'type' => 'Inseparable', 'en' => 'She gets up right after the alarm.', 'tr' => 'Ella se levanta justo después de la alarma.'],
                    ['verb' => 'turn on / turn off', 'es' => 'encender / apagar', 'type' => 'Separable', 'en' => 'Please turn off the lights before leaving.', 'tr' => 'Por favor apaga las luces antes de salir.'],
                    ['verb' => 'put on', 'es' => 'ponerse (ropa)', 'type' => 'Separable', 'en' => 'Put on your jacket; it is cold outside.', 'tr' => 'Ponte la chaqueta; hace frío afuera.'],
                    ['verb' => 'take off', 'es' => 'quitarse (ropa) / despegar', 'type' => 'Separable', 'en' => 'He took off his shoes at the door.', 'tr' => 'Él se quitó los zapatos en la puerta.'],
                    ['verb' => 'pick up', 'es' => 'recoger / pasar por alguien', 'type' => 'Separable', 'en' => 'Can you pick me up at 7?', 'tr' => '¿Puedes pasar por mí a las 7?'],
                    ['verb' => 'clean up', 'es' => 'limpiar / ordenar', 'type' => 'Separable', 'en' => 'Let\'s clean up the kitchen together.', 'tr' => 'Limpiemos la cocina juntos.'],
                    ['verb' => 'run out of', 'es' => 'quedarse sin algo', 'type' => 'Inseparable', 'en' => 'We ran out of coffee this morning.', 'tr' => 'Nos quedamos sin café esta mañana.'],
                ],
            ],
            [
                'category' => 'Trabajo y estudio',
                'items' => [
                    ['verb' => 'figure out', 'es' => 'descubrir / resolver', 'type' => 'Separable', 'en' => 'I finally figured out the grammar rule.', 'tr' => 'Por fin entendí la regla gramatical.'],
                    ['verb' => 'find out', 'es' => 'enterarse / averiguar', 'type' => 'Separable', 'en' => 'We need to find out the exam date.', 'tr' => 'Necesitamos averiguar la fecha del examen.'],
                    ['verb' => 'look up', 'es' => 'buscar información (diccionario)', 'type' => 'Separable', 'en' => 'Look up new words in the dictionary.', 'tr' => 'Busca las palabras nuevas en el diccionario.'],
                    ['verb' => 'write down', 'es' => 'anotar', 'type' => 'Separable', 'en' => 'Write down the examples in your notebook.', 'tr' => 'Anota los ejemplos en tu cuaderno.'],
                    ['verb' => 'hand in', 'es' => 'entregar (tarea/informe)', 'type' => 'Separable', 'en' => 'Students must hand in the essay on Friday.', 'tr' => 'Los estudiantes deben entregar el ensayo el viernes.'],
                    ['verb' => 'put off', 'es' => 'posponer', 'type' => 'Separable', 'en' => 'Don\'t put off practicing until Sunday.', 'tr' => 'No pospongas la práctica hasta el domingo.'],
                    ['verb' => 'carry on', 'es' => 'continuar', 'type' => 'Inseparable', 'en' => 'Take a short break, then carry on.', 'tr' => 'Toma un descanso corto y luego continúa.'],
                    ['verb' => 'give up', 'es' => 'rendirse / dejar un hábito', 'type' => 'Separable', 'en' => 'Never give up when learning a language.', 'tr' => 'Nunca te rindas al aprender un idioma.'],
                ],
            ],
            [
                'category' => 'Comunicación y relaciones',
                'items' => [
                    ['verb' => 'get along with', 'es' => 'llevarse bien con', 'type' => 'Inseparable', 'en' => 'I get along really well with my coworkers.', 'tr' => 'Me llevo muy bien con mis compañeros de trabajo.'],
                    ['verb' => 'call back', 'es' => 'devolver la llamada', 'type' => 'Separable', 'en' => 'I am busy now; I will call you back.', 'tr' => 'Estoy ocupado ahora; te devuelvo la llamada.'],
                    ['verb' => 'bring up', 'es' => 'sacar un tema / criar', 'type' => 'Separable', 'en' => 'She brought up a great point in the meeting.', 'tr' => 'Ella sacó un excelente punto en la reunión.'],
                    ['verb' => 'catch up with', 'es' => 'ponerse al día con', 'type' => 'Inseparable', 'en' => 'Let\'s meet for coffee and catch up.', 'tr' => 'Quedemos para un café y pongámonos al día.'],
                    ['verb' => 'look after', 'es' => 'cuidar de', 'type' => 'Inseparable', 'en' => 'He looks after his younger sister.', 'tr' => 'Él cuida a su hermana menor.'],
                    ['verb' => 'look forward to', 'es' => 'esperar con ilusión (+ V-ing)', 'type' => 'Inseparable', 'en' => 'I look forward to hearing from you.', 'tr' => 'Espero con ilusión saber de ti.'],
                    ['verb' => 'hang out', 'es' => 'pasar el rato', 'type' => 'Inseparable', 'en' => 'We hung out at the park after class.', 'tr' => 'Pasamos el rato en el parque después de clase.'],
                    ['verb' => 'show up', 'es' => 'aparecer / llegar', 'type' => 'Inseparable', 'en' => 'Everyone showed up on time.', 'tr' => 'Todos llegaron a tiempo.'],
                ],
            ],
            [
                'category' => 'Movimiento, viajes y cambios',
                'items' => [
                    ['verb' => 'check in / check out', 'es' => 'registrarse / dejar el hotel', 'type' => 'Inseparable', 'en' => 'We checked in at the hotel at 3 p.m.', 'tr' => 'Nos registramos en el hotel a las 3 p. m.'],
                    ['verb' => 'get on / get off', 'es' => 'subir / bajar (transporte público)', 'type' => 'Inseparable', 'en' => 'Get off the bus at the next stop.', 'tr' => 'Baja del autobús en la próxima parada.'],
                    ['verb' => 'set off', 'es' => 'emprender un viaje / partir', 'type' => 'Inseparable', 'en' => 'They set off early to avoid traffic.', 'tr' => 'Partieron temprano para evitar el tráfico.'],
                    ['verb' => 'come back', 'es' => 'regresar', 'type' => 'Inseparable', 'en' => 'When are you coming back from your trip?', 'tr' => '¿Cuándo regresas de tu viaje?'],
                    ['verb' => 'slow down', 'es' => 'ir más despacio', 'type' => 'Separable', 'en' => 'Could you slow down a little, please?', 'tr' => '¿Podrías hablar/ir un poco más despacio, por favor?'],
                    ['verb' => 'break down', 'es' => 'averiarse / descomponerse', 'type' => 'Inseparable', 'en' => 'Our car broke down on the highway.', 'tr' => 'Nuestro coche se averió en la autopista.'],
                    ['verb' => 'turn out', 'es' => 'resultar', 'type' => 'Inseparable', 'en' => 'The presentation turned out great.', 'tr' => 'La presentación resultó genial.'],
                    ['verb' => 'work out', 'es' => 'hacer ejercicio / salir bien', 'type' => 'Inseparable', 'en' => 'I work out three times a week.', 'tr' => 'Hago ejercicio tres veces por semana.'],
                ],
            ],
        ];
    }
}
