<?php

/*
| F4-09 / F2-07: aislamiento entre empresas.
|
| Todavía no hay empresas (llegan en la fase 2: tabla empresas, empresa_id y
| global scope). Estas pruebas quedan anotadas como pendientes para que la
| fase 2 no se cierre sin escribirlas.
*/

it('la empresa A no ve los pedidos, clientes ni productos de la B en la web')->todo();
it('la empresa A no ve los datos de la B por la API')->todo();
it('un registro nuevo queda con la empresa del usuario que lo crea')->todo();
it('abrir por URL un registro de otra empresa responde 404')->todo();
it('los roles y permisos son por empresa')->todo();
