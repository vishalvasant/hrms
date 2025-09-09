<?php

namespace App\Exports;

use App\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

class AttendanceExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Attendance::with('employee');

        if (!empty($this->filters['start_date'])) {
            $query->whereDate('date', '>=', $this->filters['start_date']);
        }

        if (!empty($this->filters['end_date'])) {
            $query->whereDate('date', '<=', $this->filters['end_date']);
        }

        if (!empty($this->filters['employee_id'])) {
            $query->where('employee_id', $this->filters['employee_id']);
        }

        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query->orderBy('date', 'desc');
    }

    public function headings(): array
    {
        return [
            'Employee ID',
            'Employee Name',
            'Department',
            'Designation',
            'Date',
            'Day',
            'Status',
            'Check In',
            'Check Out',
            'Total Hours',
            'Notes'
        ];
    }

    public function map($attendance): array
    {
        return [
            $attendance->employee->employee_id ?? 'N/A',
            $attendance->employee->full_name ?? 'N/A',
            $attendance->employee->department->name ?? 'N/A',
            $attendance->employee->designation->name ?? 'N/A',
            $attendance->date->format('Y-m-d'),
            $attendance->date->format('l'),
            ucfirst(str_replace('_', ' ', $attendance->status)),
            $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') : '-',
            $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('h:i A') : '-',
            $attendance->total_hours ? number_format($attendance->total_hours, 2) . ' hrs' : '-',
            $attendance->notes ?? '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Set header style
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '3490dc'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        // Set row height for header
        $sheet->getRowDimension(1)->setRowHeight(25);

        // Set alignment for all cells
        $sheet->getStyle('A2:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
            ->setVertical(Alignment::VERTICAL_CENTER);

        // Set borders for all cells
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        // Auto-filter
        $sheet->setAutoFilter('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow());

        // Freeze the first row
        $sheet->freezePane('A2');

        // Set row height for data rows
        for ($i = 2; $i <= $sheet->getHighestRow(); $i++) {
            $sheet->getRowDimension($i)->setRowHeight(20);
        }

        // Set column widths (auto-size will handle this, but we can set specific ones if needed)
        $sheet->getColumnDimension('A')->setWidth(15); // Employee ID
        $sheet->getColumnDimension('B')->setWidth(25); // Employee Name
        $sheet->getColumnDimension('C')->setWidth(20); // Department
        $sheet->getColumnDimension('D')->setWidth(20); // Designation
        $sheet->getColumnDimension('E')->setWidth(15); // Date
        $sheet->getColumnDimension('F')->setWidth(15); // Day
        $sheet->getColumnDimension('G')->setWidth(15); // Status
        $sheet->getColumnDimension('H')->setWidth(15); // Check In
        $sheet->getColumnDimension('I')->setWidth(15); // Check Out
        $sheet->getColumnDimension('J')->setWidth(15); // Total Hours
        $sheet->getColumnDimension('K')->setWidth(30); // Notes

        // Add conditional formatting for status column
        $statusColumn = 'G';
        $lastRow = $sheet->getHighestRow();
        
        // Present - Green
        $presentCondition = 'EXACT($' . $statusColumn . '2, "Present")';
        $sheet->getStyle($statusColumn . '2:' . $statusColumn . $lastRow)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('E6FFE6');
            
        // Absent - Red
        $absentCondition = 'EXACT($' . $statusColumn . '2, "Absent")';
        $sheet->getStyle($statusColumn . '2:' . $statusColumn . $lastRow)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFE6E6');
            
        // Half Day - Yellow
        $halfDayCondition = 'EXACT($' . $statusColumn . '2, "Half Day")';
        $sheet->getStyle($statusColumn . '2:' . $statusColumn . $lastRow)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFFFE6');
            
        // Late - Orange
        $lateCondition = 'EXACT($' . $statusColumn . '2, "Late")';
        $sheet->getStyle($statusColumn . '2:' . $statusColumn . $lastRow)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF2E6');
            
        // On Leave - Purple
        $onLeaveCondition = 'EXACT($' . $statusColumn . '2, "On Leave")';
        $sheet->getStyle($statusColumn . '2:' . $statusColumn . $lastRow)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('F0E6FF');
    }

    public function title(): string
    {
        return 'Attendance Report';
    }
}
