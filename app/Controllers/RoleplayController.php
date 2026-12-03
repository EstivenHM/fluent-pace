<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AiAccess;
use App\Core\Feature;
use App\Core\Request;
use App\Core\View;

final class RoleplayController
{
    /** @var array<int, string> */
    private const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    /** @var array<int, array<string, mixed>> */
    private const SCENARIOS = [
        [
            'id' => 'restaurant',
            'title' => 'Restaurante',
            'subtitle' => 'Pide mesa, ordena comida y solicita la cuenta.',
            'ai_role' => 'a friendly restaurant waiter/waitress',
            'student_role' => 'a customer dining at a restaurant',
            'setting' => 'A cozy neighborhood restaurant at dinner time.',
            'opening_en' => 'Good evening! Welcome to Maple Bistro. Do you have a reservation, or would you like a table for one?',
            'hints' => [
                'Hi! A table for one, please.',
                'Could I see the menu, please?',
                'I would like to order the grilled chicken.',
            ],
        ],
        [
            'id' => 'job_interview',
            'title' => 'Entrevista de trabajo',
            'subtitle' => 'Presenta tu experiencia, fortalezas y motivación.',
            'ai_role' => 'a polite hiring manager conducting a job interview',
            'student_role' => 'a job candidate applying for a role',
            'setting' => 'A professional office interview for an international team.',
            'opening_en' => 'Hello! Thanks for coming in today. To get started, could you tell me a little bit about yourself?',
            'hints' => [
                'Thank you for having me. My name is...',
                'I have experience working in teams and solving problems.',
                'I am excited about this position because...',
            ],
        ],
        [
            'id' => 'airport_hotel',
            'title' => 'Aeropuerto / Hotel',
            'subtitle' => 'Haz check-in, pregunta por tu vuelo o pide ayuda en recepción.',
            'ai_role' => 'a helpful airport check-in agent or hotel receptionist',
            'student_role' => 'a traveler checking in and asking travel questions',
            'setting' => 'An international airport counter and hotel front desk.',
            'opening_en' => 'Good afternoon! Welcome to Grand Horizon Hotel. May I have your name and passport to check your reservation?',
            'hints' => [
                'Hello, I have a reservation under my name.',
                'What time is breakfast served?',
                'Could you tell me where the boarding gate is?',
            ],
        ],
        [
            'id' => 'doctor',
            'title' => 'Médico',
            'subtitle' => 'Describe síntomas, responde preguntas y entiende indicaciones.',
            'ai_role' => 'a calm and empathetic general practitioner doctor',
            'student_role' => 'a patient visiting a clinic for a checkup or mild symptoms',
            'setting' => 'A medical clinic consultation room.',
            'opening_en' => 'Hello, please have a seat. What brings you in today? How have you been feeling?',
            'hints' => [
                'I have had a sore throat since yesterday.',
                'I feel tired and I have a mild headache.',
                'How often should I take this medicine?',
            ],
        ],
        [
            'id' => 'daily_chat',
            'title' => 'Charla diaria',
            'subtitle' => 'Conversa de forma natural sobre hobbies, planes y rutinas.',
            'ai_role' => 'a friendly English-speaking friend chatting over coffee',
            'student_role' => 'a friend having a casual everyday conversation',
            'setting' => 'A relaxed café on a weekend afternoon.',
            'opening_en' => 'Hey! Great to see you today. How has your week been so far?',
            'hints' => [
                'It has been busy, but pretty good!',
                'I am planning to watch a movie this weekend.',
                'What do you usually do in your free time?',
            ],
        ],
    ];

    public function index(Request $request): void
    {
        if (!Feature::enabled('ai_roleplay') || !AiAccess::canCurrentUserUseAi()) {
            $this->renderNotFound();
            return;
        }

        View::render('learning/roleplay', [
            'pageTitle' => 'Roleplay con IA',
            'scenarios' => self::SCENARIOS,
            'levels' => self::ALLOWED_LEVELS,
            'defaultLevel' => 'A2',
            'extraJs' => [
                'js/ai-client.js',
                'js/features/roleplay.js',
            ],
        ]);
    }

    private function renderNotFound(string $title = 'Página no encontrada'): void
    {
        View::render('errors/404', [
            'pageTitle' => $title,
        ], 'layouts/main', 404);
    }
}
