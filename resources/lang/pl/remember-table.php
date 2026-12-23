<?php

return [

    'button' => [
        'label' => 'Widoki',
        'modified' => ':name (zmodyfikowany)',
    ],

    'actions' => [
        'revert' => 'Przywróć zapisany widok',
        'save_copy' => 'Zapisz jako moją kopię',
        'save' => 'Zapisz jako nowy widok',
        'save_submit' => 'Zapisz widok',
        'update' => 'Aktualizuj bieżący widok',
        'manage' => 'Zarządzaj widokami',
        'manage_submit' => 'Zapisz zmiany',
        'reset' => 'Zresetuj tabelę',
    ],

    'modals' => [
        'save' => [
            'heading' => 'Zapisz widok',
            'description' => 'Zapisuje bieżące filtry, wyszukiwanie, sortowanie, grupowanie i kolumny.',
        ],
        'update' => [
            'heading' => 'Zaktualizować „:name”?',
            'description' => 'Widok zostanie zastąpiony bieżącymi ustawieniami tabeli.',
        ],
        'manage' => [
            'heading' => 'Zarządzaj widokami',
        ],
    ],

    'fields' => [
        'icon' => 'Ikona',
        'color' => 'Kolor',
        'copy_name' => ':name (kopia)',
        'name' => 'Nazwa',
        'is_default' => 'Widok domyślny',
        'is_public' => 'Udostępnij wszystkim',
        'is_public_help' => 'Inni użytkownicy mogą stosować ten widok, ale tylko Ty możesz go zmieniać.',
    ],

    'badges' => [
        'default' => 'Domyślny',
        'shared' => 'Udostępniony',
        'preset' => 'Gotowy',
    ],

    'notifications' => [
        'saved' => 'Zapisano widok „:name”',
        'updated' => 'Zaktualizowano widok „:name”',
        'applied' => 'Wyświetlanie „:name”',
        'managed' => 'Zaktualizowano widoki',
        'limit_reached' => 'Możesz zapisać maksymalnie :limit widoków dla tej tabeli.',
    ],

    'colors' => [
        'gray' => 'Szary',
        'primary' => 'Główny',
        'success' => 'Sukces',
        'info' => 'Informacja',
        'warning' => 'Ostrzeżenie',
        'danger' => 'Niebezpieczeństwo',
    ],

    'validation' => [
        'unique_name' => 'Masz już widok o tej nazwie dla tej tabeli.',
    ],

];
