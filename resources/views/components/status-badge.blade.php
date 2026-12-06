@props(['status', 'label' => null])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $text = $label ?? match ($value) {
        'MENUNGGU' => 'Menunggu',
        'DISETUJUI', 'LUNAS', 'DITERIMA' => 'Selesai',
        'DITOLAK', 'VOID', 'GAGAL', 'BATAL' => 'Dibatalkan',
        'DRAFT' => 'Draft',
        'DIKIRIM' => 'Dikirim',
        'BUKA' => 'Buka',
        'TERTUTUP' => 'Tutup',
        'PENDING' => 'Pending',
        'TUNAI' => 'Tunai',
        'QRIS' => 'QRIS',
        'TRANSFER' => 'Transfer',
        'BAIK' => 'Baik',
        'RUSAK' => 'Rusak',
        'AMBIL' => 'Ambil',
        'SETOR' => 'Setor',
        'REFUND' => 'Refund',
        'TERKIRIM' => 'Terkirim',
        default => \Illuminate\Support\Str::headline($value ?: '-'),
    };
    $style = match ($value) {
        'MENUNGGU', 'PENDING', 'DRAFT' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'DISETUJUI', 'LUNAS', 'DITERIMA', 'TERKIRIM', 'BAIK', 'SETOR' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'DITOLAK', 'VOID', 'GAGAL', 'BATAL', 'RUSAK', 'AMBIL', 'REFUND' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'DIKIRIM', 'BUKA', 'TRANSFER' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'TUNAI' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'QRIS' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'TERTUTUP' => 'bg-slate-100 text-slate-600 ring-slate-200',
        default => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$style}"]) }}>{{ $text }}</span>
