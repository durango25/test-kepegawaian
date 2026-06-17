<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    use HasFactory;

    protected $table = 'presensi';

    protected $primaryKey = 'id_presensi';

    protected $fillable = [
        'id_pegawai',
        'tanggal',
        'status_hadir',
        'jam_masuk',
        'jam_keluar',
        'jam_masuk_normal',
        'jam_keluar_normal',
        'terlambat_menit',
        'lembur_menit',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'terlambat_menit' => 'integer',
            'lembur_menit' => 'integer',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }
}
