<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use LogicException;

class PendaftaranVaksinasi extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_KEDALUWARSA = 'kedaluwarsa';

    protected $table = 'pendaftaran_vaksinasi';

    protected $fillable = [
        'user_id',
        'jadwal_id',
        'status_pendaftaran',
        'alasan_penolakan',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public static function expireRejectedPaymentRegistrations(): int
    {
        $cutoff = now()->subHour();
        $nowJakarta = now('Asia/Jakarta');
        $expiredCount = 0;

        DB::transaction(function () use ($cutoff, $nowJakarta, &$expiredCount): void {
            $unpaidRegistrationIds = static::query()
                ->where('status_pendaftaran', self::STATUS_DITERIMA)
                ->whereHas('jadwal', function (Builder $query) use ($nowJakarta): void {
                    $query->where(function (Builder $query) use ($nowJakarta): void {
                        $query
                            ->whereDate('tanggal', '<', $nowJakarta->toDateString())
                            ->orWhere(function (Builder $query) use ($nowJakarta): void {
                                $query
                                    ->whereDate('tanggal', $nowJakarta->toDateString())
                                    ->whereTime('jam_selesai', '<=', $nowJakarta->format('H:i:s'));
                            });
                    });
                })
                ->where(function (Builder $query): void {
                    $query
                        ->whereDoesntHave('pembayaran')
                        ->orWhereHas('pembayaran', function (Builder $query): void {
                            $query
                                ->where('status_pembayaran', Pembayaran::STATUS_PENDING)
                                ->whereNull('bukti_pembayaran');
                        });
                })
                ->lockForUpdate()
                ->pluck('id');

            foreach ($unpaidRegistrationIds as $registrationId) {
                $registration = static::query()
                    ->lockForUpdate()
                    ->findOrFail($registrationId);

                if ($registration->getAttribute('status_pendaftaran') !== self::STATUS_DITERIMA) {
                    continue;
                }

                $jadwal = JadwalVaksinasi::query()
                    ->lockForUpdate()
                    ->findOrFail($registration->getAttribute('jadwal_id'));

                if (! $jadwal->hasEnded($nowJakarta)) {
                    continue;
                }

                $payment = Pembayaran::query()
                    ->where('pendaftaran_id', $registration->getKey())
                    ->lockForUpdate()
                    ->first();

                if (
                    $payment
                    && (
                        $payment->status_pembayaran !== Pembayaran::STATUS_PENDING
                        || $payment->bukti_pembayaran !== null
                    )
                ) {
                    continue;
                }

                $rejectionData = [
                    'status_pembayaran' => Pembayaran::STATUS_DITOLAK,
                    'alasan_penolakan' => 'Pembayaran otomatis ditolak karena bukti pembayaran belum dikirim hingga jadwal vaksinasi berakhir.',
                    'verified_by' => null,
                    'verified_at' => now(),
                ];

                if ($payment === null) {
                    $biaya = config('vaksinasi.biaya');

                    if (! \is_int($biaya) || $biaya < 1) {
                        throw new LogicException('Nominal pembayaran belum dikonfigurasi untuk menolak pembayaran yang melewati batas waktu.');
                    }

                    $registration->pembayaran()->create([
                        'jumlah_pembayaran' => $biaya,
                        'bukti_pembayaran' => null,
                        ...$rejectionData,
                    ]);
                } else {
                    $payment->update($rejectionData);
                }

                $registration->update([
                    'status_pendaftaran' => self::STATUS_KEDALUWARSA,
                ]);
                $expiredCount++;
            }

            $registrationIds = static::query()
                ->where('status_pendaftaran', self::STATUS_DITERIMA)
                ->whereHas('pembayaran', function (Builder $query) use ($cutoff): void {
                    $query
                        ->where('status_pembayaran', Pembayaran::STATUS_DITOLAK)
                        ->whereNotNull('verified_at')
                        ->where('verified_at', '<=', $cutoff);
                })
                ->lockForUpdate()
                ->pluck('id');

            foreach ($registrationIds as $registrationId) {
                $registration = static::query()
                    ->lockForUpdate()
                    ->findOrFail($registrationId);

                $payment = $registration->pembayaran()
                    ->lockForUpdate()
                    ->first();

                if (
                    $payment === null
                    || $payment->status_pembayaran !== Pembayaran::STATUS_DITOLAK
                    || $payment->verified_at === null
                    || $payment->verified_at->gt($cutoff)
                ) {
                    continue;
                }

                $registration->update([
                    'status_pendaftaran' => self::STATUS_KEDALUWARSA,
                ]);
                $expiredCount++;
            }
        });

        return $expiredCount;
    }

    public function scopeMengisiKuota(Builder $query): void
    {
        $query->whereIn('status_pendaftaran', [
            self::STATUS_PENDING,
            self::STATUS_DITERIMA,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(
            JadwalVaksinasi::class,
            'jadwal_id'
        );
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(
            Pembayaran::class,
            'pendaftaran_id'
        );
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'verified_by'
        );
    }
}
