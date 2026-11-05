<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use App\Services\PromoService;
use App\Services\StoreManager;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * LANGGANAN — halaman pemilik toko: status masa aktif, paket, kirim bukti
 * transfer (opsional dengan kode promo), riwayat pembayaran.
 * Tetap bisa dibuka saat masa aktif habis.
 */
class BillingController extends Controller
{
    public function __construct(private StoreManager $stores, private PromoService $promos) {}

    public function index(Request $request)
    {
        $store = $request->user()->store;

        return view('pages.billing.index', [
            'store' => $store,
            'sub' => $store->subscription(),
            'plans' => Plan::where('is_active', true)->orderBy('duration_months')->get(),
            'payments' => SubscriptionPayment::with('plan')->latest()->paginate(10),
            'hasPending' => SubscriptionPayment::where('status', 'pending')->exists(),
            'instructions' => Setting::query()->value('payment_instructions'),
        ]);
    }

    /** GET /langganan/promo?code=...&plan_id=... → harga setelah potongan (untuk form). */
    public function promo(Request $request)
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'plan_id' => ['required', 'integer'],
        ]);

        $plan = Plan::where('is_active', true)->find($data['plan_id']);
        if (! $plan) {
            return response()->json(['status' => 'error', 'message' => 'Paket tidak ditemukan.'], 422);
        }

        try {
            $q = $this->promos->quote($request->user()->store, $plan, $data['code'] ?? null);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => collect($e->errors())->flatten()->first()], 422);
        }

        return response()->json(['status' => 'success', 'data' => PromoService::payload($q)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'sender_name' => ['required', 'string', 'max:100'],
            'transferred_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'promo_code' => ['nullable', 'string', 'max:30'],
            // wajib kecuali total setelah promo Rp0 (dicek di StoreManager)
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);

        try {
            $payment = $this->stores->submitPayment($request->user()->store, $data, $request->file('proof'));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $msg = 'Bukti transfer terkirim. Masa aktif diperpanjang setelah dikonfirmasi admin.';
        if ($payment->discount_amount > 0) {
            $msg = 'Kode ' . $payment->promo_code . ' dipakai, hemat Rp' . number_format($payment->discount_amount, 0, ',', '.') . '. ' . $msg;
        }

        return redirect()->route('billing.index')->with('success', $msg);
    }
}
