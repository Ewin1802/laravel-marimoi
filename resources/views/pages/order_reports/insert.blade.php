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
                <p>Input transaksi susulan (mis. kasir lupa menginput). Order baru dibuat dengan tanggal yang Anda pilih; order lain tidak berubah.</p>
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
                • Masuk ke laporan <b>sesuai tanggal transaksi</b> yang dipilih (dashboard, laporan order, pajak bulan itu).<br>
                • Di aplikasi kasir: buka <b>Riwayat Penjualan</b>, pilih tanggalnya, tekan <b>Sync Data</b>, lalu <b>Print</b> struk.<br>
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
                            value="{{ old('transaction_time', $defaultTime) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="form-group">
                        <label>Kasir</label>
                        <select name="cashier_id" required>
                            @foreach ($cashiers as $c)
                                <option value="{{ $c->id }}" @selected(old('cashier_id') == $c->id)>{{ $c->name }}</option>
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
                        <input type="text" name="member_code" value="{{ old('member_code') }}" placeholder="MM-XXXXXXXXXX">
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
                            <p>Pilih produk, jumlah, dan harga. Harga otomatis terisi dari harga produk saat ini &mdash; ubah jika harga saat itu berbeda.</p>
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
                                                <option value="{{ $product->id }}" data-price="{{ (int) $product->price }}">
                                                    {{ $product->name }} (stok {{ rtrim(rtrim(number_format((float) $product->stock, 2, '.', ''), '0'), '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td class="qty-cell">
                                    <div class="number-input-wrapper">
                                        <input type="number" name="items[0][quantity]" class="item-qty" value="1" min="0.01" step="any" required>
                                    </div>
                                </td>
                                <td class="price-cell">
                                    <div class="price-input-wrapper">
                                        <span class="currency-prefix">Rp</span>
                                        <input type="number" name="items[0][price]" class="item-price" value="0" min="0" step="1" required>
                                    </div>
                                </td>
                                <td class="subtotal-cell">
                                    <div class="subtotal-content">
                                        <span class="subtotal-label">Subtotal</span>
                                        <strong class="item-subtotal">Rp 0</strong>
                                    </div>
                                </td>
                                <td class="action-cell">
                                    <button type="button" class="action-button delete remove-item-btn" title="Hapus item">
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
                        <input type="text" id="subTotalDisplay"
                            value="Rp 0" disabled>
                    </div>

                    <div class="form-group">
                        <label>Diskon (Rp)</label>
                        <input type="number" name="discount_amount" id="discountAmount"
                            value="{{ old('discount_amount', 0) }}" min="0"
                            step="1">
                    </div>

                    <div class="form-group">

                        <label class="charge-toggle-label">

                            <span>Pajak <span style="color:#A9714F;">(10%)</span></span>

                            <span class="charge-toggle">
                                <input type="checkbox" id="taxEnabled"
                                    name="tax_enabled" value="1" {{ old('_token') ? (old('tax_enabled') ? 'checked' : '') : 'checked' }}>
                                <span class="charge-toggle-text">Aktif</span>
                            </span>

                        </label>

                        <input type="number" id="taxAmount" value="{{ old('tax', 0) }}"
                            min="0" step="1" readonly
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
                                <input type="checkbox" id="serviceEnabled"
                                    name="service_enabled" value="1" {{ old('service_enabled', '') ? 'checked' : '' }}>
                                <span class="charge-toggle-text">Aktif</span>
                            </span>

                        </label>

                        <input type="number" id="serviceChargeAmount"
                            value="{{ old('service_charge', 0) }}" min="0"
                            step="1" readonly
                            style="
                                font-weight:700;
                                color:#6F4936;
                                background:#FCF9F6;
                                cursor:not-allowed;
                            ">
                    </div>

                    <div class="form-group">
                        <label>Total Akhir (otomatis)</label>
                        <input type="text" id="totalDisplay"
                            value="Rp 0" disabled
                            style="font-weight:800; color:#2B1710;">
                    </div>

                    <div class="form-group">
                        <label>Nominal Dibayar (Rp)</label>
                        <input type="number" name="payment_amount" id="paymentAmountInput" placeholder="Kosong = sama dengan total"
                            value="{{ old('payment_amount') }}" min="0"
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
                    <label style="display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:#4A3A31;cursor:pointer;">
                        <input type="checkbox" name="deduct_stock" value="1" style="margin-top:3px;accent-color:#6F4936;"
                            {{ old('_token') ? (old('deduct_stock') ? 'checked' : '') : 'checked' }}>
                        <span><b>Kurangi stok produk.</b> Aktifkan jika stok di sistem belum berkurang untuk penjualan ini.
                            Matikan jika stok fisik sudah Anda sesuaikan lewat stok opname / koreksi manual.</span>
                    </label>
                    <label style="display:flex;gap:10px;align-items:flex-start;font-size:13.5px;color:#4A3A31;cursor:pointer;">
                        <input type="checkbox" name="award_stamp" value="1" style="margin-top:3px;accent-color:#6F4936;"
                            {{ old('_token') ? (old('award_stamp') ? 'checked' : '') : 'checked' }}>
                        <span><b>Berikan stamp ke member</b> (hanya jika Kode Member diisi). Aturan sama dengan transaksi kasir:
                            maksimal 1 stamp per tanggal transaksi (tanpa minimal belanja).</span>
                    </label>
                </div>
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <a href="{{ route('orders.index') }}" class="btn-reset"
                    style="width:auto; padding:0 20px; display:inline-flex; align-items:center;">Batal</a>
                <button type="submit" class="btn-primary" onclick="return confirm('Sisipkan transaksi ini? Order baru akan dibuat pada tanggal yang dipilih.');">
                    <i data-lucide="plus-circle"></i>
                    Sisipkan Transaksi
                </button>
            </div>

        </form>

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

            (function () {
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
@endpush
