<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $primaryKey = 'id_pegawai';

    protected $fillable = [
        'nama',
        'gelar',
        'id_jabatan',
    ];

    public const GELAR_ORDER = ['SMA', 'D3', 'S1', 'S2'];

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan', 'id_jabatan');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'id_pegawai', 'id_pegawai');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'id_pegawai', 'id_pegawai');
    }

    public function scopeOrderByGelar(Builder $query, string $direction = 'asc'): Builder
    {
        $case = "CASE gelar
            WHEN 'SMA' THEN 0
            WHEN 'D3' THEN 1
            WHEN 'S1' THEN 2
            WHEN 'S2' THEN 3
            ELSE 99 END";

        return $query->orderByRaw($direction === 'desc' ? "$case DESC" : "$case ASC");
    }
}
