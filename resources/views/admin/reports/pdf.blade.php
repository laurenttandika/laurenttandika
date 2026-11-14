@php use App\Support\Money; @endphp
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <title>{{ $event->name }} — Taarifa ya Michango</title>
    <style>
        @page { margin: 28px 32px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #292524; }
        .header { text-align: center; border-bottom: 2px solid #C9A227; padding-bottom: 10px; margin-bottom: 14px; }
        .cross { position: relative; width: 16px; height: 22px; margin: 0 auto 6px; }
        .cross .v { position: absolute; left: 6px; top: 0; width: 4px; height: 22px; background: #722F37; }
        .cross .h { position: absolute; left: 0; top: 5px; width: 16px; height: 4px; background: #722F37; }
        .title { font-size: 16px; font-weight: bold; color: #722F37; letter-spacing: 1px; margin: 0; }
        .subtitle { font-size: 10px; color: #78716c; font-style: italic; margin: 3px 0 0; }
        .meta { font-size: 9px; color: #57534e; margin-top: 6px; }
        table.summary { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin-bottom: 14px; }
        table.summary td { background: #FFFDF7; border: 1px solid #e7e5e4; padding: 8px; }
        .label { font-size: 8px; color: #78716c; text-transform: uppercase; }
        .value { font-size: 13px; font-weight: bold; color: #722F37; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #722F37; color: #fff; font-size: 8.5px; text-align: left; padding: 6px 5px; }
        table.data td { padding: 5px; border-bottom: 1px solid #e7e5e4; font-size: 9px; }
        table.data tr:nth-child(even) td { background: #FFFDF7; }
        .right { text-align: right; }
        .status-amekamilisha { color: #047857; font-weight: bold; }
        .status-sehemu { color: #b45309; font-weight: bold; }
        .status-bado { color: #57534e; }
        .status-amechelewa { color: #b91c1c; font-weight: bold; }
        .footer { position: fixed; bottom: -22px; left: 0; right: 0; text-align: center; font-size: 8px; color: #a8a29e; }
    </style>
</head>
<body>
    @php($hasObligation = $event->contribution_mode->hasObligation())
    <div class="footer">Tumsifu Yesu Kristo — UWAKA · Taarifa hii ni ya siri kwa viongozi.</div>

    <div class="header">
        <div class="cross"><div class="v"></div><div class="h"></div></div>
        <p class="title">UWAKA — {{ mb_strtoupper($event->name) }}</p>
        <p class="subtitle">Taarifa ya Michango · {{ $event->contribution_mode->label() }}</p>
        <p class="meta">Tarehe ya ripoti: {{ $generatedAt->format('d/m/Y H:i') }}</p>
    </div>

    <table class="summary">
        <tr>
            <td><div class="label">Washiriki</div><div class="value">{{ number_format($totals->participants) }}</div></td>
            @if ($hasObligation)
                <td><div class="label">{{ $event->contribution_mode->expectedLabel() }}</div><div class="value">{{ Money::tzs($totals->expectedTotal) }}</div></td>
            @endif
            <td><div class="label">Imepokelewa</div><div class="value">{{ Money::tzs($totals->receivedTotal) }}</div></td>
            @if ($hasObligation)
                <td><div class="label">Salio</div><div class="value">{{ Money::tzs($totals->outstandingTotal) }}</div></td>
            @endif
            <td><div class="label">Matumizi</div><div class="value">{{ Money::tzs($totals->expensesTotal) }}</div></td>
            <td><div class="label">Iliyobaki</div><div class="value">{{ Money::tzs($totals->remaining()) }}</div></td>
        </tr>
    </table>

    @if ($hasObligation)
        <p style="margin: 0 0 8px; font-size: 9px; color: #57534e;">
            Wamekamilisha: <strong>{{ $totals->completedCount }}</strong> &nbsp;·&nbsp;
            Sehemu: <strong>{{ $totals->partialCount }}</strong> &nbsp;·&nbsp;
            Bado: <strong>{{ $totals->unpaidCount }}</strong>
            @if ($totals->overdueCount > 0) &nbsp;·&nbsp; Wamechelewa: <strong>{{ $totals->overdueCount }}</strong>@endif
            @if ($event->contribution_deadline) &nbsp;·&nbsp; Mwisho wa michango: {{ $event->contribution_deadline->format('d/m/Y') }}@endif
        </p>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th>Na.</th>
                <th>Namba</th>
                <th>Jina</th>
                <th>Simu</th>
                @if ($hasObligation)<th class="right">{{ $event->contribution_mode->expectedLabel() }}</th>@endif
                <th class="right">Kilicholipwa</th>
                @if ($hasObligation)
                    <th class="right">Salio</th>
                    <th>Hali</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row['reference'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['phone'] }}</td>
                    @if ($hasObligation)<td class="right">{{ number_format($row['expected']) }}</td>@endif
                    <td class="right">{{ number_format($row['paid']) }}</td>
                    @if ($hasObligation)
                        <td class="right">{{ number_format($row['balance']) }}@if ($row['credit'] > 0) (+{{ number_format($row['credit']) }})@endif</td>
                        <td class="status-{{ \Illuminate\Support\Str::lower($row['status']) }}">{{ $row['status'] }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; padding: 16px;">Hakuna washiriki.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($expenses->isNotEmpty())
        <p style="margin: 16px 0 6px; font-size: 12px; font-weight: bold; color: #722F37;">Matumizi</p>
        <table class="data">
            <thead>
                <tr><th>Tarehe</th><th>Maelezo</th><th>Kumbukumbu</th><th class="right">Kiasi</th></tr>
            </thead>
            <tbody>
                @foreach ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->spent_on->format('d/m/Y') }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ $expense->reference }}</td>
                        <td class="right">{{ number_format($expense->amount) }}</td>
                    </tr>
                @endforeach
                <tr><td colspan="3"><strong>Jumla</strong></td><td class="right"><strong>{{ number_format($totals->expensesTotal) }}</strong></td></tr>
            </tbody>
        </table>
    @endif
</body>
</html>
