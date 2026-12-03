<?php

declare(strict_types=1);

return [
    [
        'label' => 'Lecciones',
        'path' => '/dashboard',
        'match' => 'exact',
        'active_prefixes' => ['/levels', '/lessons'],
        'flag' => null,
    ],
    [
        'label' => 'Flashcards',
        'path' => '/flashcards',
        'match' => 'exact',
        'flag' => null,
    ],
    [
        'label' => 'Repaso',
        'path' => '/review',
        'match' => 'prefix',
        'flag' => 'mistakes_review',
    ],
    [
        'label' => 'Práctica',
        'path' => '/practice',
        'match' => 'prefix',
        'flag' => 'mixed_practice',
    ],
    [
        'label' => 'Gramática',
        'path' => '/reference',
        'match' => 'prefix',
        'flag' => 'grammar_reference',
    ],
    [
        'label' => 'Historias',
        'path' => '/stories',
        'match' => 'prefix',
        'flag' => 'graded_stories',
    ],
    [
        'label' => 'Escritura',
        'path' => '/writing',
        'match' => 'prefix',
        'flag' => 'ai_writing_tutor',
    ],
    [
        'label' => 'Roleplay',
        'path' => '/roleplay',
        'match' => 'prefix',
        'flag' => 'ai_roleplay',
    ],
];
