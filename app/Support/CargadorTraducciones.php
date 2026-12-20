<?php

namespace App\Support;

use Illuminate\Translation\FileLoader;

/**
 * F3-02: Laravel no usa el idioma de respaldo para los textos JSON: con
 * es_CO solo leería lang/es_CO.json y todo lo demás saldría con la clave.
 * Este cargador une lang/es.json (base) con la variante del país, así las
 * variantes solo traen los textos que cambian. es_PE, sin archivo, usa es.json.
 */
class CargadorTraducciones extends FileLoader
{
    /** Conserva las rutas JSON y los namespaces que ya registraron los paquetes. */
    public function desde(FileLoader $original): static
    {
        $this->jsonPaths = array_values(array_unique(array_merge($this->jsonPaths, $original->jsonPaths())));
        foreach ($original->namespaces() as $namespace => $ruta) {
            $this->addNamespace($namespace, $ruta);
        }

        return $this;
    }

    protected function loadJsonPaths($locale)
    {
        $propios = parent::loadJsonPaths($locale);

        $base = strstr($locale, '_', true);
        if ($base === false || $base === '') {
            return $propios;
        }

        return array_merge(parent::loadJsonPaths($base), $propios);
    }
}
