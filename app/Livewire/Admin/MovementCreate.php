<?php

namespace App\Livewire\Admin;

use App\Models\Product;
// use App\Models\Quote;
use App\Models\Movement;
use Livewire\Component;
use App\Models\Inventory;
use App\Services\KardexService;
use App\Facades\Kardex;

class MovementCreate extends Component
{
     // se define las propiedades de la tabla purchases para crear una compra
    public $type = 1;
    public $serie = 'M001';
    public $correlative;
    public $date;
    // public $purchase_order_id;
    public $warehouse_id;
    public $reason_id;
    public $total = 0;
    public $observation;

    // identificar un producto
    public $product_id;

    // relacion con productos
    public $products = [

    ];

    public function boot(){
        // verificar errores de validacion
        $this->withValidator(function ($validator){
            if($validator->fails()){
                $errors = $validator->errors()->toArray(); /* toma todos los errorer, los pasa a un array */

                $html = "<ul class='text-left'>";

                foreach ($errors as $error) {
                    # code...
                    $html .="<li>{$error[0]}</li>";
                }
                $html .="</ul>";

                $this->dispatch('swal', [
                    'icon' => 'error',
                    'title' => 'Error de validación',
                    'html' => $html, 
                ]);

                
            }
        });
    }

    public function mount()
    {
        $this->correlative = Movement::max('correlative') + 1;
    }

    // no hace falta porque se usa wire:key en el blade
    // public function updated($property, $value)
    // {
    //     // se activa cada vez que cambia el valor de una propiedad
    //     if($property == 'type'){
    //         $this->reset('reason_id');
    //     }
        
    // }

    public function addProduct()
    {
        // validacion que exista el producto
        $this->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id', // cambio por IA: corregido nombre de tabla y columna (warehouses,id)
        ],[],[
            'product_id' => 'producto',
            'warehouse_id' => 'almacén', // cambio por IA: nombre amigable para el mensaje de validación
        ]);

        // se pregunta si el producto ya existe en el array products
        // se pasa products en una colleccion
        $existing = collect($this->products)
            ->firstWhere('id', $this->product_id); // filtro por el campo id;
        
        if ($existing) {
          
            $this->dispatch('swal', [
                'icon' => 'warning',
                'title' => 'Producto ya agregado',
                'text' => 'El ya se encuentra en la lista',
            ]);// evento de livewire, se escucha desde javascript
            /* MINUTO 39 */
            return;
        }   
        
        // se busca en la base de datos
        $product = Product::find($this->product_id);
        $lastRecord = Inventory::where('product_id', $product->id)
                ->where('warehouse_id', $this->warehouse_id)
                ->latest('id')
                ->first(); 

        $costBalance = $lastRecord?->cost_balance ?? 0;

        // se agrega dentro de array products
        $this->products[] = [
            'id' => $product->id,
            'name' => $product->name,
            'quantity' => 1,
            'price' => $costBalance,
            'subtotal' => $costBalance,
            
        ];
        // limpiar el campo product_id
        $this->reset('product_id');

    }
    public function save()
    {
        // guardar en la base de datos
        $this->validate([
            'type' => 'required|in:1,2',
            'serie' => 'required|string|max:255',
            'correlative' => 'required|numeric',
            'date' => 'nullable|date',
            'warehouse_id' => 'required|exists:warehouses,id',
            'reason_id' => 'required|exists:reasons,id',
            'total' => 'required|numeric',
            'observation' => 'nullable|string|max:255',
            'products' => 'required|array|min:1', 
            'products.*.quantity' => 'required|numeric|min:1', 
            'products.*.price' => 'required|numeric|min:1',
            

            
        ],[],[
            'type' => 'tipo',
            'serie' => 'serie',
            'correlative' => 'correlativo',
            'date' => 'fecha',
            'reason_id' => 'razon',
            'products' => 'productos',
            'products.*.quantity' => 'cantidad',
            'products.*.price' => 'precio',
            'warehouse_id' => 'almacen',
            'total' => 'total',
            'observation' => 'observacion',
        ]);
        $movement = Movement::create([
            'type' => $this->type,
            'serie' => $this->serie,
            'correlative' => $this->correlative,
            'date' => $this->date ?? now(),
            'warehouse_id' => $this->warehouse_id,
            'total' => $this->total,
            'observation' => $this->observation,
            'reason_id'=> $this->reason_id,
        ]);

        /* asignar los productos relacionados a productables */
        // Cambio por IA: comentarios explicativos sobre la asociación polimórfica en la tabla pivote
        foreach ($this->products as $product) {
            // Asocia el producto con la orden de compra insertando un registro en la tabla intermedia (productables)
            $movement->products()->attach($product['id'], [
                'quantity' => $product['quantity'],                     // Cantidad comprada del producto
                'price'    => $product['price'],                        // Precio unitario de compra
                'subtotal' => $product['quantity'] * $product['price'], // Subtotal (cantidad * precio)
            ]); 
            
            /* $lastRecord = Inventory::where('product_id', $product['id'])
                ->where('warehouse_id', $this->warehouse_id)
                ->latest('id')
                ->first();
            
             $lastQuantityBalance = $lastRecord?->quantity_balance ?? 0;  // pregunta si no el null si no le asigna el valor de 0
             $lastTotalBalance = $lastRecord?->total_balance ?? 0; // 
            //  $lastCostBalance = $lastRecord?->cost_balance ?? 0;   
           

            if ($this->type == 1){  // ingreso
                // el ultimo saldo mas lo que entra
                $newQuantityBalance = $lastQuantityBalance + $product['quantity'];
                // el ultimo saldo mas el subtotal
                $newTotalBalance = $lastTotalBalance + ($product['quantity'] * $product['price']);
                 $newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1);

                
                
                     $movement->inventories()->create([
                       'detail' => 'Ingreso', // cambio por IA: corregido de 'Venta' a 'Ingreso'
                    'quantity_in'=> $product['quantity'],
                    'cost_in' => $product['price'],
                    'total_in' => $product['quantity'] * $product['price'],
                    'quantity_balance' => $newQuantityBalance,
                    'cost_balance' => $newCostBalance,
                    'total_balance' => $newTotalBalance,
                    'product_id' => $product['id'],
                    'warehouse_id' => $this->warehouse_id,
              ]);
                
            }elseif($this->type ==2){ // egreso
                // se resta el saldo de cantidad
                $newQuantityBalance = $lastQuantityBalance - $product['quantity'];
                // se resta el subtotal
                $newTotalBalance = $lastTotalBalance - ($product['quantity'] * $product['price']);
                
                $newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1);

                     $movement->inventories()->create([
                       'detail' => 'Salida', // cambio por IA: corregido de 'Venta' a 'Salida'
                    'quantity_out'=> $product['quantity'],
                    'cost_out' => $product['price'],
                    'total_out' => $product['quantity'] * $product['price'],
                    'quantity_balance' => $newQuantityBalance,
                    'cost_balance' => $newCostBalance,
                    'total_balance' => $newTotalBalance,
                    'product_id' => $product['id'],
                    'warehouse_id' => $this->warehouse_id,
              ]);
            } */

              if($this->type == 1){
                Kardex::registerEntry($movement, $product, $this->warehouse_id, 'Movimiento de entrada');
              }elseif($this->type == 2){
                Kardex::registerExit($movement, $product, $this->warehouse_id, 'Movimiento de salida');
              } 
   
        }

        // sesion flash
        session()->flash('swal',[
            'icon' => 'success',
            'title' => 'Bien hecho',
            'text' => 'La operacion se ha creado correctamente',
        ]);
        return redirect()->route('admin.movements.index');
    }
    public function render()
    {
        return view('livewire.admin.movement-create');
    }
}
