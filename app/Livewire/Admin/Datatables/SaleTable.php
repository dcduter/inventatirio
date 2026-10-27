<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

// cambio por IA: Tabla de ventas con livewire-tables
class SaleTable extends DataTableComponent
{
    protected $model = Sale::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
    }

    public function columns(): array
    {
        return [
            Column::make("Id", "id")
                ->sortable(),
            Column::make("Date", "date")
                ->sortable()
                ->format(fn($value) => $value ? $value->format('Y-m-d') : '-'), 
            Column::make("Serie", "serie")
                ->sortable(),
            Column::make("Correlativo", "correlative")
                ->sortable(),
            Column::make("Documento", "customer.document_number")
                ->sortable(),
            Column::make("Cliente", "customer.name")
                ->sortable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => '$ ' . number_format($value, 2, ',', '.' )),
            Column::make('Acciones')
                ->label(function($row){
                    return view('admin.sales.actions', [
                        'sale' => $row,
                    ]);
                })
        ];
    }
    
    public function builder(): Builder
    {
        return Sale::query()
                      ->with(['customer']);
    }
}
