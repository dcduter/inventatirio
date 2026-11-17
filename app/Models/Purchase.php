<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    // Cambio por IA
    protected $fillable = [
        'voucher_type',
        'serie',
        'correlative',
        'date',
        'purchase_order_id',
        'supplier_id',
        'warehouse_id',
        'total',
        'observation',
    ];

    // Cambio por IA: corrección de sintaxis agregando punto y coma
    protected $casts = [
        'date' => 'datetime',
    ];

    // relacion uno a muchos inversa

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
/*     
    // relacion uno a muchos inversa

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
    // relacion uno a muchos inversa

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    } */

    // Relacion muchos a muchos polimorfica
    public function products (){


         return $this->morphToMany(Product::class, 'productable')->withPivot('quantity','price','subtotal')->withTimestamps();
       }
    // relacion uno a muchos polimorfica
    public function inventories()
    {
        return $this->morphMany(Inventory::class, 'inventoryable');
    }
    }
