<?php

namespace App\Livewire\Admin;

use App\Models\Product;
// use App\Models\Quote;
use App\Models\Movement;
use App\Models\Transfer;
use App\Facades\Kardex;

use Livewire\Component;

class TransferCreate extends Component
{
     // se define las propiedades de la tabla purchases para crear una compra
    public $serie = 'T001';
    public $correlative;
    public $date;
    public $origin_warehouse_id; // cambio por IA: corregido de 'origen' a 'origin' para coincidir con la validación y la BD
    public $destination_warehouse_id;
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
        $this->correlative = Transfer::max('correlative') + 1;
    }

    // cambio por IA: Resetea el almacén de destino si coincide con el nuevo origen seleccionado
    public function updatedOriginWarehouseId($value)
    {
        if ($this->destination_warehouse_id == $value) {
            $this->reset('destination_warehouse_id');
        }
    }

    public function addProduct()
    {
        // validacion que exista el producto
        $this->validate([
            'product_id' => 'required|exists:products,id',
            'origin_warehouse_id' => 'required|exists:warehouses,id',
           // 'destination_warehouse_id' => 'required|exists:warehouses,id|different:origin_warehouse_id',
           
        ],[],[
            'product_id' => 'producto',
            'origin_warehouse_id' => 'almacen de origen',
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

        $lastRecord = Kardex::getLastRecord(
            $product->id,
            $this->origin_warehouse_id
        );

        // se agrega dentro de array products
        $this->products[] = [
            'id' => $product->id,
            'name' => $product->name,
            'quantity' => 1,
            'price' => $lastRecord['cost'],
            'subtotal' => $lastRecord['cost'],
        ];
        // limpiar el campo product_id
        $this->reset('product_id');

    }
    public function save()
    {
        // guardar en la base de datos
        $this->validate([
            'serie' => 'required|string|max:255',
            'correlative' => 'required|numeric',
            'date' => 'nullable|date',
            'origin_warehouse_id' => 'required|exists:warehouses,id',
            'destination_warehouse_id' => 'required|different:origin_warehouse_id|exists:warehouses,id',
            'total' => 'required|numeric',
            'observation' => 'nullable|string|max:255',
            'products' => 'required|array|min:1', 
            'products.*.quantity' => 'required|numeric|min:1', 
            'products.*.price' => 'required|numeric|min:1',
            

            
        ],[],[
            'serie' => 'serie',
            'correlative' => 'correlativo',
            'date' => 'fecha',
            'products' => 'productos',
            'products.*.quantity' => 'cantidad',
            'products.*.price' => 'precio',
            'origin_warehouse_id' => 'almacen de origen',
            'destination_warehouse_id' => 'almacen de destino',
            'total' => 'total',
            'observation' => 'observacion',
        ]);
        $transfer = Transfer::create([
            'serie' => $this->serie,
            'correlative' => $this->correlative,
            'date' => $this->date ?? now(),
            'origin_warehouse_id' => $this->origin_warehouse_id,
            'destination_warehouse_id' => $this->destination_warehouse_id,
            'total' => $this->total,
            'observation' => $this->observation,
        ]);

        /* asignar los productos relacionados a productables */
        // Cambio por IA: comentarios explicativos sobre la asociación polimórfica en la tabla pivote
        foreach ($this->products as $product) {
            // Asocia el producto con la orden de compra insertando un registro en la tabla intermedia (productables)
            $transfer->products()->attach($product['id'], [
                'quantity' => $product['quantity'],                     // Cantidad comprada del producto
                'price'    => $product['price'],                        // Precio unitario de compra
                'subtotal' => $product['quantity'] * $product['price'], // Subtotal (cantidad * precio)
            ]);  

            Kardex::registerExit(
                $transfer,
                $product,
                $this->origin_warehouse_id,
                "Transferencia"
            );

             Kardex::registerEntry(
                $transfer,
                $product,
                $this->destination_warehouse_id,
                "Transferencia"
            );     
        }

        // sesion flash
        session()->flash('swal',[
            'icon' => 'success',
            'title' => 'Bien hecho',
            'text' => 'La transferencia se ha creado correctamente',
        ]);
        return redirect()->route('admin.transfers.index');
    }
    public function render()
    {
        return view('livewire.admin.transfer-create');
    }
}
