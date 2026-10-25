<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder; // Cambio por IA: Importación correcta del Builder de Eloquent
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class PurchaseTable extends DataTableComponent
{
    protected $model = Purchase::class;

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
            Column::make("Serie","serie")
                ->sortable(),
            Column::make("Correlativo","correlative")
                ->sortable(),
           
            Column::make("Document", "supplier.document_number")
                ->sortable(),
            Column::make("Razon Social", "supplier.name")
                ->sortable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => '$ ' . number_format($value, 2, ',', '.' )),
            Column::make('Acciones')
                ->label(function ($row) {
                    // Cambio por IA: corregido hacia la vista de acciones de compras
                    return view('admin.purchases.actions', [
                        'purchase' => $row,
                    ]);
                }),
            
        ];
    }

    public function builder(): Builder
    {
        return Purchase::query()
                      ->with(['supplier']);
    }
}
