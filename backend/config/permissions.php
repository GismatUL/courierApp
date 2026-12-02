<?php

use App\Shared\Support\Permissions;

/*
| Permission rows for modules that are not built yet (spec §9.1). When a module is built, its rows move
| to app/Modules/<Name>/permissions.php. Keys stay exactly as in sistem.kuryer.net, typos included
| ("menually", "summery", "assing", "deliverd"), because both systems must share them (spec §13.1.4).
*/

return [
    'modules' => [
        'todo' => ['label' => 'Ediləcək işlər', 'keys' => Permissions::crud('todo')],
    ],
];
