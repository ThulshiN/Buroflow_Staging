<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Collection;

class OrdersReportExport implements FromCollection, WithHeadings, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return new Collection($this->data);
    }

    // Row 2 headers
    public function headings(): array
    {
        if (!empty($this->data[0])) {
            return array_keys($this->data[0]);
        }

        return [];
    }

    // Move headers to row 2
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                // Move headers from row 1 → row 2
                $event->sheet->insertNewRowBefore(1, 1);

                // Optional: style header row
                $event->sheet->getStyle('A2:Z2')->applyFromArray([
                    'font' => [
                        'bold' => true,
                    ],
                ]);
            },
        ];
    }
}