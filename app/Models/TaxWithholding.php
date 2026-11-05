<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class TaxWithholding extends Model
{
    protected $fillable = [
        'order_id', 'agency_name', 'pptk_name', 'amount',
        'deposit_date', 'reference', 'notes', 'proof_path', 'user_id',
    ];

    protected $casts = [
        'amount' => 'integer',
        'deposit_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getProofUrlAttribute(): string
    {
        return asset('storage/' . $this->proof_path);
    }

    /**
     * Total pajak dipungut instansi untuk order yang cocok dengan $orders
     * (query Order yang sudah difilter).
     */
    public static function sumForOrders(Builder $orders): int
    {
        return (int) static::whereIn(
            'order_id',
            (clone $orders)->select('orders.id')
        )->sum('amount');
    }

    /**
     * Bagian dari pajak order yang sudah ditanggung instansi: per order
     * dibatasi sebesar orders.tax, sehingga kewajiban pajak cafe tidak
     * pernah minus (mis. order yang pajaknya tercatat 0).
     */
    public static function taxOffsetForOrders(Builder $orders): int
    {
        return (int) static::query()
            ->join('orders', 'orders.id', '=', 'tax_withholdings.order_id')
            ->whereIn('tax_withholdings.order_id', (clone $orders)->select('orders.id'))
            ->sum(DB::raw('LEAST(tax_withholdings.amount, orders.tax)'));
    }

    /**
     * Total per tanggal transaksi: [ 'YYYY-MM-DD' => rupiah ].
     * $dateSql = ekspresi SQL tanggal pada tabel orders.
     */
    public static function dailyForOrders(Builder $orders, string $dateSql): array
    {
        return static::query()
            ->join('orders', 'orders.id', '=', 'tax_withholdings.order_id')
            ->whereIn('tax_withholdings.order_id', (clone $orders)->select('orders.id'))
            ->selectRaw("DATE($dateSql) as d, SUM(tax_withholdings.amount) as total")
            ->groupBy('d')
            ->pluck('total', 'd')
            ->map(fn($v) => (int) $v)
            ->all();
    }

    /** Total per bulan transaksi: [ 'YYYY-MM' => rupiah ]. */
    public static function monthlyByTransaction(?string $year = null): array
    {
        $q = static::query()
            ->join('orders', 'orders.id', '=', 'tax_withholdings.order_id')
            ->selectRaw('SUBSTR(orders.transaction_time, 1, 7) as period, SUM(LEAST(tax_withholdings.amount, orders.tax)) as total')
            ->groupBy('period');

        if ($year) {
            $q->whereRaw('SUBSTR(orders.transaction_time, 1, 4) = ?', [$year]);
        }

        return $q->pluck('total', 'period')->map(fn($v) => (int) $v)->all();
    }
}
