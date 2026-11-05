@extends('layouts.app')

@section('title', 'Langganan')

@section('content')
    @php
        $rp = fn($n) => "Rp\u{00A0}" . number_format((float) ($n ?? 0), 0, ',', '.');
        $state = $sub->state();
        $tone = [
            'trial' => 'tone-blue', 'active' => 'tone-green', 'grace' => 'tone-amber',
            'expired' => 'tone-red', 'suspended' => 'tone-red', 'pending' => 'tone-gray',
        ][$state] ?? 'tone-gray';
        $fmt = fn($d) => $d ? $d->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') : '-';
        $statusLabel = ['pending' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak'];
        $statusTone = ['pending' => 'tone-amber', 'confirmed' => 'tone-green', 'rejected' => 'tone-red'];
    @endphp

    <div class="crud-page">
        <div class="p-header">
            <div>
                <span class="p-eyebrow">Toko</span>
                <h1>Langganan</h1>
                <p>Masa aktif dihitung dengan jam server. Perpanjang dengan transfer, lalu kirim buktinya di sini.</p>
            </div>
        </div>

        <div class="p-form-layout">
            <div class="p-form-main">
                <section class="p-card p-section">
                    <div class="p-section-head">
                        <span class="p-section-icon"><i data-lucide="shield-check"></i></span>
                        <div>
                            <h3>Status <span class="s-badge {{ $tone }}">{{ $sub->label() }}</span></h3>
                            <p>
                                @switch($state)
                                    @case('trial') Masa uji coba berakhir {{ $fmt($store->trial_ends_at) }}. @break
                                    @case('active') Aktif sampai {{ $fmt($store->paid_until) }}. @break
                                    @case('grace') Langganan berakhir {{ $fmt($store->paid_until) }}. Kasir masih bisa transaksi sampai {{ $fmt($sub->graceEndsAt()) }}. @break
                                    @case('expired') Masa aktif habis. Data hanya bisa dilihat; kasir tidak bisa membuat transaksi baru. @break
                                    @case('suspended') Toko diblokir admin{{ $store->suspend_reason ? ': ' . $store->suspend_reason : '' }}. @break
                                    @default Menunggu persetujuan admin.
                                @endswitch
                            </p>
                        </div>
                    </div>

                    <dl class="s-kv">
                        <dt>Disetujui</dt><dd>{{ $fmt($store->approved_at) }}</dd>
                        <dt>Trial berakhir</dt><dd>{{ $fmt($store->trial_ends_at) }}</dd>
                        <dt>Berbayar sampai</dt><dd>{{ $fmt($store->paid_until) }}</dd>
                        @if ($sub->daysLeft() !== null)
                            <dt>Sisa</dt><dd>{{ $sub->daysLeft() }} hari</dd>
                        @endif
                    </dl>
                </section>

                <section class="p-card p-section">
                    <div class="p-section-head">
                        <span class="p-section-icon"><i data-lucide="send"></i></span>
                        <div>
                            <h3>Perpanjang</h3>
                            <p>Transfer sesuai harga paket, lalu kirim bukti. Bila masih trial atau aktif, periode baru disambung dari tanggal berakhir — hari Anda tidak hangus.</p>
                        </div>
                    </div>

                    @if ($instructions)
                        <div class="p-notice is-warning" role="note">
                            <i data-lucide="landmark"></i>
                            <div style="white-space:pre-line">{{ $instructions }}</div>
                        </div>
                    @endif

                    @if ($hasPending)
                        <div class="p-notice is-warning" role="status">
                            <i data-lucide="clock"></i>
                            <div><strong>Pembayaran sedang diperiksa.</strong> <span>Anda bisa mengirim lagi setelah yang ini diproses.</span></div>
                        </div>
                    @elseif ($plans->isEmpty())
                        <p class="p-hint">Belum ada paket aktif. Hubungi admin.</p>
                    @else
                        @if ($errors->any())
                            <div class="p-notice is-danger" role="alert">
                                <i data-lucide="circle-alert"></i>
                                <div><span>{{ $errors->first() }}</span></div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('billing.store') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="s-plans" role="radiogroup" aria-label="Pilih paket">
                                @foreach ($plans as $plan)
                                    <label class="s-plan">
                                        <input type="radio" name="plan_id" value="{{ $plan->id }}" required
                                            @checked(old('plan_id', $plans->first()->id) == $plan->id)>
                                        <strong>{{ $plan->name }}</strong>
                                        <span class="s-price">{{ $rp($plan->price) }}</span>
                                        <small>{{ $plan->duration_months }} bulan</small>
                                    </label>
                                @endforeach
                            </div>

                            {{-- KODE PROMO --}}
                            <div class="bp-promo" id="promoBox" data-url="{{ route('billing.promo') }}">
                                <label for="promo_input">Punya kode promo?</label>
                                <div class="bp-promo-row">
                                    <input type="text" id="promo_input" maxlength="30" autocomplete="off"
                                        value="{{ old('promo_code') }}" placeholder="Masukkan kode" class="bp-promo-input">
                                    <button type="button" class="p-btn p-btn-dark" id="promoApply">Pakai</button>
                                </div>
                                <input type="hidden" name="promo_code" id="promo_code" value="{{ old('promo_code') }}">
                                <small class="bp-promo-msg" id="promoMsg" aria-live="polite">
                                    @error('promo_code'){{ $message }}@enderror
                                </small>
                            </div>

                            <div class="bp-total" id="totalBox" aria-live="polite">
                                <div><span>Harga paket</span><span id="tPrice">-</span></div>
                                <div class="bp-disc" id="tDiscRow" hidden><span id="tDiscLabel">Potongan</span><span id="tDisc">-</span></div>
                                <div class="bp-grand"><span>Total transfer</span><strong id="tTotal">-</strong></div>
                            </div>

                            <div class="p-grid" style="margin-top:14px">
                                <div class="p-field">
                                    <label for="sender_name">Nama pengirim <span class="req">*</span></label>
                                    <input type="text" id="sender_name" name="sender_name" required maxlength="100"
                                        value="{{ old('sender_name') }}" placeholder="Sesuai rekening pengirim">
                                </div>
                                <div class="p-field">
                                    <label for="bank_name">Bank pengirim</label>
                                    <input type="text" id="bank_name" name="bank_name" maxlength="50"
                                        value="{{ old('bank_name') }}" placeholder="BCA / BRI / DANA ...">
                                </div>
                                <div class="p-field">
                                    <label for="transferred_at">Tanggal transfer <span class="req">*</span></label>
                                    <input type="date" id="transferred_at" name="transferred_at" required
                                        max="{{ now()->toDateString() }}" value="{{ old('transferred_at', now()->toDateString()) }}">
                                </div>
                                <div class="p-field">
                                    <label for="proof">Foto bukti transfer <span class="req">*</span></label>
                                    <input type="file" id="proof" name="proof" required accept="image/jpeg,image/png">
                                    <small class="p-hint" id="proofHint" hidden>Total Rp0 — bukti transfer tidak perlu.</small>
                                </div>
                                <div class="p-field p-span-2">
                                    <label for="note">Catatan</label>
                                    <input type="text" id="note" name="note" maxlength="500" value="{{ old('note') }}"
                                        placeholder="Opsional">
                                </div>
                            </div>

                            <div class="p-form-actions">
                                <button type="submit" class="p-btn p-btn-primary">
                                    <i data-lucide="send"></i> Kirim Bukti Transfer
                                </button>
                            </div>
                        </form>
                    @endif
                </section>
            </div>

            <aside class="p-form-side">
                <section class="p-card p-section">
                    <div class="p-section-head">
                        <span class="p-section-icon"><i data-lucide="history"></i></span>
                        <div><h3>Riwayat Pembayaran</h3></div>
                    </div>

                    @forelse ($payments as $p)
                        <div class="p-toggle-row">
                            <div>
                                <strong>{{ $p->plan->name ?? 'Paket' }} · {{ $rp($p->amount) }}</strong>
                                @if ($p->promo_code)<span class="s-badge tone-green">{{ $p->promo_code }} −{{ $rp($p->discount_amount) }}</span>@endif
                                <small>
                                    Transfer {{ $p->transferred_at?->translatedFormat('d M Y') ?? '-' }}
                                    @if ($p->period_end) · aktif s/d {{ $p->period_end->translatedFormat('d M Y') }} @endif
                                    @if ($p->review_note) · {{ $p->review_note }} @endif
                                </small>
                            </div>
                            <span class="s-badge {{ $statusTone[$p->status] ?? 'tone-gray' }}">{{ $statusLabel[$p->status] ?? $p->status }}</span>
                        </div>
                    @empty
                        <p class="p-hint">Belum ada pembayaran.</p>
                    @endforelse

                    {{ $payments->links('vendor.pagination.custom') }}
                </section>
            </aside>
        </div>
    </div>
    <style>
        .bp-promo { margin-top: 16px; }
        .bp-promo label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .bp-promo-row { display: flex; gap: 8px; }
        .bp-promo-input { flex: 1; min-width: 0; font-family: ui-monospace, Menlo, Consolas, monospace; letter-spacing: .08em; text-transform: uppercase; }
        .bp-promo-msg { display: block; min-height: 18px; margin-top: 6px; font-size: 12.5px; color: var(--pr, #dc2626); }
        .bp-promo-msg.is-ok { color: #15803d; font-weight: 600; }
        .bp-promo.is-applied .bp-promo-input { border-color: #16a34a; background: #ecfdf3; }
        .bp-total {
            margin-top: 6px;
            padding: 14px 16px;
            border-radius: 14px;
            background: linear-gradient(135deg, #14171c, #2a2f37);
            color: #d6dae0;
            font-size: 13.5px;
        }
        .bp-total > div { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
        .bp-total > div[hidden] { display: none; }
        .bp-disc span:last-child { color: #4ade80; font-weight: 600; }
        .bp-grand { margin-top: 6px; padding-top: 10px !important; border-top: 1px dashed rgba(255, 255, 255, .18); color: #fff; }
        .bp-grand strong { color: #ffae1f; font-size: 20px; }
    </style>
@endsection

@push('scripts')
    <script>
        (() => {
            const box = document.getElementById('promoBox');
            if (!box) return;
            const form = box.closest('form');
            const input = document.getElementById('promo_input');
            const hidden = document.getElementById('promo_code');
            const msg = document.getElementById('promoMsg');
            const proof = document.getElementById('proof');
            const PRICES = @json($plans->pluck('price', 'id'));
            const rp = (n) => 'Rp\u00A0' + Math.round(Number(n) || 0).toLocaleString('id-ID');
            const planId = () => form.querySelector('input[name="plan_id"]:checked')?.value;

            const show = (price, discount, label) => {
                document.getElementById('tPrice').textContent = rp(price);
                document.getElementById('tDiscRow').hidden = !discount;
                document.getElementById('tDisc').textContent = '− ' + rp(discount);
                document.getElementById('tDiscLabel').textContent = label || 'Potongan';
                document.getElementById('tTotal').textContent = rp(price - discount);
                const free = price - discount <= 0;
                proof.required = !free;
                document.getElementById('proofHint').hidden = !free;
            };

            const reset = () => {
                hidden.value = '';
                box.classList.remove('is-applied');
                show(PRICES[planId()] || 0, 0);
            };

            const apply = async () => {
                const code = input.value.trim().toUpperCase();
                input.value = code;
                msg.className = 'bp-promo-msg';
                if (!code) { msg.textContent = ''; return reset(); }

                msg.textContent = 'Memeriksa kode...';
                const url = new URL(box.dataset.url, location.origin);
                url.searchParams.set('code', code);
                url.searchParams.set('plan_id', planId());
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    const json = await res.json();
                    if (!res.ok || json.status !== 'success') throw new Error(json.message || 'Kode tidak bisa dipakai.');
                    const d = json.data;
                    hidden.value = d.promo.code;
                    box.classList.add('is-applied');
                    msg.className = 'bp-promo-msg is-ok';
                    msg.textContent = `✓ ${d.promo.label} — hemat ${rp(d.discount)}`;
                    show(d.price, d.discount, 'Kode ' + d.promo.code);
                } catch (e) {
                    reset();
                    msg.textContent = e.message;
                }
            };

            document.getElementById('promoApply').addEventListener('click', apply);
            input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); apply(); } });
            input.addEventListener('input', () => { if (hidden.value && input.value.trim().toUpperCase() !== hidden.value) reset(); });
            form.querySelectorAll('input[name="plan_id"]').forEach((r) => r.addEventListener('change', () => {
                if (hidden.value || input.value.trim()) apply(); else reset();
            }));

            if (input.value.trim()) apply(); else reset();
        })();
    </script>
@endpush
