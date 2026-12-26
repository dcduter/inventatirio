<?php

namespace App\Services;

use App\Models\Inventory;

class KardexService {

    /**
     * Obtiene el último registro del Kardex para un producto y almacén específicos.
     *
     * @param int $productId ID del producto.
     * @param int $warehouseId ID del almacén.
     * @return array{quantity: int|float, cost: int|float, total: int|float, date: mixed}
     */
    public function getLastRecord($productId, $warehouseId): array
    {
        // traer el ultimo servicio del kardex
        /*              KARDEX                   */
        $lastRecord = Inventory::where('product_id', $productId) // filtrado por el producto
            ->where('warehouse_id', $warehouseId) // filtrar por producto y almacen
            ->latest('id') // se ordena por el id
            ->first();

        // cambio por IA: se corrigieron los nombres de columnas reales en inventories (*_balance)
        return [
            'quantity' => $lastRecord?->quantity_balance ?? 0,
            'cost' => $lastRecord?->cost_balance ?? 0,
            'total' => $lastRecord?->total_balance ?? 0,
            'date' => $lastRecord?->created_at ?? null,
        ];
    }

    /**
     * Registra una entrada de mercancía en el Kardex y recalcula el costo promedio ponderado.
     *
     * @param \Illuminate\Database\Eloquent\Model $model Modelo origen (Purchase, Movement, Transfer).
     * @param array $product Datos del producto (id, quantity, price).
     * @param int $warehouseId ID del almacén.
     * @param string $detail Descripción del movimiento.
     * @return void
     */
    public function registerEntry($model, array $product, $warehouseId, $detail): void
    {
        $lastRecord = $this->getLastRecord($product['id'], $warehouseId);

        $newQuantityBalance = $lastRecord['quantity'] + $product['quantity'];
        $newTotalBalance = $lastRecord['total'] + ($product['quantity'] * $product['price']);
        // cambio por IA: protección contra división por cero
        $newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1);

        $model->inventories()->create([
            'detail' => $detail, // cambio por IA: usa el parámetro $detail en lugar de 'compra' fijo
            'quantity_in' => $product['quantity'],
            'cost_in' => $product['price'],
            'total_in' => $product['quantity'] * $product['price'],
            'quantity_balance' => $newQuantityBalance,
            'cost_balance' => $newCostBalance,
            'total_balance' => $newTotalBalance,
            'product_id' => $product['id'],
            'warehouse_id' => $warehouseId,
        ]);

        Product::where('id', $product['id'])
            ->increment('stock', $product['quantity']);
    }

    /**
     * Registra una salida de mercancía en el Kardex valuada al costo promedio actual.
     *
     * @param \Illuminate\Database\Eloquent\Model $model Modelo origen (Sale, Movement, Transfer).
     * @param array $product Datos del producto (id, quantity, price).
     * @param int $warehouseId ID del almacén.
     * @param string $detail Descripción del movimiento.
     * @return void
     */
    public function registerExit($model, array $product, $warehouseId, $detail): void
    {
        $lastRecord = $this->getLastRecord($product['id'], $warehouseId);

        $newQuantityBalance = $lastRecord['quantity'] - $product['quantity'];
        // cambio por IA: la salida se descuenta al costo promedio actual ($lastRecord['cost']), no al precio de venta
        $newTotalBalance = $lastRecord['total'] - ($product['quantity'] * $lastRecord['cost']);
        $newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1);

        // cambio por IA: usa $detail y registra en columnas *_out con el costo promedio
        $model->inventories()->create([
            'detail' => $detail,
            'quantity_out' => $product['quantity'],
            'cost_out' => $lastRecord['cost'],
            'total_out' => $product['quantity'] * $lastRecord['cost'],
            'quantity_balance' => $newQuantityBalance,
            'cost_balance' => $newCostBalance,
            'total_balance' => $newTotalBalance,
            'product_id' => $product['id'],
            'warehouse_id' => $warehouseId,
        ]);
          Product::where('id', $product['id'])
            ->decrement('stock', $product['quantity']);
    }
}
