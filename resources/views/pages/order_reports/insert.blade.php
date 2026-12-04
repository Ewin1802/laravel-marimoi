@extends('layouts.app')
@push('css')
    <link rel="stylesheet" href="{{ asset('css/order.css') }}">
@endpush

@section('title', 'Sisipkan Transaksi')

@section('content')

    <div class="order-page">

        <div class="expense-header">
            <div class="expense-header-info">
                <span class="expense-eyebrow">MARIMOI • TRANSAKSI • SISIPKAN TRANSAKSI</span>
                <p>Input transaksi susulan (mis. kasir lupa menginput). Order baru dibuat dengan tanggal yang Anda pilih;
                    order lain tidak berubah.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="filter-card" style="margin-bottom:20px;border-color:#E7B4AB;">
                <ul style="color:#B85C4A;font-size:13px;margin:0;padding-left:18px;line-height:1.7;">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="filter-card" style="margin-bottom: 20px;">
            <div class="filter-header">
                <div>
                    <span class="section-eyebrow">CATATAN</span>
                    <h3>Yang terjadi saat transaksi disisipkan</h3>
                </div>
            </div>
            <p style="color:#7A6F68; font-size:13px; line-height:1.7;">
                • Dibuat <b>order baru</b> dengan nomor baru &mdash; nomor dan data order lain tidak diubah.<br>
                • Masuk ke laporan <b>sesuai tanggal transaksi</b> yang dipilih (dashboard, laporan order, pajak bulan
                itu).<br>
                • Di aplikasi kasir: buka <b>Riwayat Penjualan</b>, pilih tanggalnya, tekan <b>Sync Data</b>, lalu
                <b>Print</b> struk.<br>
                • Tercatat di jejak audit (siapa, kapan, alasan) untuk keperluan pemeriksaan.
            </p>
        </div>

        <form method="POST" action="{{ route('orders.insert.store') }}" id="insertOrderForm">
            @csrf

            <div class="filter-card" style="margin-bottom: 20px;">

                <div class="filter-header">
                    <div>
                        <span class="section-eyebrow">INFO TRANSAKSI</span>
                        <h3>Detail Order</h3>
                    </div>
                </div>

                <div class="filter-grid" style="grid-template-columns: repeat(3, minmax(0,1fr));">

                    <div class="form-group">
                        <label>Tanggal &amp; Jam Transaksi</label>
                        <input type="datetime-local" name="transaction_time"
                            value="{{ old('transaction_time', $defaultTime) }}" max="{{ now()->format('Y-m-d\TH:i') }}"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Kasir</label>
                        <select name="cashier_id" required>
                            @foreach ($cashiers as $c)
                                <option value="{{ $c->id }}" @selected(old('cashier_id') == $c->id)>{{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <select name="payment_method">
                            <option value="Cash" @selected(old('payment_method') == 'Cash')>Cash</option>
                            <option value="Transfer" @selected(old('payment_method') == 'Transfer')>Transfer</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Kode Member (opsional)</label>
                        <input type="text" name="member_code" value="{{ old('member_code') }}"
                            placeholder="MM-XXXXXXXXXX">
                    </div>

                    <div class="form-group">
                        <label>Nomor Meja (opsional)</label>
                        <input type="number" name="table_number" value="{{ old('table_number') }}">
                    </div>

                    <div class="form-group">
                        <label>Nama Customer (opsional)</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name') }}">
                    </div>

                </div>

                <div class="form-group" style="margin-top:14px;">
                    <label>Alasan penyisipan <span style="color:#B85C4A">*</span></label>
                    <textarea name="reason" rows="2" required minlength="5" maxlength="1000"
                        placeholder="Contoh: Kasir lupa menginput transaksi tanggal tersebut, pembeli meminta struk."
                        style="width:100%;border:1px solid #E8DDD3;border-radius:12px;padding:12px 14px;font:inherit;">{{ old('reason') }}</textarea>
                </div>

            </div>

            <div class="table-card order-items-card" style="margin-bottom: 20px;">

                <div class="table-header order-items-header">

                    <div class="order-items-title">

                        <div class="order-items-icon">
                            <i data-lucide="shopping-bag"></i>
                        </div>

                        <div>
                            <span class="section-label">ITEM</span>
                            <h3>Rincian Produk</h3>
                            <p>Pilih produk, jumlah, dan harga. Harga otomatis terisi dari harga produk saat ini &mdash;
                                ubah jika harga saat itu berbeda.</p>
                        </div>

                    </div>

                    <button type="button" class="btn-primary add-item-btn" id="addItemBtn">
                        <i data-lucide="plus"></i>
                        <span>Tambah Item</span>
                    </button>

                </div>


                <div class="order-items-wrapper">

                    <table class="expense-table order-items-table" id="itemsTable">

                        <thead>
                            <tr>

                                <th class="product-column">
                                    <span>Produk</span>
                                </th>

                                <th class="qty-column">
                                    <span>Qty</span>
                                </th>

                                <th class="price-column">
                                    <span>Harga Satuan</span>
                                </th>

                                <th class="subtotal-column">
                                    <span>Subtotal</span>
                                </th>

                                <th class="action-column">
                                </th>

                            </tr>
                        </thead>

                        <tbody id="itemsBody">
                            <tr class="item-row">
                                <td class="product-cell">
                                    <div class="item-product-wrapper">
                                        <div class="item-product-icon"><i data-lucide="coffee"></i></div>
                                        <select name="items[0][product_id]" class="item-product" required>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}"
                                                    data-price="{{ (int) $product->price }}">
                                                    {{ $product->name }} (stok
                                                    {{ rtrim(rtrim(number_format((float) $product->stock, 2, '.', ''), '0'), '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td class="qty-cell">
                                    <div class="number-input-wrapper">
                                        <input type="number" name="items[0][quantity]" class="item-qty" value="1"
                                            min="0.01" step="any" required>
                                    </div>
                                </td>
                                <td class="price-cell">
                                    <div class="price-input-wrapper">
                                        <span class="currency-prefix">Rp</span>
                                        <input type="number" name="items[0][price]" class="item-price" value="0"
                                            min="0" step="1" required>
                                    </div>
                                </td>
                                <td class="subtotal-cell">
                                    <div class="subtotal-content">
                                        <span class="subtotal-label">Subtotal</span>
                                        <strong class="item-subtotal">Rp 0</strong>
                                    </div>
                                </td>
                                <td class="action-cell">
                                    <button type="button" class="action-button delete remove-item-btn"
                                        title="Hapus item">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>

                    </table>

                </div>


                {{-- FOOTER TOTAL ITEM --}}
                <div class="items-footer">

                    <div class="items-count">

                        <div class="items-count-icon">
                            <i data-lucide="layers-3"></i>
                        </div>

                        <div>
                            <span>Total item</span>

                            <strong id="totalItemDisplay">
                                0
                            </strong>
                        </div>

                    </div>

                    <div class="items-footer-note">
                        <i data-lucide="info"></i>
                        <span>Subtotal dihitung otomatis dari qty × harga satuan. Qty desimal didukung untuk produk per
                            ons/gram.</span>
                    </div>

                </div>

            </div>

            <div class="filter-card" style="margin-bottom: 20px;">

                <div class="filter-header">
                    <div>
                        <span class="section-eyebrow">RINCIAN BIAYA</span>
                        <h3>Diskon, Pajak &amp; Service Charge</h3>
                    </div>
                </div>

                <div class="filter-grid" style="grid-template-columns: repeat(4, minmax(0,1fr));">

                    <div class="form-group">
                        <label>Subtotal (otomatis)</label>
                        <input type="text" id="subTotalDisplay" value="Rp 0" disabled>
                    </div>

                    <div class="form-group">
                        <label>Diskon (Rp)</label>
                        <input type="number" name="discount_amount" id="discountAmount"
                            value="{{ old('discount_amount', 0) }}" min="0" step="1">
                    </div>

                    <div class="form-group">

                        <label class="charge-toggle-label">

                            <span>Pajak <span style="color:#A9714F;">(10%)</span></span>

                            <span class="charge-toggle">
                                <input type="checkbox" id="taxEnabled" name="tax_enabled" value="1"
                                    {{ old('_token') ? (old('tax_enabled') ? 'checked' : '') : 'checked' }}>
                                <span class="charge-toggle-text">Aktif</span>
                            </span>

                        </label>

                        <input type="number" id="taxAmount" value="{{ old('tax', 0) }}" min="0" step="1"
                            readonly
                            style="
                                font-weight:700;
                                color:#6F4936;
                                background:#FCF9F6;
                                cursor:not-allowed;
                            ">
                    </div>

                    <div class="form-group">

                        <label class="charge-toggle-label">

                            <span>Service Charge <span style="color:#A9714F;">(5%)</span></span>

                            <span class="charge-toggle">
                                <input type="checkbox" id="serviceEnabled" name="service_enabled" value="1"
                                    {{ old('service_enabled', '') ? 'checked' : '' }}>
                                <span class="charge-toggle-text">Aktif</span>
                            </span>

                        </label>

                        <input type="number" id="serviceChargeAmount" value="{{ old('service_charge', 0) }}"
                            min="0" step="1" readonly
                            style="
                                font-weight:700;
                                color:#6F4936;
                                background:#FCF9F6;
                                cursor:not-allowed;
                            ">
                    </div>

                    <div class="form-group">
                        <label>Total Akhir (otomatis)</label>
                        <input type="text" id="totalDisplay" value="Rp 0" disabled
                            style="font-weight:800; color:#2B1710;">
                    </div>

                    <div class="form-group">
                        <label>Nominal Dibayar (Rp)</label>
                        <input type="number" name="payment_amount" id="paymentAmountInput"
                            placeholder="Kosong = sama dengan total" value="{{ old('payment_amount') }}" min="0"
                            step="1">
                    </div>

                </div>

            </div>

            <div class="filter-card" style="margin-bottom: 20px;">
                <div class="filter-header">
                    <div>
                        <span class="section-eyebrow">DAMPAK</span>
                        <h3>Stok &amp; Stamp</h3>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <label
                        style="display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:#4A3A31;cursor:pointer;">
                        <input type="checkbox" name="deduct_stock" value="1"
                            style="margin-top:3px;accent-color:#6F4936;"
                            {{ old('_token') ? (old('deduct_stock') ? 'checked' : '') : 'checked' }}>
                        <span><b>Kurangi stok produk.</b> Aktifkan jika stok di sistem belum berkurang untuk penjualan ini.
                            Matikan jika stok fisik sudah Anda sesuaikan lewat stok opname / koreksi manual.</span>
                    </label>
                    <label
                        style="display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:#4A3A31;cursor:pointer;">
                        <input type="checkbox" name="award_stamp" value="1"
                            style="margin-top:3px;accent-color:#6F4936;"
                            {{ old('_token') ? (old('award_stamp') ? 'checked' : '') : 'checked' }}>
                        <span><b>Berikan stamp ke member</b> (hanya jika Kode Member diisi). Aturan sama dengan transaksi
                            kasir:
                            maksimal 1 stamp per tanggal transaksi (tanpa minimal belanja).</span>
                    </label>
                </div>
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <a href="{{ route('orders.index') }}" class="btn-reset"
                    style="width:auto; padding:0 20px; display:inline-flex; align-items:center;">Batal</a>
                <button type="button" class="btn-primary" id="openInsertModal">
                    <i data-lucide="plus-circle"></i>
                    Sisipkan Transaksi
                </button>
            </div>

        </form>

    </div>


    {{-- ======================================================
         MODAL KONFIRMASI SISIPKAN TRANSAKSI
    ======================================================= --}}
    <div class="ins-modal" id="insModal" aria-hidden="true">
        <div class="ins-backdrop" data-close></div>

        <div class="ins-dialog" role="dialog" aria-modal="true" aria-labelledby="insTitle">

            <div class="ins-icon"><i data-lucide="history"></i></div>

            <h3 id="insTitle">Sisipkan transaksi ini?</h3>
            <p class="ins-sub">Order baru akan dibuat pada tanggal yang dipilih. Order lain tidak berubah.</p>

            <div class="ins-summary">
                <div><span>Tanggal transaksi</span><strong id="insDate">-</strong></div>
                <div><span>Kasir</span><strong id="insCashier">-</strong></div>
                <div><span>Pembayaran</span><strong id="insMethod">-</strong></div>
                <div><span>Member</span><strong id="insMember">-</strong></div>
                <div><span>Jumlah item</span><strong id="insItems">-</strong></div>
                <div class="ins-total"><span>Total</span><strong id="insTotal">-</strong></div>
            </div>

            <ul class="ins-effects" id="insEffects"></ul>

            <div class="ins-warn" id="insWarn" hidden>
                <i data-lucide="alert-triangle"></i>
                <span id="insWarnText"></span>
            </div>

            <div class="ins-actions">
                <button type="button" class="ins-btn ghost" data-close>Periksa lagi</button>
                <button type="button" class="ins-btn primary" id="insConfirm">
                    <span class="ins-btn-label">Ya, Sisipkan</span>
                </button>
            </div>
        </div>
    </div>

@endsection

@push('css')
    <style>
        .charge-toggle-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .charge-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #A9714F;
            cursor: pointer;
            user-select: none;
        }

        .charge-toggle input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #6F4936;
            cursor: pointer;
        }

        .charge-toggle-text {
            letter-spacing: 0.02em;
        }

        .form-group.charge-disabled input[type="number"][readonly] {
            opacity: 0.5;
        }

        /* ===== Modal konfirmasi sisip transaksi ===== */
        .ins-modal {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .ins-modal.open {
            display: flex;
        }

        .ins-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(43, 23, 16, .55);
            backdrop-filter: blur(4px);
            animation: insFade .2s ease;
        }

        .ins-dialog {
            position: relative;
            width: 100%;
            max-width: 460px;
            background: #fff;
            border-radius: 26px;
            padding: 34px 32px 28px;
            box-shadow: 0 30px 80px rgba(43, 23, 16, .35);
            text-align: center;
            animation: insPop .25s cubic-bezier(.2, .9, .3, 1.2);
            max-height: calc(100vh - 40px);
            overflow-y: auto;
        }

        .ins-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            border-radius: 20px;
            display: grid;
            place-items: center;
            color: #fff;
            background: linear-gradient(135deg, #351C13, #6F4936);
            box-shadow: 0 12px 26px rgba(111, 73, 54, .35);
        }

        .ins-icon svg {
            width: 28px;
            height: 28px;
        }

        .ins-dialog h3 {
            margin: 0 0 6px;
            font-size: 21px;
            color: #2B1710;
            letter-spacing: -.3px;
        }

        .ins-sub {
            margin: 0 0 20px;
            font-size: 13.5px;
            color: #8a7b70;
            line-height: 1.6;
        }

        .ins-summary {
            text-align: left;
            background: #FBF7F2;
            border: 1px dashed #E3D3C3;
            border-radius: 18px;
            padding: 8px 18px;
            margin-bottom: 14px;
        }

        .ins-summary>div {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            padding: 10px 0;
            font-size: 13.5px;
            border-bottom: 1px solid #F0E6DB;
        }

        .ins-summary>div:last-child {
            border-bottom: 0;
        }

        .ins-summary span {
            color: #8a7b70;
        }

        .ins-summary strong {
            color: #2B1710;
            font-weight: 600;
            text-align: right;
        }

        .ins-summary .ins-total strong {
            font-size: 18px;
            font-weight: 800;
            color: #6F4936;
        }

        .ins-effects {
            list-style: none;
            margin: 0 0 14px;
            padding: 0;
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .ins-effects li {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            font-size: 13px;
            color: #4A3A31;
            line-height: 1.5;
        }

        .ins-effects li:before {
            content: "✓";
            flex: 0 0 auto;
            width: 20px;
            height: 20px;
            margin-top: 1px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 11px;
            font-weight: 700;
            color: #4f7a68;
            background: #E6F1EB;
        }

        .ins-effects li.off:before {
            content: "–";
            color: #8a7b70;
            background: #F1ECE6;
        }

        .ins-warn {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            text-align: left;
            background: #FDF3E7;
            border: 1px solid #F1D9B8;
            color: #8A5A1F;
            border-radius: 14px;
            padding: 12px 14px;
            font-size: 12.5px;
            line-height: 1.55;
            margin-bottom: 14px;
        }

        .ins-warn[hidden] {
            display: none;
        }

        .ins-warn svg {
            flex: 0 0 auto;
            width: 18px;
            height: 18px;
            margin-top: 1px;
        }

        .ins-actions {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }

        .ins-btn {
            flex: 1;
            height: 50px;
            border-radius: 15px;
            border: 0;
            font: inherit;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s, box-shadow .2s, background .2s;
        }

        .ins-btn:active {
            transform: scale(.98);
        }

        .ins-btn.ghost {
            background: #F4ECE4;
            color: #6F4936;
        }

        .ins-btn.ghost:hover {
            background: #EDE1D5;
        }

        .ins-btn.primary {
            color: #fff;
            background: linear-gradient(135deg, #351C13, #6F4936);
            box-shadow: 0 10px 22px rgba(111, 73, 54, .32);
        }

        .ins-btn.primary:hover {
            box-shadow: 0 14px 28px rgba(111, 73, 54, .42);
        }

        .ins-btn[disabled] {
            opacity: .7;
            cursor: wait;
        }

        @keyframes insFade {
            from {
                opacity: 0
            }

            to {
                opacity: 1
            }
        }

        @keyframes insPop {
            from {
                opacity: 0;
                transform: translateY(14px) scale(.96)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @media (max-width: 520px) {
            .ins-dialog {
                padding: 28px 22px 22px;
            }

            .ins-actions {
                flex-direction: column-reverse;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const itemsBody = document.getElementById('itemsBody');
            const addItemBtn = document.getElementById('addItemBtn');

            const discountInput = document.getElementById('discountAmount');
            const taxInput = document.getElementById('taxAmount');
            const serviceInput = document.getElementById('serviceChargeAmount');
            const subTotalDisplay = document.getElementById('subTotalDisplay');
            const totalDisplay = document.getElementById('totalDisplay');
            const paymentAmountInput = document.getElementById('paymentAmountInput');

            const taxEnabledCheckbox = document.getElementById('taxEnabled');
            const serviceEnabledCheckbox = document.getElementById('serviceEnabled');

            const productOptionsHtml = document.querySelector('.item-product')?.innerHTML || '';

            function formatRupiah(value) {
                return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
            }

            function formatQty(value) {
                // Tampilkan tanpa trailing zero, tapi tetap mendukung desimal
                // (mis. 1.7, 1.242, dst) untuk produk yang dijual per ons/gram.
                const rounded = Math.round(value * 1000) / 1000;
                return rounded.toString();
            }

            function updateToggleVisual(checkbox, input) {
                const wrapper = input.closest('.form-group');
                if (!wrapper) return;
                wrapper.classList.toggle('charge-disabled', !checkbox.checked);
            }

            function recalcAll() {

                let subTotal = 0;
                let totalItem = 0;

                /*
                |--------------------------------------------------------------------------
                | HITUNG ITEM
                |--------------------------------------------------------------------------
                */

                document.querySelectorAll('.item-row').forEach(function(row) {

                    const qtyInput =
                        row.querySelector('.item-qty');

                    const priceInput =
                        row.querySelector('.item-price');

                    const subtotalElement =
                        row.querySelector('.item-subtotal');

                    const qty =
                        parseFloat(qtyInput.value) || 0;

                    const price =
                        parseFloat(priceInput.value) || 0;

                    const rowSubtotal =
                        qty * price;

                    subtotalElement.textContent =
                        formatRupiah(Math.round(rowSubtotal));

                    subTotal += rowSubtotal;

                    totalItem += qty;
                });


                /*
                |--------------------------------------------------------------------------
                | DISKON
                |--------------------------------------------------------------------------
                */

                const discount =
                    parseFloat(discountInput.value) || 0;


                /*
                |--------------------------------------------------------------------------
                | PAJAK 10% (BISA DIAKTIFKAN / DINONAKTIFKAN)
                |--------------------------------------------------------------------------
                */

                const taxableAmount =
                    Math.max(0, subTotal - discount);

                const taxEnabled = !!(taxEnabledCheckbox && taxEnabledCheckbox.checked);

                const tax =
                    taxEnabled ? Math.round(taxableAmount * 0.10) : 0;

                taxInput.value = tax;

                updateToggleVisual(taxEnabledCheckbox, taxInput);


                /*
                |--------------------------------------------------------------------------
                | SERVICE CHARGE 5% (BISA DIAKTIFKAN / DINONAKTIFKAN)
                |--------------------------------------------------------------------------
                */

                const serviceEnabled = !!(serviceEnabledCheckbox && serviceEnabledCheckbox.checked);

                const service =
                    serviceEnabled ? Math.round(subTotal * 0.05) : 0;

                serviceInput.value = service;

                updateToggleVisual(serviceEnabledCheckbox, serviceInput);


                /*
                |--------------------------------------------------------------------------
                | TOTAL AKHIR
                |--------------------------------------------------------------------------
                */

                const total =
                    taxableAmount +
                    tax +
                    service;


                /*
                |--------------------------------------------------------------------------
                | UPDATE DISPLAY
                |--------------------------------------------------------------------------
                */

                subTotalDisplay.value =
                    formatRupiah(Math.round(subTotal));

                totalDisplay.value =
                    formatRupiah(Math.round(total));


                /*
                |--------------------------------------------------------------------------
                | TOTAL ITEM
                |--------------------------------------------------------------------------
                */

                const totalItemDisplay =
                    document.getElementById('totalItemDisplay');

                if (totalItemDisplay) {

                    totalItemDisplay.textContent =
                        formatQty(totalItem);
                }


                /*
                |--------------------------------------------------------------------------
                | NOMINAL DIBAYAR
                |--------------------------------------------------------------------------
                */

                if (!paymentAmountInput.dataset.touched) {

                    paymentAmountInput.value =
                        Math.max(
                            0,
                            Math.round(total)
                        );
                }
            }

            paymentAmountInput.addEventListener('input', function() {
                paymentAmountInput.dataset.touched = 'true';
            });

            if (taxEnabledCheckbox) {
                taxEnabledCheckbox.addEventListener('change', recalcAll);
            }

            if (serviceEnabledCheckbox) {
                serviceEnabledCheckbox.addEventListener('change', recalcAll);
            }

            function reindexRows() {
                document.querySelectorAll('.item-row').forEach(function(row, index) {
                    row.querySelector('.item-product').setAttribute('name', `items[${index}][product_id]`);
                    row.querySelector('.item-qty').setAttribute('name', `items[${index}][quantity]`);
                    row.querySelector('.item-price').setAttribute('name', `items[${index}][price]`);
                });
            }

            function bindRowEvents(row) {
                row.querySelector('.item-qty').addEventListener('input', recalcAll);
                row.querySelector('.item-price').addEventListener('input', recalcAll);

                row.querySelector('.item-product').addEventListener('change', function(e) {
                    const selected = e.target.selectedOptions[0];
                    const price = selected ? selected.dataset.price : 0;
                    row.querySelector('.item-price').value = price;
                    recalcAll();
                });

                row.querySelector('.remove-item-btn').addEventListener('click', function() {
                    if (document.querySelectorAll('.item-row').length <= 1) {
                        alert('Order harus punya minimal 1 item.');
                        return;
                    }
                    row.remove();
                    reindexRows();
                    recalcAll();
                });
            }

            document.querySelectorAll('.item-row').forEach(bindRowEvents);

            (function() {
                const r = document.querySelector('.item-row');
                const o = r.querySelector('.item-product').selectedOptions[0];
                if (o && !parseFloat(r.querySelector('.item-price').value)) {
                    r.querySelector('.item-price').value = o.dataset.price || 0;
                }
            })();

            addItemBtn.addEventListener('click', function() {
                const first = document.querySelector('.item-row');
                const row = first.cloneNode(true);

                row.querySelector('.item-qty').value = 1;
                row.querySelector('.item-price').value = 0;
                row.querySelector('.item-subtotal').textContent = 'Rp 0';

                itemsBody.appendChild(row);
                bindRowEvents(row);
                reindexRows();

                const firstOption = row.querySelector('.item-product').selectedOptions[0];
                if (firstOption) {
                    row.querySelector('.item-price').value = firstOption.dataset.price || 0;
                }

                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }

                recalcAll();
            });

            [discountInput].forEach(function(el) {
                el.addEventListener('input', recalcAll);
            });

            recalcAll();
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const form = document.getElementById('insertOrderForm');
            const modal = document.getElementById('insModal');
            const openBtn = document.getElementById('openInsertModal');
            const confirmBtn = document.getElementById('insConfirm');

            if (!form || !modal || !openBtn) return;

            const $ = (id) => document.getElementById(id);
            const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
                'September', 'Oktober', 'November', 'Desember'
            ];

            function selectedText(name) {
                const el = form.querySelector('[name="' + name + '"]');
                return el && el.selectedOptions[0] ? el.selectedOptions[0].textContent.trim() : '-';
            }

            function fillModal() {
                const raw = form.querySelector('[name="transaction_time"]').value; // 2026-11-20T14:30
                const d = new Date(raw);
                const dateText = isNaN(d) ? '-' :
                    d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear() + ', ' +
                    String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');

                $('insDate').textContent = dateText;
                $('insCashier').textContent = selectedText('cashier_id');
                $('insMethod').textContent = selectedText('payment_method');

                const member = form.querySelector('[name="member_code"]').value.trim();
                $('insMember').textContent = member || 'Tanpa member';

                $('insItems').textContent = ($('totalItemDisplay') ? $('totalItemDisplay').textContent : '-') +
                    ' item';
                $('insTotal').textContent = $('totalDisplay') ? $('totalDisplay').value : '-';

                // dampak
                const deduct = form.querySelector('[name="deduct_stock"]').checked;
                const stamp = form.querySelector('[name="award_stamp"]').checked;
                const effects = [
                    ['Order baru dibuat dengan nomor baru; order lain tidak berubah.', true],
                    [deduct ? 'Stok produk akan dikurangi.' : 'Stok produk tidak diubah.', deduct],
                    [member ? (stamp ? 'Stamp member dihitung (maks. 1 per tanggal transaksi).' :
                            'Stamp member tidak diberikan.') :
                        'Tanpa member, tidak ada stamp.', member && stamp
                    ],
                    ['Tercatat di jejak audit beserta alasan penyisipan.', true],
                ];
                $('insEffects').innerHTML = effects.map(function(e) {
                    return '<li class="' + (e[1] ? '' : 'off') + '">' + e[0] + '</li>';
                }).join('');

                // peringatan jika bukan bulan berjalan
                const warn = $('insWarn');
                const now = new Date();
                if (!isNaN(d) && (d.getFullYear() !== now.getFullYear() || d.getMonth() !== now.getMonth())) {
                    $('insWarnText').textContent = 'Transaksi ini masuk ke laporan ' + MONTHS[d.getMonth()] + ' ' +
                        d.getFullYear() + '. Pendapatan dan pajak bulan tersebut akan bertambah.';
                    warn.hidden = false;
                } else {
                    warn.hidden = true;
                }

                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            function openModal() {
                if (!form.reportValidity()) return; // tampilkan pesan isian wajib bawaan browser
                fillModal();
                modal.classList.add('open');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                confirmBtn.focus();
            }

            function closeModal() {
                modal.classList.remove('open');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            openBtn.addEventListener('click', openModal);

            modal.querySelectorAll('[data-close]').forEach(function(el) {
                el.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
            });

            confirmBtn.addEventListener('click', function() {
                confirmBtn.disabled = true; // cegah dobel submit
                confirmBtn.querySelector('.ins-btn-label').textContent = 'Menyimpan…';
                form.submit();
            });
        });
    </script>
@endpush
