<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\Exportable;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class UserExport
implements WithTitle, WithCustomStartCell, WithColumnWidths, WithStyles, WithColumnFormatting, ShouldAutoSize, FromView
{
    use Exportable;

    protected array $data;
    protected string $title;
    protected ?string $subTitle;
    protected string $url_view = "views_admin/users";

    protected string $site_name           = "SITE NAME";
    protected string $short_name          = "SHORT NAME";
    protected string $company_name        = "COMPANY NAME";
    protected string $company_sector      = "COMPANY SECTOR";
    protected string $address             = "Pekanbaru";
    protected ?string $postal_code        = null;
    protected ?string $email              = null;
    protected ?string $phone_number       = null;
    protected ?string $facsimile          = null;

    public function __construct(array $data, $request)
    {
        $this->data = $data['_data'];
        $this->title = $data['_title'];
        $this->subTitle = $data['_subTitle'];

        $this->site_name = (config('core.site_name'));
        $this->short_name = (config('core.short_name'));
        $this->company_name = strtoupper(config('core.company_name'));
        $this->company_sector = strtoupper(config('core.company_sector'));
    }

    public function title(): string
    {
        return $this->title . ($this->subTitle ? '-' . $this->subTitle : '');
    }
    public function startCell(): string
    {
        return 'A3';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,
            'B' => 30,
            'C' => 20,
            'D' => 35,
            'E' => 20,
            'F' => 15,
            'G' => 15
        ];
    }
    public function styles(Worksheet $sheet)
    {
        include 'StyleExcel.php';

        $lastCol = 'G';
        $startRow = 3;
        if ($this->subTitle) $startRow = 4;

        $dataCount = $startRow + count($this->data);

        $column['A1:A' . ($startRow - 2)] = $style_title;
        for ($col = 'A'; $col <= $lastCol; $col++) {
            $column[$col . $startRow] = $style_tb_header;
        }
        if (count($this->data) > 0) {
            for ($i = ($startRow + 1); $i <= $dataCount; $i++) {
                for ($col = 'A'; $col <= $lastCol; $col++) {
                    $column[$col . $i] = $style_tb_body;
                }
            }
        } else {
            for ($col = 'A'; $col <= $lastCol; $col++) {
                $column[$col . ($startRow + 1)] = $style_tb_body;
            }
        }
        return $column;
    }

    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function view(): View
    {
        $data['_data'] = $this->data;
        $data['_title'] = $this->title;
        $data['_subTitle'] = $this->subTitle;
        $data['site_name'] = $this->site_name;
        $data['short_name'] = $this->short_name;
        return view($this->url_view . '/viewExportXLSX', $data);
    }
}
