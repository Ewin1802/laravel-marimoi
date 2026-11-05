<div class="tp-form">
    <div class="tp-box">
        <h3>Data Pajak Dipungut Instansi</h3>
        <p>Bill pada order tidak berubah. Nilai ini dikurangkan di dashboard & laporan agar tampil uang yang benar-benar diterima.</p>

        <input type="hidden" name="order_id" value="{{ $order->id }}">

        <div class="tp-info">
            <div><span>Order</span><span>INV{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }} · {{ \Carbon\Carbon::parse($order->transaction_time)->format('d M Y H:i') }}</span></div>
            <div><span>Total bill</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>
            <div><span>Pajak tercatat pada order</span><span>Rp {{ number_format($order->tax, 0, ',', '.') }}</span></div>
            <div class="total"><span>Uang diterima cafe setelah dikurangi</span><span id="netReceived">Rp {{ number_format($order->total - old('amount', $item->amount ?? 0), 0, ',', '.') }}</span></div>
        </div>
        @error('order_id') <span class="err">{{ $message }}</span> @enderror

        <div class="tp-field">
            <label for="agency_name">Dinas / Instansi</label>
            <input type="text" name="agency_name" id="agency_name" maxlength="255"
                value="{{ old('agency_name', $item->agency_name ?? ($order->customer_name ?? '')) }}">
            @error('agency_name') <span class="err">{{ $message }}</span> @enderror
        </div>

        <div class="tp-row">
            <div class="tp-field">
                <label for="pptk_name">Nama PPTK</label>
                <input type="text" name="pptk_name" id="pptk_name" maxlength="255" value="{{ old('pptk_name', $item->pptk_name ?? '') }}">
                @error('pptk_name') <span class="err">{{ $message }}</span> @enderror
            </div>
            <div class="tp-field">
                <label for="amount">Pajak Disetor Instansi (Rp)</label>
                <input type="number" name="amount" id="amount" min="1" step="1" value="{{ old('amount', $item->amount ?? $order->tax) }}">
                @error('amount') <span class="err">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="tp-row">
            <div class="tp-field">
                <label for="deposit_date">Tanggal Setor ke RKUD</label>
                <input type="date" name="deposit_date" id="deposit_date"
                    value="{{ old('deposit_date', isset($item) ? $item->deposit_date->toDateString() : now()->toDateString()) }}">
                @error('deposit_date') <span class="err">{{ $message }}</span> @enderror
            </div>
            <div class="tp-field">
                <label for="reference">No. Referensi <span style="font-weight:400;color:#8a7b70">(NTPN / SP2D, opsional)</span></label>
                <input type="text" name="reference" id="reference" maxlength="255" value="{{ old('reference', $item->reference ?? '') }}">
                @error('reference') <span class="err">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="tp-field">
            <label for="notes">Catatan <span style="font-weight:400;color:#8a7b70">(opsional)</span></label>
            <textarea name="notes" id="notes" maxlength="1000">{{ old('notes', $item->notes ?? '') }}</textarea>
            @error('notes') <span class="err">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="tp-box">
        <h3>Bukti Setor ke RKUD</h3>
        <p>Unggah foto bukti setor / berita acara yang ditandatangani PPTK (JPG/PNG, maks. 4 MB).</p>
        @if (isset($item))
            <p><a href="{{ $item->proof_url }}" target="_blank">Lihat bukti saat ini</a> — unggah baru hanya jika ingin mengganti.</p>
        @endif
        <div class="tp-field">
            <input type="file" name="proof" accept="image/png,image/jpeg">
            @error('proof') <span class="err">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('tax-withholdings.index') }}" class="btn btn-light">Batal</a>
    </div>
</div>
