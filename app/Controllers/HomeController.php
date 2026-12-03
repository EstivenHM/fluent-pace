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
                'tagline' => 'Tus primeras conversaciones reales',
                'skills' => ['Saludos y presentaciones', 'Presente simple', 'Vocabulario cotidiano'],
                'sample_en' => 'Hi! I study English at my own pace every day.',
                'sample_es' => '¡Hola! Estudio inglés a mi propio ritmo todos los días.',
                'difficulty' => 1,
            ],
            [
                'code' => 'A2',
                'name' => 'Elemental',
                'tagline' => 'Cuenta tu día y resuelve situaciones',
                'skills' => ['Pasado simple', 'Comparativos', 'Viajes y compras'],
                'sample_en' => 'Yesterday I ordered coffee and practiced with a friend.',
                'sample_es' => 'Ayer pedí un café y practiqué con un amigo.',
                'difficulty' => 2,
            ],
            [
                'code' => 'B1',
                'name' => 'Intermedio',
                'tagline' => 'Expresa opiniones, planes y experiencias',
                'skills' => ['Tiempos perfectos', 'Condicionales', 'Phrasal verbs'],
                'sample_en' => 'If I practice a little each morning, I feel more confident.',
                'sample_es' => 'Si practico un poco cada mañana, me siento más seguro.',
                'difficulty' => 3,
            ],
            [
                'code' => 'B2',
                'name' => 'Intermedio Alto',
                'tagline' => 'Fluidez profesional y matices naturales',
                'skills' => ['Voz pasiva', 'Registro formal', 'Debate y fluidez oral'],
                'sample_en' => 'Clear explanations make complex grammar much easier to apply.',
                'sample_es' => 'Las explicaciones claras hacen mucho más fácil aplicar gramática compleja.',
                'difficulty' => 4,
            ],
        ];

        $steps = [
            [
                'number' => '1',
                'title' => 'Elige tu nivel',
                'hint' => 'Empieza en A1 o salta directo a tu nivel CEFR.',
                'icon' => 'compass',
            ],
            [
                'number' => '2',
                'title' => 'Lee lo esencial',
                'hint' => 'Explicación breve en español con ejemplos con audio.',
                'icon' => 'book',
            ],
            [
                'number' => '3',
                'title' => 'Practica sin prisas',
                'hint' => 'Ejercicios variados, flashcards y voz sin cronómetro.',
                'icon' => 'spark',
            ],
        ];

        View::render('home/landing', [
            'pageTitle' => 'Aprende inglés gratis y a tu propio ritmo',
            'isAuthenticated' => Session::isAuthenticated(),
            'levels' => $levels,
            'steps' => $steps,
        ]);
    }
}
