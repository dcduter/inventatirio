<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Quote; // cambio por IA
use App\Models\Sale; // cambio por IA
use Livewire\Component;
use App\Models\Inventory;
use App\Services\KardexService;
use App\Facades\Kardex;
class SaleCreate extends Component
{
     // se define las propiedades de la tabla purchases para crear una compra
    public $voucher_type = 1;
    public $serie = 'F001';
    public $correlative;
    public $date;
    public $quote_id;
    public $customer_id;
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

    public function mount()
    {
        $this->correlative = Quote::max('correlative') + 1;
    }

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
        // cambio por IA: Cargar datos y productos cuando se seleccione una cotización
        if ($property === 'quote_id') {
            // Busca la cotización en la base de datos
            $quote = Quote::find($value);

            // Si existe la cotización, carga sus productos; de lo contrario, limpia el listado
            if ($quote) {

                $this->voucher_type = $quote->voucher_type;
                $this->customer_id = $quote->customer_id;
              //  $this->warehouse_id = $quote->warehouse_id;
                
                $this->products = $quote->products->map(function ($product) {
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
        // cambio por IA: Asignar precio sugerido del producto
        $this->products[] = [
            'id' => $product->id,
            'name' => $product->name,
            'quantity' => 1,
            'price' => $product->price ?? 0,
            'subtotal' => $product->price ?? 0,
        ];
        // limpiar el campo product_id
        $this->reset('product_id');

    }
    public function save()
    {
        // guardar en la base de datos
        // cambio por IA: Validación para venta (customer_id y quote_id)
        $this->validate([
            'voucher_type' => 'required|in:1,2', /* toma le valor de 1 o 2 */
            'serie' => 'required|string|max:10',
            'correlative' => 'required|numeric|max:10',
            'date' => 'nullable|date',
            'customer_id' => 'required|exists:customers,id',
            'quote_id' => 'nullable|exists:quotes,id',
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
            'customer_id' => 'cliente',
            'quote_id' => 'cotizacion',
            'warehouse_id' => 'almacen',
            'total' => 'total',
            'observation' => 'observacion',
            'products' => 'productos',
            'products.*.id' => 'producto',
            'products.*.quantity' => 'cantidad',
            'products.*.price' => 'precio',
        ]);
        // cambio por IA: Creación de la venta en la tabla sales
        $sale = Sale::create([
            'voucher_type' => $this->voucher_type,
            'serie' => $this->serie,
            'correlative' => $this->correlative,
            'date' => $this->date ?? now(),
            'quote_id' => $this->quote_id,
            'customer_id' => $this->customer_id,
            'warehouse_id' => $this->warehouse_id,
            'total' => $this->total,
            'observation' => $this->observation,
        ]);

        /* asignar los productos relacionados a productables */
        // Cambio por IA: comentarios explicativos sobre la asociación polimórfica en la tabla pivote
        foreach ($this->products as $product) {
            // Asocia el producto con la venta insertando un registro en la tabla intermedia (productables)
            $sale->products()->attach($product['id'], [
                'quantity' => $product['quantity'],                     // Cantidad comprada del producto
                'price'    => $product['price'],                        // Precio unitario de compra
                'subtotal' => $product['quantity'] * $product['price'], // Subtotal (cantidad * precio)
            ]);  

                    /*              KARDEX                   */
             // cambio por IA: Comentarios línea por línea del cálculo de saldos para la salida en Kardex
           /*   $lastRecord = Inventory::where('product_id', $product['id']) // Consulta movimientos del producto actual
                    ->where('warehouse_id', $this->warehouse_id)          // Filtra solo por el almacén de la venta
                    ->latest('id')                                        // Ordena del más reciente al más antiguo
                    ->first();                                            // Toma el último registro (saldo actual)
              $lastQuantityBalance = $lastRecord?->quantity_balance ?? 0; // Obtiene la cantidad en stock anterior (0 si no hay registros)
              $lastTotalBalance = $lastRecord?->total_balance ?? 0;       // Obtiene el valor total en stock anterior (0 si no hay registros)
              $lastCostBalance = $lastRecord?->cost_balance ?? 0;       // Obtiene el costo promedio anterior (0 si no hay registros)

              $newQuantityBalance = $lastQuantityBalance - $product['quantity']; // Resta la cantidad vendida al stock anterior
              $newTotalBalance = $lastTotalBalance - ($product['quantity'] * $lastCostBalance); // Resta el valor de la salida al total anterior
              $newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1); // Calcula el nuevo costo promedio (usa 1 si el stock queda en 0 para evitar división por cero)

              $sale->inventories()->create([
                       'detail' => 'Venta',
                    'quantity_out'=> $product['quantity'],
                    'cost_out' => $lastCostBalance,
                    'total_out' => $product['quantity'] * $lastCostBalance,
                    'quantity_balance' => $newQuantityBalance,
                    'cost_balance' => $newCostBalance,
                    'total_balance' => $newTotalBalance,
                    'product_id' => $product['id'],
                    'warehouse_id' => $this->warehouse_id,
              ]); */
              Kardex::registerExit($sale,$product,$this->warehouse_id,'Venta');

        }

        // sesion flash
        // cambio por IA: Mensaje de confirmación y redirección al index de ventas
        session()->flash('swal',[
            'icon' => 'success',
            'title' => 'Bien hecho',
            'text' => 'La venta se ha creado correctamente',
        ]);
        return redirect()->route('admin.sales.index');
    }
    public function render()
    {
        return view('livewire.admin.sale-create');
    }
}
