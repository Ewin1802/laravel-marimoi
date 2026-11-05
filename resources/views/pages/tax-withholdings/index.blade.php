@extends('layouts.app')

@section('title', 'Pajak Dipungut Instansi')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/tax-payments.css') }}">
@endpush

@section('content')
    <div class="page-header">
        <div>
            <h2>Pajak Dipungut Instansi</h2>
            <p>Arsip pajak yang disetor langsung oleh dinas ke RKUD, lengkap dengan bukti. Catat dari daftar Transaksi.</p>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-primary"><i data-lucide="receipt"></i> Ke Transaksi</a>
    </div>

    @if (session('success'))
        <div class="tp-alert">{{ session('success') }}</div>
    @endif

    <div class="tp-box">
        <form method="GET" style="margin-bottom:14px;display:flex;gap:8px">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari dinas / PPTK / referensi">
            <button class="btn btn-light" type="submit">Cari</button>
        </form>

        <p><strong>Total tercatat: Rp {{ number_format($total, 0, ',', '.') }}</strong></p>

        <div style="overflow-x:auto">
        <table class="tp-table" style="width:100%">
            <thead>
                <tr>
                    <th>Tgl Setor</th><th>Order</th><th>Dinas</th><th>PPTK</th>
                    <th style="text-align:right">Pajak</th><th>Referensi</th><th>Bukti</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $it)
                    <tr>
                        <td>{{ $it->deposit_date->format('d M Y') }}</td>
                        <td>INV{{ str_pad($it->order_id, 6, '0', STR_PAD_LEFT) }}<br>
                            <small>{{ $it->order ? \Carbon\Carbon::parse($it->order->transaction_time)->format('d M Y') : '-' }}</small></td>
                        <td>{{ $it->agency_name }}</td>
                        <td>{{ $it->pptk_name }}</td>
                        <td style="text-align:right">Rp {{ number_format($it->amount, 0, ',', '.') }}</td>
                        <td>{{ $it->reference ?: '-' }}</td>
                        <td><a href="{{ $it->proof_url }}" target="_blank">Lihat</a></td>
                        <td style="white-space:nowrap">
                            <a href="{{ route('tax-withholdings.edit', $it) }}">Ubah</a>
                            <form method="POST" action="{{ route('tax-withholdings.destroy', $it) }}" style="display:inline"
                                onsubmit="return confirm('Hapus catatan ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" style="background:none;border:0;color:#b42318;cursor:pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;padding:24px">Belum ada catatan.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div style="margin-top:14px">{{ $items->links() }}</div>
    </div>
@endsection
