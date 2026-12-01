@extends('layouts.base')
@section('title', 'Struk '.$receipt->receipt_number)

@push('styles')
<style>
@include('receipts.partials.styles')
</style>
@endpush

@section('body')
<div class="container py-4">
    <div class="d-flex flex-wrap gap-2 justify-content-center mb-3 no-print">
        <a href="{{ route('orders.show', $order->order_number) }}" class="btn-ghost btn-sm"><i class="bi bi-arrow-left"></i> Kembali</a>
        <button type="button" class="btn-bs btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
        <a href="{{ route('orders.receipt.pdf', $order->order_number) }}" class="btn-ghost btn-sm"><i class="bi bi-file-earmark-pdf"></i> Unduh PDF</a>
    </div>
    @include('receipts.partials.body')
</div>
@endsection