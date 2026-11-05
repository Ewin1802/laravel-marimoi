@extends('layouts.app')

@section('title', 'Pajak Dipungut Instansi')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/tax-payments.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tax-withholdings.css') }}">
@endpush

@section('content')
    @php $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

    <div class="page-header">
        <div>
            <h2>Pajak Dipungut Instansi</h2>
            <p>Arsip pajak yang diambil dan disetor langsung oleh dinas ke RKUD, lengkap dengan bukti.</p>
        </div>

        <a href="{{ route('orders.index') }}" class="btn btn-primary">
            <i data-lucide="receipt-text"></i> Catat dari Transaksi
        </a>
    </div>

    @if (session('success'))
        <div class="tp-alert">{{ session('success') }}</div>
    @endif

    {{-- RINGKASAN --}}
    <div class="tw-hero">
        <div class="tw-stat a">
            <small>Total Disetor Instansi</small>
            <strong>{{ $rp($total) }}</strong>
            <span>Langsung ke RKUD, tidak melalui kas cafe</span>
        </div>
        <div class="tw-stat b">
            <small>Jumlah Catatan</small>
            <strong>{{ number_format($count, 0, ',', '.') }}</strong>
            <span>Transaksi dengan pajak dipungut instansi</span>
        </div>
        <div class="tw-stat c">
            <small>Diterima Cafe</small>
            <strong>{{ $rp($billTotal - $total) }}</strong>
            <span>Dari total bill {{ $rp($billTotal) }}</span>
        </div>
    </div>

    <div class="tw-note">
        <i data-lucide="shield-check"></i>
        <div>
            Bill pada transaksi <b>tidak berubah</b>. Nilai di sini dikurangkan pada dashboard dan laporan
            sehingga yang tampil adalah uang yang benar-benar diterima cafe. Simpan bukti setor ke RKUD /
            berita acara PPTK sebagai dokumen pendukung pemeriksaan.
        </div>
    </div>

    <div class="tw-panel">
        <div class="tw-bar">
            <div>
                <h3>Daftar Catatan</h3>
                <p>Diurutkan dari tanggal setor terbaru.</p>
            </div>

            <form method="GET" class="tw-search">
                <i data-lucide="search"></i>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari dinas, PPTK, atau referensi…">
            </form>
        </div>

        <div class="tw-scroll">
            <table class="tw-table">
                <thead>
                    <tr>
                        <th>Dinas / Instansi</th>
                        <th>Transaksi</th>
                        <th>Tgl Setor</th>
                        <th class="num">Pajak Disetor</th>
                        <th>Referensi</th>
                        <th>Bukti</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $it)
                        <tr>
                            <td>
                                <div class="tw-agency">
                                    <span class="tw-avatar">{{ strtoupper(mb_substr($it->agency_name, 0, 1)) }}</span>
                                    <div>
                                        <b>{{ $it->agency_name }}</b>
                                        <small>PPTK: {{ $it->pptk_name }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="tw-chip">INV{{ str_pad($it->order_id, 6, '0', STR_PAD_LEFT) }}</span>
                                <span class="tw-sub">
                                    {{ $it->order ? \Carbon\Carbon::parse($it->order->transaction_time)->format('d M Y') : '-' }}
                                </span>
                            </td>
                            <td>{{ $it->deposit_date->format('d M Y') }}</td>
                            <td class="num">
                                <span class="tw-amount">{{ $rp($it->amount) }}</span>
                                @if ($it->order)
                                    <span class="tw-amount-sub">Diterima {{ $rp($it->order->total - $it->amount) }}</span>
                                @endif
                            </td>
                            <td>{{ $it->reference ?: '—' }}</td>
                            <td>
                                <a href="{{ $it->proof_url }}" target="_blank" class="tw-proof" title="Lihat bukti">
                                    <img src="{{ $it->proof_url }}" alt="Bukti setor" loading="lazy">
                                </a>
                            </td>
                            <td>
                                <div class="tw-actions">
                                    <a href="{{ route('tax-withholdings.edit', $it) }}" class="tw-act" title="Ubah">
                                        <i data-lucide="pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('tax-withholdings.destroy', $it) }}"
                                        onsubmit="return confirm('Hapus catatan ini? Pendapatan dashboard akan kembali sesuai bill.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tw-act danger" title="Hapus">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="tw-empty">
                                    <div class="ic"><i data-lucide="file-check"></i></div>
                                    <h4>Belum ada catatan</h4>
                                    <p>Buka daftar Transaksi, lalu klik ikon file-check pada order dinas yang pajaknya disetor langsung.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="tw-foot">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
