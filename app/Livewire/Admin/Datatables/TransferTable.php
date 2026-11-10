<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Transfer;
use Illuminate\Database\Eloquent\Builder; // Cambio por IA: Importación de Builder para evitar error de compatibilidad
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class TransferTable extends DataTableComponent
{
    // cambio por IA: Cambiado Movement::class por Transfer::class
    protected $model = Transfer::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
        // $this->setAdditionalSelects(['purchase_orders.id']);
    }

    public function columns(): array
    {
        return [
            Column::make("Id", "id")
                ->sortable(),
            // cambio por IA: 'Fecha' en español y formateo seguro con Carbon
            Column::make("Fecha", "date")
                ->sortable()
                ->format(fn($value) => $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : '-'), 
            Column::make("Serie","serie")
                ->sortable(),
            Column::make("Correlativo","correlative")
                ->sortable(),
           
            // cambio por IA: Se cambia 'supplier' por 'customer' ya que las cotizaciones pertenecen a clientes
            Column::make("Almacen Origen", "originWarehouse.name")
                ->sortable(),
            Column::make("Almacen Destino", "destinationWarehouse.name")
                ->sortable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => '$ ' . number_format($value, 2, ',', '.' )),
            Column::make('Acciones')
                ->label(function($row){
                    
                    return view('admin.transfers.actions', [
                        'transfer' => $row,
                    ]);
                })
            
        ];
    }
    
    
    public function builder(): Builder
    {
        // cambio por IA: Movimiento no tiene 'customer', se cargan 'warehouse' y 'reason'
        return Transfer::query()
                      ->with(['originWarehouse', 'destinationWarehouse']);

    }
    
}
