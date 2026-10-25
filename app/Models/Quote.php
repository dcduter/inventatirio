<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Quote extends Model
{
    // cambio por IA: Atributos asignables masivamente
    protected $fillable = [
        'voucher_type',
        'serie',
        'correlative',
        'date',
        'customer_id',
        'total',
        'observation',
    ];

    /**
     * cambio por IA: Define las conversiones automáticas de atributos.
     *
     * @return array<string, string> Arreglo de atributos y sus tipos de casteo.
     */
    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'total' => 'decimal:2',
        ];
    }

    /**
     * cambio por IA: Obtiene el cliente asociado a la cotización.
     *
     * @return BelongsTo Relación inversa de pertenencia con el modelo Customer.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * cambio por IA: Relación muchos a muchos polimórfica con los productos cotizados.
     *
     * @return MorphToMany Relación polimórfica que incluye los campos de pivote quantity, price y subtotal.
     */
    public function products(): MorphToMany
    {
        return $this->morphToMany(Product::class, 'productable')
            ->withPivot('quantity', 'price', 'subtotal')
            ->withTimestamps();
    }
}
