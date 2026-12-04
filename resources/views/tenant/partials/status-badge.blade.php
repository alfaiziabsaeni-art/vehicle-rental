{{-- Badge status booking. Pakai: @include('tenant.partials.status-badge', ['status' => $appointment->status, 'label' => $appointment->statusLabel()]) --}}
@php
    $warna = [
        'pending_payment' => 'badge-kuning',
        'confirmed'       => 'badge-hijau',
        'approved'        => 'badge-hijau',
        'in_use'          => 'badge-biru',
        'completed'       => '',
        'cancelled'       => 'badge-merah',
        // status pembayaran
        'unpaid'          => 'badge-kuning',
        'pending'         => 'badge-kuning',
        'paid'            => 'badge-hijau',
        'expired'         => 'badge-merah',
        'rejected'        => 'badge-merah',
        'failed'          => 'badge-merah',
    ][$status] ?? '';
@endphp
<span class="badge {{ $warna }}">{{ $label }}</span>