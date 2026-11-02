<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Reason;

class ReasonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //rezones para ingreso
        $reasons =
        [
            
            [
                'name' => 'Ajuste por inventario',
                'type' => 1, 
                
            ], 
            [
                'name' => 'Devolucion de cliente',
                'type' => 1, 

            ],
            [
                'name' => 'Produccion terminada',
                'type' => 1, 

            ],
            [
                'name' => 'Error en salida anterior',
                'type' => 1, 

            ],
            // razones para salida

                [
                'name' => 'Ajuste por inventario',
                'type' => 2, 
                
            ], 
            [
                'name' => 'Deterioro',
                'type' => 2, 

            ],
            [
                'name' => 'Consumo interno',
                'type' => 2, 

            ],
            [
                'name' => 'Vencimiento',
                'type' => 2, 

            ],
        ];

        foreach ($reasons as $reason){
            Reason::create($reason);
        }

    }
}
