<?php

return [
    'file_upload' => [
        'placeholder' => 'Aucun fichier',
        'actions' => ['download' => ['label' => 'Télécharger'], 'open' => ['label' => 'Ouvrir dans un nouvel onglet']],
        'editor' => ['label' => "Éditeur d'image"],
    ],
    'select' => [
        'actions' => ['clear' => ['label' => 'Effacer la sélection'], 'remove_option' => ['label' => 'Retirer :label']],
        'error_message' => "Les options n'ont pas pu être chargées. Réessayez.",
        'required_description' => 'Choisissez une option.',
        'search_label' => 'Rechercher',
    ],
    'date_time_picker' => [
        'month_select' => ['label' => 'Mois'],
        'year_input' => ['label' => 'Année'],
        'hour_input' => ['label' => 'Heure'],
        'minute_input' => ['label' => 'Minute'],
        'second_input' => ['label' => 'Seconde'],
    ],
];
