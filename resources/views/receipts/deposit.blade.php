<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Deposit receipt {{ $deposit->reference }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111827;
            padding: 36px;
        }
        .accent { height: 6px; background: #0ea5e9; margin-bottom: 28px; }
        .header { width: 100%; margin-bottom: 28px; }
        .header td { vertical-align: top; }
        .company { font-size: 18px; font-weight: bold; }
        .doc-title { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: #6b7280; text-align: right; }
        .doc-ref { font-size: 12px; font-family: DejaVu Sans Mono, monospace; text-align: right; margin-top: 4px; }
        .status {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-confirmed { background: #dcfce7; color: #166534; }
        .status-pending { background: #fef9c3; color: #854d0e; }
        .status-rejected { background: #fee2e2; color: #991b1b; }
        .meta { width: 100%; margin-bottom: 28px; }
        .meta td { vertical-align: top; width: 33%; }
        .label { font-size: 9px; letter-spacing: 1px; text-transform: uppercase; color: #6b7280; margin-bottom: 4px; }
        .value { font-size: 12px; }
        .muted { color: #6b7280; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .items th {
            font-size: 9px; letter-spacing: 1px; text-transform: uppercase; color: #6b7280;
            text-align: left; padding-bottom: 6px; border-bottom: 1px solid #e5e7eb;
        }
        .items th.num, .items td.num { text-align: right; }
        .items td { padding: 10px 0; border-bottom: 1px solid #e5e7eb; }
        .total { width: 100%; margin-top: 12px; margin-bottom: 28px; }
        .total .amount { font-size: 24px; font-weight: bold; text-align: right; }
        .total .caption { font-size: 12px; font-weight: bold; text-align: right; padding-right: 24px; }
        .reference-box {
            background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px;
            padding: 10px 12px; margin-bottom: 28px;
        }
        .footer { border-top: 1px solid #e5e7eb; padding-top: 12px; font-size: 10px; color: #6b7280; line-height: 1.6; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
@php
    $status = $deposit->status->getValue();
    $statusLabel = ucwords(str_replace('_', ' ', $status));
    $statusClass = match (true) {
        in_array($status, ['confirmed', 'approved'], true) => 'status-confirmed',
        in_array($status, ['rejected', 'cancelled'], true) => 'status-rejected',
        default => 'status-pending',
    };
    $amount = number_format((float) $deposit->amount, 2);
@endphp

<div class="accent"></div>

<table class="header">
    <tr>
        <td class="company">{{ config('app.name') }}</td>
        <td>
            <div class="doc-title">Deposit receipt</div>
            <div class="doc-ref">{{ $deposit->reference ?? strtoupper(substr($deposit->id, 0, 8)) }}</div>
            <div style="text-align: right;"><span class="status {{ $statusClass }}">{{ $statusLabel }}</span></div>
        </td>
    </tr>
</table>

<table class="meta">
    <tr>
        <td>
            <div class="label">From</div>
            <div class="value">{{ config('app.name') }}</div>
        </td>
        <td>
            <div class="label">Billed to</div>
            <div class="value">{{ $deposit->member?->name ?? '—' }}</div>
            @if ($deposit->member?->email)
                <div class="value muted">{{ $deposit->member->email }}</div>
            @endif
        </td>
        <td style="text-align: right;">
            <div class="label">Submitted</div>
            <div class="value">{{ $deposit->created_at?->format('M j, Y g:i A') ?? '—' }}</div>
        </td>
    </tr>
</table>

<table class="items">
    <tr>
        <th>Description</th>
        <th class="num">Amount</th>
    </tr>
    <tr>
        <td>
            Account deposit<br>
            <span class="muted">via {{ $deposit->method->label() }}</span>
        </td>
        <td class="num">${{ $amount }}</td>
    </tr>
</table>

<table class="total">
    <tr>
        <td class="caption">Total</td>
        <td class="amount">${{ $amount }}</td>
    </tr>
</table>

@if ($deposit->reference)
    <div class="reference-box">
        <div class="label">Payment reference</div>
        <div class="value mono">{{ $deposit->reference }}</div>
    </div>
@endif

<div class="footer">
    This receipt confirms a funding request submitted to {{ config('app.name') }}.
    Funds are credited to your account balance once the payment is confirmed.
    Keep the receipt number <span class="mono">{{ $deposit->reference ?? $deposit->id }}</span> for any support enquiry.
</div>
</body>
</html>
