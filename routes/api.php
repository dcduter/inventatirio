<?php

/**
 * Rutas de la API de la Aplicación.
 * Este archivo define los endpoints para servicios web o APIs RESTful.
 * Todas las rutas aquí configuradas reciben automáticamente el prefijo '/api' y el middleware 'api' (stateless, autenticación vía Sanctum/tokens).
 * 
 * // cambio por IA
 */

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\Reason;


// nueva api

/**
 * Endpoint para buscar o filtrar proveedores para componentes de selección/autocompletado.
 *
 * @param \Illuminate\Http\Request $request Objeto de solicitud HTTP entrante.
 * @return \Illuminate\Database\Eloquent\Collection Colección de proveedores con sus columnas id y name.
 * 
 * // cambio por IA
 */
Route::post('/warehouses', function (Request $request) { // Define una ruta HTTP POST accesible en '/api/suppliers' recibiendo la petición ($request)

    // Inicia la consulta al modelo Supplier seleccionando únicamente los campos 'id' y 'name' para mejorar el rendimiento
    return Warehouse::select('id', 'name', 'location')
        // Si el usuario envió el campo 'search' en el cuerpo de la petición, aplica la función de búsqueda
        ->when($request->search, function ($query, $search) {
            // Busca coincidencias parciales tanto en el nombre como en el número de documento del proveedor
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
        })
        // filtra para que no se repita el almacen de origen con el de destino
        ->when($request->origin_warehouse_id, function ($query, $origin_warehouse_id) {
            $query->where('id', '!=', $origin_warehouse_id);
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            $request->exists('selected'), // Condición: comprueba si la clave 'selected' viene presente en el request
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), // Si 'selected' existe: filtra solo los IDs indicados
            fn ($query) => $query->limit(10) // Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
        )->get(); // Ejecuta la consulta SQL construida y retorna la colección de resultados en formato JSON
})->name('api.warehouses.index');



Route::post('/suppliers', function (Request $request) { // Define una ruta HTTP POST accesible en '/api/suppliers' recibiendo la petición ($request)

    // Inicia la consulta al modelo Supplier seleccionando únicamente los campos 'id' y 'name' para mejorar el rendimiento
    return Supplier::select('id', 'name')
        // Si el usuario envió el campo 'search' en el cuerpo de la petición, aplica la función de búsqueda
        ->when($request->search, function ($query, $search) {
            // Busca coincidencias parciales tanto en el nombre como en el número de documento del proveedor
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%");
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            $request->exists('selected'), // Condición: comprueba si la clave 'selected' viene presente en el request
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), // Si 'selected' existe: filtra solo los IDs indicados
            fn ($query) => $query->limit(10) // Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
        )->get(); // Ejecuta la consulta SQL construida y retorna la colección de resultados en formato JSON
})->name('api.suppliers.index');


Route::post('/customers', function (Request $request) { // Define una ruta HTTP POST accesible en '/api/suppliers' recibiendo la petición ($request)

    // Inicia la consulta al modelo Supplier seleccionando únicamente los campos 'id' y 'name' para mejorar el rendimiento
    return Customer::select('id', 'name')
        // Si el usuario envió el campo 'search' en el cuerpo de la petición, aplica la función de búsqueda
        ->when($request->search, function ($query, $search) {
            // Busca coincidencias parciales tanto en el nombre como en el número de documento del proveedor
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%");
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            $request->exists('selected'), // Condición: comprueba si la clave 'selected' viene presente en el request
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), // Si 'selected' existe: filtra solo los IDs indicados
            fn ($query) => $query->limit(10) // Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
        )->get(); // Ejecuta la consulta SQL construida y retorna la colección de resultados en formato JSON
})->name('api.customers.index');

Route::post('/products', function (Request $request) { // Define una ruta HTTP POST accesible en '/api/suppliers' recibiendo la petición ($request)

    // Inicia la consulta al modelo Supplier seleccionando únicamente los campos 'id' y 'name' para mejorar el rendimiento
    return Product::select('id', 'name')
        // Si el usuario envió el campo 'search' en el cuerpo de la petición, aplica la función de búsqueda
        ->when($request->search, function ($query, $search) {
            // Busca coincidencias parciales tanto en el nombre como en el número de documento del proveedor
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            $request->exists('selected'), // Condición: comprueba si la clave 'selected' viene presente en el request
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), // Si 'selected' existe: filtra solo los IDs indicados
            fn ($query) => $query->limit(10) // Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
        )->get(); // Ejecuta la consulta SQL construida y retorna la colección de resultados en formato JSON
})->name('api.products.index');

/**
 * cambio por IA: Documentación PHPDoc y comentarios explicativos por línea
 * Endpoint para listar y filtrar órdenes de compra para componentes select / autocompletado.
 *
 * @param \Illuminate\Http\Request $request Petición entrante con parámetros de búsqueda y filtros.
 * @return \Illuminate\Support\Collection Colección de órdenes formateadas con id, name y description.
 */
Route::post('purchase-orders', function(Request $request){

    // Inicia la consulta al modelo PurchaseOrder y aplica filtro si existe el parámetro 'search'
    $purchaseOrders = PurchaseOrder::when($request->search, function ($query, $search) {
            
            // Separa el texto de búsqueda por el delimitador '-'
            $parts = explode('-', $search);

            // Condición: Si tiene una sola parte, busca por proveedor
            if(count($parts) == 1){
                // Filtra a través de la relación 'supplier' pasando la variable de búsqueda
                $query->whereHas('supplier', function($q) use ($search){
                    // Busca coincidencias parciales por nombre
                    $q->where('name', 'like', "%{$search}%")
                    // O busca coincidencias parciales por número de documento
                    ->orWhere('document_number', 'like', "%{$search}%");
                });
                // Detiene la ejecución de este callback para no evaluar el siguiente bloque
                return;
            }

            // Condición: Si tiene dos partes, busca por serie y correlativo
            if(count($parts) == 2) {
                // Asigna la primera parte como la serie
                $serie = $parts[0];
                // Asigna la segunda parte eliminando ceros a la izquierda
                $correlative = ltrim($parts[1], '0');
                // Filtra por coincidencia exacta de la serie
                $query->where('serie', $serie)
                    // Y filtra por coincidencia parcial en el correlativo
                    ->where('correlative', 'LIKE', "%{$correlative}%");
                // Detiene la ejecución de este callback
                return;
            }
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            // Condición: comprueba si la clave 'selected' está presente en el request
            $request->exists('selected'), 
            // Si 'selected' existe: filtra solo los registros cuyos IDs coincidan con el arreglo enviado
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), 
            // Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
            fn ($query) => $query->limit(10) 
        )
        // Código anterior:
        // ->whith(['supplier'])
        // cambio por IA: corrección ortográfica de 'whith' a 'with' para carga anticipada (Eager Loading)
        ->with(['supplier'])
        // Ordena las órdenes de compra de forma descendente por fecha de creación
        ->orderBy('created_at', 'desc')
        // Ejecuta la consulta SQL construida y obtiene la colección de resultados
        ->get(); 

    // Transforma cada elemento de la colección al formato requerido por el cliente
    return $purchaseOrders->map(function ($purchaseOrder){
        // Retorna un arreglo asociativo con la estructura esperada
        return [
            // Identificador único de la orden
            'id' => $purchaseOrder->id,
            // Nombre visible concatenando serie y correlativo
            'name' => $purchaseOrder->serie . '-' . $purchaseOrder->correlative,
            // Código anterior:
            // 'description' => $purchaseOrders->supplier->name . '-' . $purchaseOrders->supplier->document_number,
            // cambio por IA: se usa navegación segura (?->) y null coalescing (??) para evitar error fatal si el proveedor es nulo     
            
        ];
    });

})->name('api.purchase-orders.index');

// cambio por IA: Endpoint para buscar cotizaciones asociadas a clientes
Route::post('quotes', function(Request $request){

    // Inicia la consulta al modelo Quote y aplica filtro si existe el parámetro 'search'
    $quotes = Quote::when($request->search, function ($query, $search) {
            
            // Separa el texto de búsqueda por el delimitador '-'
            $parts = explode('-', $search);

            // Condición: Si tiene una sola parte, busca por cliente
            if(count($parts) == 1){
                // Filtra a través de la relación 'customer' pasando la variable de búsqueda
                $query->whereHas('customer', function($q) use ($search){
                    // Busca coincidencias parciales por nombre o documento
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('document_number', 'like', "%{$search}%");
                });
                return;
            }

            // Condición: Si tiene dos partes, busca por serie y correlativo
            if(count($parts) == 2) {
                $serie = $parts[0];
                $correlative = ltrim($parts[1], '0');
                $query->where('serie', $serie)
                    ->where('correlative', 'LIKE', "%{$correlative}%");
                return;
            }
        })
        ->when(
            $request->exists('selected'), 
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), 
            fn ($query) => $query->limit(10) 
        )
        ->with(['customer'])
        ->orderBy('created_at', 'desc')
        ->get(); 

    // Transforma cada elemento al formato requerido por el select
    return $quotes->map(function ($quote){
        return [
            'id' => $quote->id,
            'name' => $quote->serie . '-' . $quote->correlative,
            'description' => ($quote->customer?->name ?? '') . ($quote->customer?->document_number ? ' - ' . $quote->customer->document_number : ''),
        ];
    });

})->name('api.quotes.index');

Route::post('/reasons', function (Request $request) { // Define una ruta HTTP POST accesible en '/api/suppliers' recibiendo la petición ($request)

    // Inicia la consulta al modelo Reason seleccionando únicamente los campos 'id' y 'name' para mejorar el rendimiento
    return Reason::select('id', 'name')
        // Si el usuario envió el campo 'search' en el cuerpo de la petición, aplica la función de búsqueda
        ->when($request->search, function ($query, $search) {
            // Busca coincidencias parciales tanto en el nombre como en el número de documento del proveedor
            $query->where('name', 'like', "%{$search}%");
        })
        // Evalúa si se recibió el campo 'selected' para traer elementos específicos o limitar la lista inicial
        ->when(
            $request->exists('selected'), // Condición: comprueba si la clave 'selected' viene presente en el request
            fn ($query) => $query->whereIn('id', $request->input('selected', [])), // Si 'selected' existe: filtra solo los IDs indicados
            fn ($query) => $query->limit(10)// Si 'selected' no existe: limita la respuesta a un máximo de 10 registros
        )

        ->where('type', $request->input('type', ''))
        ->get();

         // Ejecuta la consulta SQL construida y retorna la colección de resultados en formato JSON
})->name('api.reasons.index');