<?php
// --- Custom Your Auto Generate Number or Code Here ---

namespace App\Traits;

use Carbon\Carbon;
use DateTimeInterface;

use App\Models\Medicine;
use App\Models\Treatment;
use App\Models\Patient;
use App\Models\Registration;
use App\Models\Queue;
use App\Models\Invoice;

trait GenerateNumberingTrait
{

    public $company = 'KODAL';
    public $m;
    public $y;

    function setMY()
    {
        $this->m = date('m');
        $this->y = date('Y');
    }

    // // GET COMPANY CODE FOR FORMATTING
    // function get_company_code() {
    //     return $core->company_code;
    // }

    // FOR NUMBERING
    function get_generate_number(string $module, string $field = 'number', ?DateTimeInterface $created = null): string // Last param, testing for random seeder
    {
        $this->setMY();
        $lastNumber = 0;
        $number = '';
        if ($module == 'MDC')
            $lastRecord = Medicine::withTrashed()->latest()->orderByDesc('id')->first();
        elseif ($module == 'TRT')
            $lastRecord = Treatment::withTrashed()->latest()->orderByDesc('id')->first();
        elseif ($module == 'MR')
            $lastRecord = Patient::withTrashed()->whereYear('created_at', $created?->format('Y') ?? $this->y)->orderByDesc('id')->first();
        elseif ($module == 'R')
            $lastRecord = Registration::whereDate('created_at', $created ?? now())->orderByDesc('id')->first();
        // elseif ($module == 'Q')
        // $lastRecord = Queue::whereMonth('created_at', $this->m)->whereYear('created_at', $this->y)->orderByDesc('id')->first();
        elseif ($module == 'INV')
            $lastRecord = Invoice::whereYear('created_at', $created?->format('Y') ?? $this->y)->whereMonth('created_at', $created?->format('m') ?? $this->m)->orderByDesc('id')->first();

        if (isset($lastRecord)) {
            $explode = explode('-', $lastRecord->{$field});
            // $lastNumber = intval($explode)[count($explode) - 1];
            $lastNumber = (int) end($explode);
        }

        $nextNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
        if ($module == 'MR')
            $number = $module . ($created?->format('Y') ?? $this->y) . '-' . $nextNumber;
        else if ($module == 'R') {
            $nextNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
            $number = $module . ($created?->format('Ymd') ?? date('Ymd')) . '-' . $nextNumber;
        } else if ($module == 'INV') {
            $nextNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
            $number = $module . ($created?->format('Ym') ?? date('Ym')) . '-' . $nextNumber;
        } else
            $number = $module . ($created?->format('Y') ?? $this->y) . ($created?->format('m') ?? $this->m) . '-' . $nextNumber;

        // $number = $nextNumber . '/' . $this->company . '-' . $module . '/' . number_to_roman($this->m) . '/' . $this->y;
        return $number;
    }

    function get_format_number($module)
    {
        $this->setMY();
        return '??/' . $this->company . '-' . $module . '/' . number_to_roman($this->m) . '/' . $this->y;
    }

    // FOR ITEM CODE (Kode Item, Etc..)
    function get_generate_code($module)
    {
        $lastCode = 0;
        $code = '';
        if ($module == 'ITEM')
            $lastRecord = Medicine::withTrashed()->where('code', 'LIKE', $this->company . '-' . $module . '%')->orderByDesc('id')->first();

        if (isset($lastRecord)) {
            $exp = explode('-', $lastRecord->code);
            $lastCode = intval(end($exp));
        }

        $nextCode = str_pad($lastCode + 1, 5, '0', STR_PAD_LEFT);
        $code = $this->company . '-' . $module . '-' . $nextCode;
        return $code;
    }
    function get_format_code($module)
    {
        if ($module == 'ITEM') {
            $code = '?????';
            // return $this->company.''.$module.''.$code;
            return $this->company . '-' . $module . '-' . $code;
        }
    }
}
