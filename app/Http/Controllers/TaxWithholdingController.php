<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\TaxWithholding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Pajak dipungut & disetor langsung oleh instansi (mis. dinas via PPTK ke RKUD).
 *
 * Order tidak diubah. Bill tetap sesuai order; dashboard & laporan
 * mengurangi nilai ini sehingga yang tampil = uang yang benar-benar
 * diterima cafe. Setiap catatan WAJIB disertai bukti setor.
 */
class TaxWithholdingController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $items = TaxWithholding::with(['order', 'user'])
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('agency_name', 'like', "%$q%")
                    ->orWhere('pptk_name', 'like', "%$q%")
                    ->orWhere('reference', 'like', "%$q%");
            }))
            ->orderByDesc('deposit_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $total = (int) TaxWithholding::sum('amount');
        $count = TaxWithholding::count();
        $billTotal = (int) TaxWithholding::join('orders', 'orders.id', '=', 'tax_withholdings.order_id')
            ->sum('orders.total');

        return view('pages.tax-withholdings.index', compact('items', 'total', 'q', 'count', 'billTotal'));
    }

    public function create(Request $request)
    {
        $order = Order::with('withholding')->findOrFail($request->query('order_id'));

        if ($order->withholding) {
            return redirect()->route('tax-withholdings.edit', $order->withholding);
        }

        return view('pages.tax-withholdings.create', ['order' => $order, 'item' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $order = Order::findOrFail($data['order_id']);

        if (TaxWithholding::where('order_id', $order->id)->exists()) {
            throw ValidationException::withMessages([
                'order_id' => 'Order ini sudah punya catatan pajak dipungut.',
            ]);
        }

        $this->assertWithinTax($order, $data['amount']);

        $data['proof_path'] = $request->file('proof')->store('tax-withholding-proofs', 'public');
        unset($data['proof']);
        $data['user_id'] = Auth::id();

        TaxWithholding::create($data);

        return redirect()->route('tax-withholdings.index')
            ->with('success', 'Catatan pajak dipungut instansi berhasil disimpan.');
    }

    public function edit(TaxWithholding $taxWithholding)
    {
        return view('pages.tax-withholdings.edit', [
            'order' => $taxWithholding->order,
            'item' => $taxWithholding,
        ]);
    }

    public function update(Request $request, TaxWithholding $taxWithholding)
    {
        $data = $this->validated($request, false);
        unset($data['order_id']);

        $this->assertWithinTax($taxWithholding->order, $data['amount']);

        if ($request->hasFile('proof')) {
            Storage::disk('public')->delete($taxWithholding->proof_path);
            $data['proof_path'] = $request->file('proof')->store('tax-withholding-proofs', 'public');
        }
        unset($data['proof']);

        $taxWithholding->update($data);

        return redirect()->route('tax-withholdings.index')
            ->with('success', 'Catatan berhasil diperbarui.');
    }

    public function destroy(TaxWithholding $taxWithholding)
    {
        Storage::disk('public')->delete($taxWithholding->proof_path);
        $taxWithholding->delete();

        return redirect()->route('tax-withholdings.index')
            ->with('success', 'Catatan berhasil dihapus.');
    }

    private function assertWithinTax(Order $order, int $amount): void
    {
        if ($amount > (int) $order->total) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal tidak boleh melebihi total bill order ini (Rp '
                    . number_format($order->total, 0, ',', '.') . ').',
            ]);
        }
    }

    private function validated(Request $request, bool $proofRequired): array
    {
        return $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'agency_name' => ['required', 'string', 'max:255'],
            'pptk_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'deposit_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => [$proofRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ], [
            'proof.required' => 'Bukti setor ke RKUD wajib diunggah.',
            'proof.image' => 'Bukti harus berupa gambar (JPG/PNG).',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
            'agency_name.required' => 'Nama dinas/instansi wajib diisi.',
            'pptk_name.required' => 'Nama PPTK wajib diisi.',
        ]);
    }
}
