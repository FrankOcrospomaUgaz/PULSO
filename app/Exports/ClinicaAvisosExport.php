<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClinicaAvisosExport implements FromCollection, ShouldAutoSize, WithEvents, WithStyles, WithTitle
{
    public function __construct(private Collection $avisos, private array $filters = [])
    {
    }

    public function collection(): Collection
    {
        $tipo = match ($this->filters['tipo'] ?? '') {
            'CITA' => 'Recordatorio de cita',
            'CUMPLEMES' => 'Cumple-mes',
            default => 'Todos',
        };
        $estado = match ($this->filters['estado'] ?? '') {
            'PENDIENTE' => 'Pendiente', 'ENVIANDO' => 'Enviando', 'ENVIADO' => 'Enviado',
            'FALLIDO' => 'Fallido', 'INCIERTO' => 'Incierto', default => 'Todos',
        };
        $data = collect([
            ['Reporte de avisos clínicos'],
            ['Generado: '.now()->format('d/m/Y H:i').' | Tipo: '.$tipo.' | Estado: '.$estado.(!empty($this->filters['q']) ? ' | Búsqueda: '.$this->filters['q'] : '')],
            ['Fecha', 'Tipo', 'Paciente', 'Teléfono', 'Estado', 'Servicio', 'Fecha de cita', 'Detalle'],
        ]);

        foreach ($this->avisos as $aviso) {
            $patient = trim(($aviso->paciente?->nombres ?? '').' '.($aviso->paciente?->apellidos ?? '')) ?: 'Paciente no disponible';
            $detail = str_starts_with($aviso->clave, 'demo:avisos:')
                ? 'Registro de demostración; no enviado a WhatsApp.'
                : ($aviso->error ?: ($aviso->enviado_at?->format('d/m/Y H:i') ?? 'Pendiente'));
            $data->push([
                optional($aviso->fecha_evento)->format('d/m/Y'),
                $aviso->tipo === 'CITA' ? 'Recordatorio de cita' : 'Cumple-mes',
                $patient,
                $aviso->telefono,
                ['PENDIENTE'=>'Pendiente','ENVIANDO'=>'Enviando','ENVIADO'=>'Enviado','FALLIDO'=>'Fallido','INCIERTO'=>'Incierto'][$aviso->estado] ?? $aviso->estado,
                $aviso->cita?->servicio?->nombre ?? '—',
                $aviso->cita?->inicio?->format('d/m/Y H:i') ?? '—',
                $detail,
            ]);
        }

        return $data;
    }

    public function title(): string
    {
        return 'Avisos clínicos';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['italic' => true, 'size' => 10]],
            3 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '343A40']]],
        ];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet;
            $sheet->mergeCells('A1:H1');
            $sheet->mergeCells('A2:H2');
            $sheet->getStyle('A1:H2')->getAlignment()->setHorizontal('center');
            $sheet->getStyle('A3:H3')->getAlignment()->setHorizontal('center');
            $sheet->freezePane('A4');
            $sheet->setAutoFilter('A3:H3');
        }];
    }
}
