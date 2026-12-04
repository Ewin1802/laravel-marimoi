<?php

namespace App\Http\Controllers;

use App\Models\MemberBarcode;
use App\Models\Order;
use App\Models\OrderInsertion;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StampTransaction;
use App\Models\TaxPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ============================================================
 * SISIPKAN TRANSAKSI (input transaksi susulan lewat admin)
 * ============================================================
 *
 * Dipakai ketika kasir lupa menginput transaksi (mis. bulan lalu).
 *
 * PRINSIP:
 * - HANYA MENAMBAH satu order baru (id baru, client_order_id baru).
 *   Order lain, nomor order lain, dan item order lain TIDAK disentuh.
 * - Tanggal/jam transaksi bebas (di masa lalu), sehingga otomatis
 *   masuk ke laporan bulan yang dimaksud.
 * - Kasir tinggal "Sync Data" pada tanggal tersebut di Riwayat
 *   Penjualan: order ini ikut tertarik ke HP dan struknya bisa dicetak.
 * - Setiap sisipan dicatat di tabel order_insertions (siapa, kapan,
 *   alasan) sebagai jejak audit.
 */
class OrderInsertController extends Controller
{
    // Sama dengan transaksi kasir: tidak ada minimal nilai belanja (total > 0),
    // dan maksimal 1 stamp per TANGGAL transaksi.
    private const MINIMUM_ORDER_FOR_STAMP = 1;

    public function create()
    {
        $products = Product::orderBy('name')->get();

        $cashiers = User::whereIn('role', ['admin', 'staff'])
            ->orderBy('name')
            ->get(['id', 'name']);

        // Contoh bawaan: kemarin sore (tanggal harus diganti sesuai kejadian)
        $defaultTime = now()->subDay()->setTime(12, 0)->format('Y-m-d\TH:i');

        return view('pages.order_reports.insert', compact('products', 'cashiers', 'defaultTime'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'transaction_time' => ['required', 'date', 'before_or_equal:now'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],

            'cashier_id' => ['required', 'integer', 'exists:users,id'],
            'payment_method' => ['required', 'in:Cash,Transfer'],

            'member_code' => ['nullable', 'string', 'max:100'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'table_number' => ['nullable', 'integer'],

            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_enabled' => ['nullable', 'boolean'],
            'service_enabled' => ['nullable', 'boolean'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],

            'deduct_stock' => ['nullable', 'boolean'],
            'award_stamp' => ['nullable', 'boolean'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['required', 'numeric', 'gte:0'],
        ], [
            'transaction_time.before_or_equal' => 'Waktu transaksi tidak boleh di masa depan.',
            'reason.required' => 'Alasan penyisipan wajib diisi (untuk catatan pemeriksaan).',
            'reason.min' => 'Alasan terlalu singkat.',
        ]);

        $deductStock = $request->boolean('deduct_stock');
        $awardStamp = $request->boolean('award_stamp');
        $time = Carbon::parse($request->transaction_time);

        try {

            $order = DB::transaction(function () use ($request, $deductStock, $awardStamp, $time) {

                $cashier = User::findOrFail($request->cashier_id);

                // ------------------------------------------------------------
                // MEMBER (divalidasi terhadap TANGGAL TRANSAKSI, bukan hari ini)
                // ------------------------------------------------------------
                $member = null;

                if ($request->filled('member_code')) {
                    $member = MemberBarcode::where('code', $request->member_code)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (!$member) {
                        throw new \Exception('Member tidak ditemukan atau tidak aktif.');
                    }

                    if (($member->valid_from && $time->lt($member->valid_from))
                        || ($member->valid_until && $time->gt($member->valid_until))) {
                        throw new \Exception('Member belum/tidak berlaku pada tanggal transaksi tersebut.');
                    }
                }

                // ------------------------------------------------------------
                // ITEM + HITUNG TOTAL (dihitung ulang di server)
                // ------------------------------------------------------------
                $lines = [];
                $subTotal = 0;
                $totalItem = 0;

                foreach ($request->items as $in) {
                    $product = Product::lockForUpdate()->findOrFail($in['product_id']);
                    $qty = (float) $in['quantity'];
                    $price = (int) round((float) $in['price']);

                    if ($deductStock && $product->stock < $qty) {
                        throw new \Exception(
                            "Stok {$product->name} tidak mencukupi (tersedia {$product->stock}). "
                            . 'Hilangkan centang "Kurangi stok" jika stok fisik sudah terpotong.'
                        );
                    }

                    $lines[] = [$product, $qty, $price];
                    $subTotal += $qty * $price;
                    $totalItem += $qty;
                }

                $discount = (float) ($request->discount_amount ?? 0);
                $taxable = max(0, $subTotal - $discount);
                $tax = $request->boolean('tax_enabled') ? (int) round($taxable * 0.10) : 0;
                $service = $request->boolean('service_enabled') ? (int) round($subTotal * 0.05) : 0;
                $total = (int) round($taxable + $tax + $service);

                $paymentAmount = $request->filled('payment_amount')
                    ? (int) round((float) $request->payment_amount)
                    : $total;

                // ------------------------------------------------------------
                // ORDER BARU (format sama persis dengan yang dikirim Flutter)
                // ------------------------------------------------------------
                $order = Order::create([
                    'client_order_id' => (string) Str::uuid(),
                    'member_code' => $member?->code,
                    'payment_amount' => $paymentAmount,
                    'sub_total' => (int) round($subTotal),
                    'tax' => $tax,
                    'discount' => 0,
                    'discount_amount' => $discount,
                    'service_charge' => $service,
                    'total' => $total,
                    'payment_method' => $request->payment_method,
                    'total_item' => $totalItem,
                    'table_number' => $request->table_number,
                    'customer_name' => $request->customer_name,
                    'status' => 'completed',
                    'id_kasir' => $cashier->id,
                    'nama_kasir' => $cashier->name,
                    'transaction_time' => $time->format('Y-m-d\TH:i:s'),
                ]);

                foreach ($lines as [$product, $qty, $price]) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'quantity' => $qty,
                        'price' => $price,
                    ]);

                    if ($deductStock) {
                        $product->decrement('stock', $qty);
                    }
                }

                // ------------------------------------------------------------
                // STAMP (aturan sama dengan transaksi kasir: maksimal 1 stamp
                // per TANGGAL transaksi, tanpa minimal nilai belanja;
                // kartu penuh = 0)
                // ------------------------------------------------------------
                $stampGiven = false;

                if ($member && $awardStamp) {
                    // Sudah dapat stamp di TANGGAL TRANSAKSI yang sama?
                    $alreadyStamped = StampTransaction::query()
                        ->join('orders', 'orders.id', '=', 'stamp_transactions.order_id')
                        ->where('stamp_transactions.member_barcode_id', $member->id)
                        ->where('stamp_transactions.type', 'earn')
                        ->where('stamp_transactions.amount', '>', 0)
                        ->whereDate('orders.transaction_time', $time->toDateString())
                        ->exists();

                    if ($total < self::MINIMUM_ORDER_FOR_STAMP) {
                        $note = 'Order #' . $order->id . ' (disisipkan) - total order 0, tidak mendapat stamp.';
                        $amount = 0;
                    } elseif ($alreadyStamped) {
                        $note = 'Order #' . $order->id . ' (disisipkan) - stamp pada tanggal tersebut sudah didapat dari transaksi lain.';
                        $amount = 0;
                    } elseif ($member->stamp_count >= $member->stamp_target) {
                        $note = 'Order #' . $order->id . ' (disisipkan) - stamp sudah penuh. Menunggu redeem Mystery Box.';
                        $amount = 0;
                    } else {
                        $member->stamp_count = min($member->stamp_count + 1, $member->stamp_target);
                        $member->save();
                        $note = 'Stamp dari transaksi susulan (order #' . $order->id . ').';
                        $amount = 1;
                        $stampGiven = true;
                    }

                    StampTransaction::create([
                        'member_barcode_id' => $member->id,
                        'order_id' => $order->id,
                        'type' => 'earn',
                        'amount' => $amount,
                        'note' => $note,
                    ]);
                }

                // ------------------------------------------------------------
                // JEJAK AUDIT
                // ------------------------------------------------------------
                OrderInsertion::create([
                    'order_id' => $order->id,
                    'user_id' => Auth::id(),
                    'reason' => $request->reason,
                    'transaction_time' => $order->transaction_time,
                    'stock_deducted' => $deductStock,
                    'stamp_awarded' => $stampGiven,
                ]);

                return $order;
            });

        } catch (\Throwable $e) {

            return back()->withInput()->with('error', 'Gagal menyisipkan transaksi: ' . $e->getMessage());
        }

        // ------------------------------------------------------------
        // PERINGATAN: masa pajak itu sudah pernah disetor?
        // ------------------------------------------------------------
        $period = substr($order->transaction_time, 0, 7);
        $msg = 'Transaksi berhasil disisipkan sebagai order #' . $order->id
            . ' (' . $time->format('d M Y H:i') . '). Tarik di aplikasi kasir lewat "Sync Data" pada tanggal tersebut untuk mencetak struk.';

        if ($order->tax > 0 && TaxPayment::where('period', $period)->exists()) {
            $msg .= ' PERHATIAN: masa pajak ' . $period . ' sudah memiliki setoran — pajak order ini'
                . ' (Rp ' . number_format($order->tax, 0, ',', '.') . ') menambah sisa yang belum disetor.';
        }

        return redirect()
            ->route('orders.index', [
                'range' => 'custom',
                'start_date' => $time->toDateString(),
                'end_date' => $time->toDateString(),
            ])
            ->with('success', $msg);
    }
}
