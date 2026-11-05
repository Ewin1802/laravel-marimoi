@extends('layouts.app')

@section('title', 'Pajak Dipungut Instansi')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/tax-payments.css') }}">
@endpush

@section('content')
    <div class="page-header">
        <div>
            <h2>Ubah Pajak Dipungut Instansi</h2>
            <p>Pajak yang diambil dan disetor langsung oleh instansi ke kas daerah.</p>
        </div>
        <a href="{{ route('tax-withholdings.index') }}" class="btn btn-light"><i data-lucide="arrow-left"></i> Kembali</a>
    </div>

    <form action="{{ route('tax-withholdings.update', $item) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('pages.tax-withholdings._form')
    </form>
@endsection
