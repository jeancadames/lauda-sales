<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket {{ $sale->invoice_number }}</title>
    <style>
        @page { margin: 5px; }
        body { font-family: DejaVu Sans Mono, monospace; font-size: 9px; color: #000; line-height: 1.25; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .big { font-size: 11px; }
        hr { border: none; border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        table td { padding: 1px 0; vertical-align: top; }
        .col-name { width: 100%; }
        .col-qty { white-space: nowrap; }
        .summary td { padding: 1px 2px; }
        .summary .label { text-align: left; }
        .summary .val { text-align: right; }
        .total-row td { font-weight: bold; font-size: 11px; padding-top: 3px; border-top: 1px solid #000; }
    </style>
</head>
<body>

<div class="center bold big">{{ $tenant->business_name }}</div>
@if($tenant->legal_name)
    <div class="center">{{ $tenant->legal_name }}</div>
@endif
@if($tenant->tax_id)
    <div class="center">RNC: {{ $tenant->tax_id }}</div>
@endif
@if($tenant->address)
    <div class="center">{{ $tenant->address }}</div>
@endif
@if($tenant->phone)
    <div class="center">Tel: {{ $tenant->phone }}</div>
@endif

<hr>

<table>
    <tr>
        <td>Factura:</td>
        <td class="right bold">{{ $sale->invoice_number }}</td>
    </tr>
    <tr>
        <td>Fecha:</td>
        <td class="right">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
    </tr>
    <tr>
        <td>Vendedor:</td>
        <td class="right">{{ $sale->user?->name }}</td>
    </tr>
    <tr>
        <td>Cliente:</td>
        <td class="right">{{ $sale->customer_name }}</td>
    </tr>
    @if($sale->customer_tax_id)
        <tr>
            <td>RNC/Céd:</td>
            <td class="right">{{ $sale->customer_tax_id }}</td>
        </tr>
    @endif
</table>

<hr>

@foreach($sale->items as $item)
    <div class="bold">{{ $item->product_name }}</div>
    <table>
        <tr>
            <td class="col-qty">
                {{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}
                x {{ number_format($item->unit_price, 2) }}
            </td>
            <td class="right bold">{{ number_format($item->line_total, 2) }}</td>
        </tr>
        @if($item->line_discount > 0)
            <tr>
                <td>(Desc: -{{ number_format($item->line_discount, 2) }})</td>
                <td></td>
            </tr>
        @endif
    </table>
@endforeach

<hr>

<table class="summary">
    <tr>
        <td class="label">Subtotal:</td>
        <td class="val">{{ number_format($sale->subtotal, 2) }}</td>
    </tr>
    @if($sale->discount_total > 0)
        <tr>
            <td class="label">Descuento:</td>
            <td class="val">-{{ number_format($sale->discount_total, 2) }}</td>
        </tr>
    @endif
    <tr>
        <td class="label">ITBIS ({{ rtrim(rtrim(number_format($tenant->tax_rate, 2), '0'), '.') }}%):</td>
        <td class="val">{{ number_format($sale->tax_total, 2) }}</td>
    </tr>
    <tr class="total-row">
        <td class="label">TOTAL {{ $tenant->currency }}:</td>
        <td class="val">{{ number_format($sale->total, 2) }}</td>
    </tr>
</table>

<hr>

<table class="summary">
    @if($sale->paid_cash > 0)
        <tr><td class="label">Efectivo:</td><td class="val">{{ number_format($sale->paid_cash, 2) }}</td></tr>
    @endif
    @if($sale->paid_card > 0)
        <tr><td class="label">Tarjeta:</td><td class="val">{{ number_format($sale->paid_card, 2) }}</td></tr>
    @endif
    @if($sale->paid_transfer > 0)
        <tr><td class="label">Transfer:</td><td class="val">{{ number_format($sale->paid_transfer, 2) }}</td></tr>
    @endif
    @if($sale->change_due > 0)
        <tr><td class="label bold">Vuelto:</td><td class="val bold">{{ number_format($sale->change_due, 2) }}</td></tr>
    @endif
</table>

<hr>

<div class="center">¡Gracias por su compra!</div>

</body>
</html>
