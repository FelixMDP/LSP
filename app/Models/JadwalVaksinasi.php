<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class JadwalVaksinasi extends Model
{
    protected $table = 'jadwal_vaksinasi';

    protected $fillable = [
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'kuota',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kuota' => 'integer',
        ];
    }

    public function scopeBelumLewat(Builder $query): void
    {
        $now = now('Asia/Jakarta');

        $query->where(function (Builder $query) use ($now): void {
            $query
                ->whereDate('tanggal', '>', $now->toDateString())
                ->orWhere(function (Builder $query) use ($now): void {
                    $query
                        ->whereDate('tanggal', $now->toDateString())
                        ->whereTime('jam_selesai', '>', $now->format('H:i:s'));
                });
        });
    }

    public function hasEnded(?CarbonInterface $at = null): bool
    {
        $tanggal = $this->getAttribute('tanggal');
        $jamSelesai = $this->getAttribute('jam_selesai');

        if (! $tanggal instanceof CarbonInterface || ! \is_string($jamSelesai)) {
            throw new LogicException('Tanggal dan jam selesai jadwal vaksinasi tidak valid.');
        }

        $deadline = CarbonImmutable::parse(
            $tanggal->toDateString().' '.$jamSelesai,
            'Asia/Jakarta'
        );

        return $deadline->lessThanOrEqualTo($at ?? now('Asia/Jakarta'));
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(
            PendaftaranVaksinasi::class,
            'jadwal_id'
        );
    }

    public function pendaftaranAktif(): HasMany
    {
        return $this->pendaftaran()->mengisiKuota();
    }
}
