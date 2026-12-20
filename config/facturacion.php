<?php

use App\Facturacion\ProveedorSimulado;

/*
| F3-09: facturación electrónica. El proveedor real (Siigo, Alegra, Factus...) se
| elige con el contador; mientras tanto "simulado" genera facturas sin validez.
| Para conectar uno: crear una clase que implemente App\Facturacion\ProveedorFacturacion,
| registrarla aquí y poner FACTURACION_PROVEEDOR=<clave> con sus llaves en el .env.
*/

return [
    'proveedor' => env('FACTURACION_PROVEEDOR', 'simulado'),

    'proveedores' => [
        'simulado' => ProveedorSimulado::class,
    ],

    // Colombia: documento del consumidor final cuando el cliente no da el suyo.
    'consumidor_final' => ['tipo' => 'CC', 'numero' => '222222222222', 'nombre' => 'Consumidor final'],

    // Tipos de documento del cliente (Colombia).
    'tipos_documento' => [
        'CC' => 'Cédula de ciudadanía',
        'CE' => 'Cédula de extranjería',
        'NIT' => 'NIT',
        'PP' => 'Pasaporte',
        'PPT' => 'Permiso por protección temporal',
    ],

    // Responsabilidad fiscal de la empresa (la confirma el contador).
    'regimenes' => [
        'responsable_iva' => 'Responsable de IVA',
        'no_responsable_iva' => 'No responsable de IVA',
        'simple' => 'Régimen simple de tributación',
    ],
];
