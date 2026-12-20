<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Exceptions\CuponInvalido;
use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Dinero;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cupon extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'cupones';

    protected static array $bitacoraSilenciar = ['usos_actuales'];

    protected $table = 'cupones';

    protected $fillable = [
        'codigo', 'descripcion', 'tipo', 'valor', 'monto_minimo', 'descuento_maximo',
        'usos_maximos', 'usos_actuales', 'valido_desde', 'valido_hasta',
        'solo_primer_pedido', 'activo',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'monto_minimo' => 'decimal:2',
        'descuento_maximo' => 'decimal:2',
        'valido_desde' => 'date',
        'valido_hasta' => 'date',
        'solo_primer_pedido' => 'boolean',
        'activo' => 'boolean',
    ];

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /**
     * Valida si el cupón puede usarse con ese subtotal y cliente y devuelve el
     * descuento. Si no se puede, lanza CuponInvalido con el motivo.
     * Para aplicarlo de verdad usa App\Services\CuponService::aplicar().
     */
    public function calcularDescuento(float $subtotal, ?Cliente $cliente = null): float
    {
        if (! $this->activo) {
            throw new CuponInvalido(__('El cupón no está activo.'));
        }

        // Las fechas del cupón son días del negocio, no de UTC.
        $hoy = Formato::ahora()->toDateString();
        if ($this->valido_desde && $hoy < $this->valido_desde->toDateString()) {
            throw new CuponInvalido(__('El cupón aún no es válido (desde el :fecha).', ['fecha' => $this->valido_desde->format('d/m/Y')]));
        }
        if ($this->valido_hasta && $hoy > $this->valido_hasta->toDateString()) {
            throw new CuponInvalido(__('El cupón venció el :fecha.', ['fecha' => $this->valido_hasta->format('d/m/Y')]));
        }
        if ($this->usos_maximos !== null && $this->usos_actuales >= $this->usos_maximos) {
            throw new CuponInvalido(__('El cupón ya alcanzó su límite de usos.'));
        }
        if (round($subtotal, 2) < (float) $this->monto_minimo) {
            throw new CuponInvalido(__('Este cupón pide un subtotal mínimo de :monto.', ['monto' => Dinero::formato($this->monto_minimo)]));
        }
        if ($this->solo_primer_pedido) {
            if (! $cliente) {
                throw new CuponInvalido(__('Este cupón es solo para el primer pedido: elige el cliente.'));
            }
            // Los pedidos cancelados no cuentan como "pedido anterior".
            if ($cliente->pedidos()->where('estado', '!=', EstadoPedido::Cancelado->value)->exists()) {
                throw new CuponInvalido(__('Este cupón es solo para el primer pedido del cliente.'));
            }
        }

        $descuento = $this->tipo === 'porcentaje'
            ? round($subtotal * ((float) $this->valor / 100), 2)
            : (float) $this->valor;

        if ($this->descuento_maximo) {
            $descuento = min($descuento, (float) $this->descuento_maximo);
        }

        return round(min($descuento, $subtotal), 2);
    }
}
