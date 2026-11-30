<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;

final class HomeController
{
    public function index(Request $request): void
    {
        $levels = [
            [
                'code' => 'A1',
                'name' => 'Principiante',
                'description' => 'Saludos, presente simple, vocabulario cotidiano y primeras oraciones.',
            ],
            [
                'code' => 'A2',
                'name' => 'Elemental',
                'description' => 'Rutinas, pasado simple, comparativos y conversaciones prácticas.',
            ],
            [
                'code' => 'B1',
                'name' => 'Intermedio',
                'description' => 'Tiempos perfectos, condicionales, phrasal verbs y comprensión auditiva.',
            ],
            [
                'code' => 'B2',
                'name' => 'Intermedio Alto',
                'description' => 'Estructuras complejas, voz pasiva, matices de vocabulario y fluidez oral.',
            ],
        ];

        $features = [
            [
                'badge' => 'Sin cronómetros',
                'title' => 'Aprende a tu ritmo real',
                'description' => 'Lee la explicación breve antes de practicar y resuelve ejercicios sin relojes estresantes.',
            ],
            [
                'badge' => '5 modos interactivos',
                'title' => 'Práctica variada en cada bloque',
                'description' => 'Opción múltiple con el porqué de cada respuesta, completar espacios, armar oraciones, flashcards y voz.',
            ],
            [
                'badge' => '100% gratuito',
                'title' => 'Audio, pronunciación y diccionario',
                'description' => 'Escucha a velocidad normal o lenta, practica pronunciación y consulta fonética IPA sin suscripciones.',
            ],
        ];

        View::render('home/landing', [
            'pageTitle' => 'Aprende inglés gratis y a tu propio ritmo',
            'isAuthenticated' => Session::isAuthenticated(),
            'levels' => $levels,
            'features' => $features,
        ]);
    }
}
