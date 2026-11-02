<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Movement;
use Illuminate\Database\Eloquent\Builder; // Cambio por IA: Importación de Builder para evitar error de compatibilidad
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class MovementTable extends DataTableComponent
{
    protected $model = Movement::class;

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
             Column::make("Date", "date")
                ->sortable()
                ->format(fn($value) => $value->format('Y-m-d')), 
            Column::make("Tipo", "type")
                ->sortable()
                ->format(
                    fn($value) => match ($value){
                        1 => 'Ingreso',
                        2 => 'Salida',
                        default => 'Desconocido',
                    }
                ),
            Column::make("Serie","serie")
                ->sortable(),
            Column::make("Correlativo","correlative")
                ->sortable(),
           
            // cambio por IA: Se cambia 'supplier' por 'customer' ya que las cotizaciones pertenecen a clientes
            Column::make("Almacen", "warehouse.name")
                ->sortable(),
            Column::make("Motivo", "reason.name")
                ->sortable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => '$ ' . number_format($value, 2, ',', '.' )),
            Column::make('Acciones')
                ->label(function($row){
                    // cambio por IA: Usa la vista de movimientos en vez de cotizaciones
                    return view('admin.movements.actions', [
                        'movement' => $row,
                    ]);
                })
            
        ];
    }
    
    
    public function builder(): Builder
    {
        // cambio por IA: Movimiento no tiene 'customer', se cargan 'warehouse' y 'reason'
        return Movement::query()
                      ->with(['warehouse', 'reason']);

    }
    
}
