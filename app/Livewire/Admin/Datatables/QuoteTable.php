<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Builder; // Cambio por IA: Importación de Builder para evitar error de compatibilidad
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class QuoteTable extends DataTableComponent
{
    protected $model = Quote::class;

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
           
            // cambio por IA: Se cambia 'supplier' por 'customer' ya que las cotizaciones pertenecen a clientes
            Column::make("Documento", "customer.document_number")
                ->sortable(),
            Column::make("Cliente", "customer.name")
                ->sortable(),
            Column::make("Razon Social", "customer.name")
                ->sortable(),
            Column::make("Total", "total")
                ->sortable()
                ->format(fn($value) => '$ ' . number_format($value, 2, ',', '.' )),
            Column::make('Acciones')
                ->label(function($row){
                    return view('admin.quotes.actions', [
                        'quote' => $row,
                    ]);
                })
            
        ];
    }
    
    
    public function builder(): Builder
    {
        return Quote::query()
                      ->with(['customer']);

    }
    
}
