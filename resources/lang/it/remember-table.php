<?php

return [

    'button' => [
        'label' => 'Viste',
        'modified' => ':name (modificata)',
    ],

    'actions' => [
        'revert' => 'Ripristina la vista salvata',
        'save_copy' => 'Salva come mia copia',
        'save' => 'Salva come nuova vista',
        'save_submit' => 'Salva vista',
        'update' => 'Aggiorna vista corrente',
        'manage' => 'Gestisci viste',
        'manage_submit' => 'Salva modifiche',
        'reset' => 'Reimposta tabella',
    ],

    'modals' => [
        'save' => [
            'heading' => 'Salva vista',
            'description' => 'Salva i filtri, la ricerca, l’ordinamento, il raggruppamento e le colonne correnti.',
        ],
        'update' => [
            'heading' => 'Aggiornare ":name"?',
            'description' => 'La vista verrà sostituita con le impostazioni correnti della tabella.',
        ],
        'manage' => [
            'heading' => 'Gestisci viste',
        ],
    ],

    'fields' => [
        'icon' => 'Icona',
        'color' => 'Colore',
        'copy_name' => ':name (copia)',
        'name' => 'Nome',
        'is_default' => 'Vista predefinita',
        'is_public' => 'Condividi con tutti',
        'is_public_help' => 'Gli altri utenti possono applicare questa vista, ma solo tu puoi modificarla.',
    ],

    'badges' => [
        'default' => 'Predefinita',
        'shared' => 'Condivisa',
        'preset' => 'Preimpostata',
    ],

    'notifications' => [
        'saved' => 'Vista ":name" salvata',
        'updated' => 'Vista ":name" aggiornata',
        'applied' => 'Visualizzazione di ":name"',
        'managed' => 'Viste aggiornate',
        'limit_reached' => 'Puoi salvare fino a :limit viste per questa tabella.',
    ],

    'colors' => [
        'gray' => 'Grigio',
        'primary' => 'Principale',
        'success' => 'Successo',
        'info' => 'Informazione',
        'warning' => 'Avviso',
        'danger' => 'Pericolo',
    ],

    'validation' => [
        'unique_name' => 'Hai già una vista con questo nome per questa tabella.',
    ],

];
