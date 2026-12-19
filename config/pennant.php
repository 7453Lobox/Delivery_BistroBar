<?php

/*
| Laravel Pennant (F2-08): módulos por empresa.
|
| Driver "array": Pennant solo recuerda el resultado durante la petición. La
| verdad está en planes, plan_modulo y empresa_modulo (ver Empresa::
| modulosActivos); con el driver "database" Pennant guardaría su propia
| copia y habría que borrarla en cada cambio de plan. No se usa la tabla
| `features`.
*/

return [

    'default' => env('PENNANT_STORE', 'array'),

    'stores' => [

        'array' => [
            'driver' => 'array',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => null,
            'table' => 'features',
        ],

    ],
];
