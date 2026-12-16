<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movement extends Model
{
    // Cambio por IA
    protected $fillable = [
        'type',
        'serie',
        'correlative',
        'date',
        'warehouse_id',
        'total',
        'observation',
        'reason_id',
    ];

    protected $casts = [
        'date' => 'datetime'
    ];

    // uno a muchos inversa
    public function warehouse() {
        return $this->belongsTo(Warehouse::class);
    }

    // uno a muchos inversa
    public function reason() {
        return $this->belongsTo(Reason::class);
    }
        // Relacion muchos a muchos polimorfica
    public function products (){


         return $this->morphToMany(Product::class, 'productable')->withPivot('quantity','price','subtotal')->withTimestamps();
       }
       // relacion de uno a muchos polimorfica
    public function inventories (){
        return $this->morphMany(Inventory::class, 'inventoryable'); // cambio por IA: corregido 'morpMany' por 'morphMany'
    }
}
