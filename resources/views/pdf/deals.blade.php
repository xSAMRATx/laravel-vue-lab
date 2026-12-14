{{--
  pdf/deals.blade.php (level 88) - the Blade view dompdf turns into a PDF.
  It is plain HTML + inline CSS on purpose: dompdf is NOT a browser, so no
  Tailwind, no flexbox/grid tricks, no JavaScript - tables and simple styles
  are what it renders reliably. Fonts: the built-in DejaVu Sans covers Latin
  text; Bengali (বাংলা) needs a Bengali TTF registered in config/dompdf.php
  and complex-script shaping is limited - test before promising it.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Lab deals</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #64748b; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        td.price, th.price { text-align: right; }
        .inactive { color: #94a3b8; }
    </style>
</head>
<body>
    <h1>Lab deals</h1>
    <p class="meta">Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ $deals->count() }} deals · Laravel Vue Lab, level 88</p>

    <table>
        <thead>
            <tr><th>#</th><th>Title</th><th>Airline</th><th class="price">Price (BDT)</th><th>Active</th></tr>
        </thead>
        <tbody>
            @foreach ($deals as $deal)
                <tr class="{{ $deal->active ? '' : 'inactive' }}">
                    <td>{{ $deal->id }}</td>
                    <td>{{ $deal->title }}</td>
                    <td>{{ $deal->airline?->name ?? '—' }}</td>
                    <td class="price">{{ number_format($deal->price) }}</td>
                    <td>{{ $deal->active ? 'Yes' : 'No' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
