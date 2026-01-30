<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ErrorsExportVoters implements FromCollection, WithHeadings, WithStyles
{
    protected $errors;
    protected $failures;
    
    public function __construct($errors, $failures)
    {
        $this->errors = $errors;
        $this->failures = $failures;
    }
    
    public function collection()
    {
        $data = collect();
        
        // Agregar errores del sistema
        foreach ($this->errors as $error) {
            $data->push([
                'fila' => $error['row'],
                'campo' => 'Sistema',
                'error' => $error['error'],
                'valor' => 'N/A',
                'tipo' => 'Error del Sistema'
            ]);
        }
        
        // Agregar errores de validación
        foreach ($this->failures as $failure) {
            $data->push([
                'fila' => $failure['row'],
                'campo' => $failure['attribute'],
                'error' => $failure['errors'],
                'valor' => $failure['values'][$failure['attribute']] ?? 'N/A',
                'tipo' => 'Error de Validación'
            ]);
        }
        
        return $data;
    }
    
    public function headings(): array
    {
        return [
            'Fila',
            'Campo',
            'Error',
            'Valor',
            'Tipo de Error'
        ];
    }
    
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DC3545'] // Rojo
                ]
            ]
        ];
    }
}
