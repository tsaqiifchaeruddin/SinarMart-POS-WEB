<div class="receipt mx-auto rounded-2xl bg-white p-4 text-[11px] leading-snug text-black shadow-sm">
    @if($data['salinan'])
        <p class="text-center font-bold">** SALINAN #{{ $data['salinanKe'] }} **</p>
        <p class="text-center">Dicetak: {{ $data['waktuCetak'] }}</p>
    @endif

    <p class="text-center text-sm font-bold uppercase tracking-wide">{{ $data['namaToko'] }}</p>
    @foreach(array_filter($data['alamat']) as $baris)
        <p class="text-center">{{ $baris }}</p>
    @endforeach

    <div class="my-2 border-t border-dashed border-black"></div>

    <div class="flex justify-between gap-2"><span>No</span><span class="text-right">{{ $data['nomor'] }}</span></div>
    <div class="flex justify-between gap-2"><span>Tanggal</span><span class="text-right">{{ $data['tanggal'] }}</span></div>
    <div class="flex justify-between gap-2"><span>Kasir</span><span class="text-right">{{ $data['kasir'] }}</span></div>

    <div class="my-2 border-t border-dashed border-black"></div>

    @foreach($data['items'] as $item)
        <p class="font-medium">{{ $item['nama'] }}</p>
        <div class="flex justify-between gap-2">
            <span>{{ $item['qty'] }} × {{ number_format($item['harga'], 0, ',', '.') }}</span>
            <span>{{ number_format($item['jumlah'], 0, ',', '.') }}</span>
        </div>
    @endforeach

    <div class="my-2 border-t border-dashed border-black"></div>

    <div class="flex justify-between gap-2"><span>Subtotal</span><span>{{ number_format($data['subtotal'], 0, ',', '.') }}</span></div>

    @if($data['diskonOtomatis'] > 0)
        <div class="flex justify-between gap-2"><span>Diskon otomatis</span><span>−{{ number_format($data['diskonOtomatis'], 0, ',', '.') }}</span></div>
    @endif

    @if($data['diskonManual'] > 0)
        <div class="flex justify-between gap-2"><span>Diskon manual</span><span>−{{ number_format($data['diskonManual'], 0, ',', '.') }}</span></div>
    @endif

    @if($data['pajakNominal'] > 0)
        <div class="flex justify-between gap-2"><span>Pajak {{ rtrim(rtrim(number_format($data['pajakPersen'], 2, ',', ''), '0'), ',') }}%</span><span>{{ number_format($data['pajakNominal'], 0, ',', '.') }}</span></div>
    @endif

    <div class="mt-1 flex justify-between border-t border-black pt-1 text-sm font-bold">
        <span>TOTAL</span><span>{{ number_format($data['total'], 0, ',', '.') }}</span>
    </div>

    <div class="mt-1 flex justify-between gap-2"><span>{{ $data['metode'] ?: 'Pembayaran' }}</span><span>{{ number_format($data['metode'] === 'TUNAI' ? $data['tunai'] : $data['total'], 0, ',', '.') }}</span></div>

    @if($data['metode'] === 'TUNAI')
        <div class="flex justify-between gap-2"><span>Kembali</span><span>{{ number_format($data['kembali'], 0, ',', '.') }}</span></div>
    @endif

    <div class="my-2 border-t border-dashed border-black"></div>

    @foreach(preg_split('/\r\n|\r|\n/', trim($data['footer'] ?? '')) as $baris)
        @if(trim($baris) !== '')
            <p class="text-center">{{ $baris }}</p>
        @endif
    @endforeach
</div>

<style>
    .receipt {
        width: 320px;
        max-width: 100%;
        font-family: "Courier New", ui-monospace, SFMono-Regular, monospace;
    }

    @media print {
        @page { margin: 0; size: 58mm auto; }
        body { background: #fff !important; }
        .no-print { display: none !important; }
        .receipt {
            width: 58mm;
            max-width: 58mm;
            margin: 0;
            padding: 2mm;
            border-radius: 0;
            box-shadow: none;
        }
    }
</style>
