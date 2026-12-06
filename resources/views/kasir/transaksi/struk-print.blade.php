<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk {{ $data['nomor'] }}</title>
    <style>
        body { margin: 0; background: #fff; }
    </style>
</head>
<body onload="window.print()">
    @include('kasir.transaksi.partials.receipt', ['data' => $data])
</body>
</html>
