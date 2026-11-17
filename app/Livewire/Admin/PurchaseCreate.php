<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use Livewire\Component;

class PurchaseCreate extends Component
{
     // se define las propiedades de la tabla purchases para crear una compra
    public $voucher_type = 1;
    public $serie;
    public $correlative;
    public $date;
    public $purchase_order_id;
    public $supplier_id;
    public $warehouse_id;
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

    // public function mount()
    // {
    //     $this->correlative = PurchaseOrder::max('correlative') + 1;
    // }

    /**
     * Cambio por IA: Corrección del ciclo de vida de Livewire.
     * Hook del ciclo de vida de Livewire que se ejecuta automáticamente al actualizar una propiedad.
     *
     * @param string $property Nombre de la propiedad actualizada.
     * @param mixed $value Nuevo valor asignado a la propiedad.
     * @return void
     */
    public function updated($property, $value): void
    {
        if ($property === 'purchase_order_id') {
            // Busca la orden de compra en la base de datos
            $purchaseOrder = PurchaseOrder::find($value);

            // Si existe la orden, carga sus productos; de lo contrario, limpia el listado
            if ($purchaseOrder) {

                $this->voucher_type = $purchaseOrder->voucher_type;
                $this->supplier_id = $purchaseOrder->supplier_id;
              //  $this->warehouse_id = $purchaseOrder->warehouse_id;
                
                $this->products = $purchaseOrder->products->map(function ($product) {
                    // Retorna un arreglo con los datos necesarios del producto y pivote
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'quantity' => $product->pivot->quantity,
                        'price' => $product->pivot->price,
                        'subtotal' => $product->pivot->subtotal,
                    ];
                })->toArray();
            } else {
                $this->products = [];
            }
        }
    }

    public function addProduct()
    {
        // validacion que exista el producto
        $this->validate([
            'product_id' => 'required|exists:products,id',
        ],[],[
            'product_id' => 'producto'
        ]);

        // se pregunta si el producto ya existe en el array products
        // se pasa products en una colleccion
        $existing = collect($this->products)
            ->firstWhere('id', $this->product_id); // filtro por el campo id;
        
        if ($existing) {
          
            $this->dispatch('swal', [
                'icon' => 'warning',
                'title' => 'Producto ya agregado',
                'text' => 'El producto ya se encuentra en la lista',
            ]);// evento de livewire, se escucha desde javascript
            /* MINUTO 39 */
            return;
        }   
        
        // se busca en la base de datos
        $product = Product::find($this->product_id);

        // se agrega dentro de array products
        $this->products[] = [
            'id' => $product->id,
            'name' => $product->name,
            'quantity' => 1,
            'price' => 0,
            'subtotal' => 0,
        ];
        // limpiar el campo product_id
        $this->reset('product_id');

    }
    public function save()
    {
        // guardar en la base de datos
        $this->validate([
            'voucher_type' => 'required|in:1,2', /* toma le valor de 1 o 2 */
            'serie' => 'required|string|max:10',
            'correlative' => 'required|string|max:10',
            'date' => 'nullable|date',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'total' => 'required|numeric',
            'observation' => 'nullable|string|max:255',
            'products' => 'required|array|min:1',
            'products.*.id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:1',
            'products.*.price' => 'required|numeric|min:0',
            
        ],[],[
            'voucher_type' => 'tipo de comprobante',
            'serie' => 'serie',
            'correlative' => 'correlativo',
            'date' => 'fecha',
            'supplier_id' => 'proveedor',
            'purchase_order_id' => 'orden de compra',
            'warehouse_id' => 'almacen',
            'total' => 'total',
            'observation' => 'observacion',
            'products' => 'productos',
            'products.*.id' => 'producto',
            'products.*.quantity' => 'cantidad',
            'products.*.price' => 'precio',
        ]);
        $purchase = Purchase::create([
            'voucher_type' => $this->voucher_type,
            'serie' => $this->serie,
            'correlative' => $this->correlative,
            'date' => $this->date ?? now(),
            'purchase_order_id' => $this->purchase_order_id,
            'supplier_id' => $this->supplier_id,
            'warehouse_id' => $this->warehouse_id,
            'total' => $this->total,
            'observation' => $this->observation,
        ]);

        /* asignar los productos relacionados a productables */
        // Cambio por IA: comentarios explicativos sobre la asociación polimórfica en la tabla pivote
        foreach ($this->products as $product) {
            // Asocia el producto con la orden de compra insertando un registro en la tabla intermedia (productables)
                    $purchase->products()->attach($product['id'], [
                        'quantity' => $product['quantity'],                     // Cantidad comprada del producto
                        'price'    => $product['price'],                        // Precio unitario de compra
                        'subtotal' => $product['quantity'] * $product['price'], // Subtotal (cantidad * precio)
                    ]);  
                
                /*              KARDEX                   */
                $lastRecord = Inventory::where('product_id', $product['id']) // filtrado por el producto
                    ->where('warehouse_id', $this->warehouse_id) // filtrar por producto y almacen
                    ->latest('id') // se ordena por el id
                    ->first();     // obtener el ultimo registro
        
                $lastQuantityBalance = $lastRecord?->quantity_balance ?? 0;  // pregunta si no el null si no le asigna el valor de 0
                $lastTotalBalance = $lastRecord?->total_balance ?? 0; // 

                $newQuantityBalance = $lastQuantityBalance + $product['quantity'];
                $newTotalBalance = $lastTotalBalance + ($product['quantity'] * $product['price']);
                $newCostBalance =  $newTotalBalance / $newQuantityBalance;

                // Inventory::create([
                //     'detail' => 'compra',
                //     'quantity_in' => $product['quantity'],
                //     'cost_in' => $product['price'],
                //     'total_in' => $product['quantity'] * $product['price'],
                //     'quantity_balance' => $newQuantityBalance,
                //     'cost_balance' => $newCostBalance,
                //     'total_balance' => $newTotalBalance,
                //     'product_id' => $product ['id'],
                //     'warehouse_id' => $this->warehouse_id,
                //     'inventoryable_type' => Purchase::class,        // Type of the parent model (Purchase)
                //     'inventoryable_id' => $purchase->id,    

                    
                      
                // ]);

                $purchase->inventories()->create([
                    'detail' => 'compra',
                    'quantity_in'=> $product['quantity'],
                    'cost_in' => $product['price'],
                    'total_in' => $product['quantity'] * $product['price'],
                    'quantity_balance' => $newQuantityBalance,
                    'cost_balance' => $newCostBalance,
                    'total_balance' => $newTotalBalance,
                    'product_id' => $product['id'],
                    'warehouse_id' => $this->warehouse_id,

                ]);
     } 
    
        // sesion flash
        session()->flash('swal',[
            'icon' => 'success',
            'title' => 'Bien hecho',
            'text' => 'La compra se ha creado correctamente',
        ]);
        return redirect()->route('admin.purchases.index');
    }
    public function render()
    {
        return view('livewire.admin.purchase-create');
    }
}
/* munito 15 */