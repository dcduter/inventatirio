<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    // Cambio por IA
    protected $fillable = [
        'voucher_type',
        'serie',
        'correlative',
        'date',
        'quote_id',
        'customer_id',
        'warehouse_id',
        'total',
        'observation',
    ];

    // cambio por IA: conversión de fecha
    protected $casts = [
        'date' => 'datetime',
    ];

    // Relacion una a muchas inversa
    public function customer(){
        return $this->belongsTo(Customer::class);
    }

        // Relacion muchos a muchos polimorfica
    public function products (){


         return $this->morphToMany(Product::class, 'productable')->withPivot('quantity','price','subtotal')->withTimestamps();
       }

     // relacion uno a muchos polimorfica
     public function inventories ()
     {
        return $this->morphMany(Inventory::class, 'inventoryable');
     }
}
