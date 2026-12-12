<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $settlement->number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #1a1a1a; font-size: 12px; margin: 0; padding: 40px; }
        h1 { color: #4f46e5; margin: 0 0 4px; }
        .meta { color: #6b7280; font-size: 11px; margin-bottom: 25px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        th { background: #f4f7fa; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #e5e7eb; }
        .totals { width: 320px; margin-left: auto; }
        .totals td { padding: 6px 8px; border: none; }
        .total-row { border-top: 2px solid #1a1a1a; font-weight: bold; font-size: 14px; }
        .signature { margin-top: 60px; border-top: 1px solid #999; width: 250px; padding-top: 6px; font-size: 11px; }
    </style>
</head>
<body>
    <h1>Driver Settlement</h1>
    <div class="meta">
        <strong>{{ $settlement->number }}</strong><br>
        {{ $settlement->driver->name }} · Week {{ $settlement->week }}, {{ $settlement->year }}<br>
        Period: {{ $settlement->period_start->format('M j, Y') }} – {{ $settlement->period_end->format('M j, Y') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Load</th>
                <th>Broker</th>
                <th>Lane</th>
                <th style="text-align: right;">Rate</th>
                <th style="text-align: right;">Driver Pay</th>
                <th style="text-align: right;">Accessorials</th>
                <th style="text-align: right;">Net to Driver</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lineItems as $line)
                <tr>
                    <td>{{ $line['load_number'] }}</td>
                    <td>{{ $line['broker'] }}</td>
                    <td>{{ $line['pickup'] }} → {{ $line['delivery'] }}</td>
                    <td style="text-align: right;">${{ number_format($line['rate_cents'] / 100, 2) }}</td>
                    <td style="text-align: right;">${{ number_format($line['driver_pay_cents'] / 100, 2) }}</td>
                    <td style="text-align: right;">${{ number_format($line['accessorial_cents'] / 100, 2) }}</td>
                    <td style="text-align: right; font-weight: bold;">${{ number_format($line['net_to_driver'] / 100, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Gross (all loads)</td><td style="text-align: right;">${{ number_format($settlement->gross_cents / 100, 2) }}</td></tr>
        <tr><td>Driver pay</td><td style="text-align: right;">${{ number_format($settlement->driver_pay_cents / 100, 2) }}</td></tr>
        <tr><td>+ Accessorials passed through</td><td style="text-align: right;">${{ number_format($settlement->accessorial_pay_cents / 100, 2) }}</td></tr>
        <tr><td>− Deductions</td><td style="text-align: right;">${{ number_format($settlement->deductions_cents / 100, 2) }}</td></tr>
        <tr class="total-row"><td>Net Pay to Driver</td><td style="text-align: right;">${{ number_format($settlement->net_pay_cents / 100, 2) }}</td></tr>
    </table>

    <div class="signature">Driver signature: ______________</div>
</body>
</html>
