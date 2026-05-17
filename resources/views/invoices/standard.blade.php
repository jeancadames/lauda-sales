<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura {{ $sale->invoice_number }}</title>
    <style>
        @page { margin: 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { display: table; width: 100%; margin-bottom: 18px; }
        .header .left, .header .right { display: table-cell; vertical-align: top; }
        .header .right { text-align: right; }
        .business-name { font-size: 18px; font-weight: bold; margin-bottom: 2px; }
        .muted { color: #666; font-size: 10px; }
        .invoice-title { font-size: 16px; font-weight: bold; }
        .invoice-no { font-size: 13px; color: #b91c1c; margin-top: 4px; }

        .meta-row { display: table; width: 100%; margin-bottom: 14px; border: 1px solid #ddd; }
        .meta-cell { display: table-cell; padding: 8px 10px; width: 50%; vertical-align: top; }
        .meta-cell + .meta-cell { border-left: 1px solid #ddd; }
        .meta-label { font-size: 9px; text-transform: uppercase; color: #666; letter-spacing: 1px; margin-bottom: 2px; }
        .meta-value { font-size: 11px; font-weight: bold; }

        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th { background: #f3f4f6; padding: 7px 6px; text-align: left; font-size: 10px; border-bottom: 2px solid #888; }
        table.items td { padding: 6px; border-bottom: 1px solid #eee; vertical-align: top; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .totals { width: 60%; margin-left: 40%; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .totals tr.total td { border-top: 2px solid #222; font-weight: bold; font-size: 13px; padding-top: 8px; }

        .footer { margin-top: 20px; border-top: 1px solid #ddd; padding-top: 8px; font-size: 9px; color: #888; text-align: center; }
        .payment-box { margin-top: 14px; border: 1px solid #ddd; padding: 8px 10px; }
        .payment-box .label { font-size: 9px; text-transform: uppercase; color: #666; }
    </style>
</head>
<body>

<div class="header">
    <div class="left">
        <div class="business-name">{{ $tenant->business_name }}</div>
        @if($tenant->legal_name)
            <div class="muted">{{ $tenant->legal_name }}</div>
        @endif
        @if($tenant->tax_id)
            <div class="muted">RNC: {{ $tenant->tax_id }}</div>
        @endif
        @if($tenant->address)
            <div class="muted">{{ $tenant->address }}{{ $tenant->city ? ', '.$tenant->city : '' }}</div>
        @endif
        @if($tenant->phone)
            <div class="muted">Tel: {{ $tenant->phone }}</div>
        @endif
    </div>
    <div class="right">
        <div class="invoice-title">FACTURA</div>
        <div class="invoice-no">{{ $sale->invoice_number }}</div>
        <div class="muted" style="margin-top:6px;">
            Fecha: {{ $sale->created_at->format('d/m/Y H:i') }}
        </div>
    </div>
</div>

<div class="meta-row">
    <div class="meta-cell">
        <div class="meta-label">Cliente</div>
        <div class="meta-value">{{ $sale->customer_name }}</div>
        @if($sale->customer_tax_id)
            <div class="muted">RNC/Cédula: {{ $sale->customer_tax_id }}</div>
        @endif
    </div>
    <div class="meta-cell">
        <div class="meta-label">Vendedor</div>
        <div class="meta-value">{{ $sale->user?->name }}</div>
        <div class="muted">Forma de pago: {{ $sale->payment_method?->label() }}</div>
    </div>
</div>

<table class="items">
    <thead>
        <tr>
            <th style="width:60px;">Código</th>
            <th>Descripción</th>
            <th class="text-right" style="width:55px;">Cant.</th>
            <th class="text-right" style="width:70px;">P. Unit.</th>
            <th class="text-right" style="width:70px;">Desc.</th>
            <th class="text-right" style="width:80px;">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sale->items as $item)
            <tr>
                <td>{{ $item->product_code }}</td>
                <td>{{ $item->product_name }}</td>
                <td class="text-right">{{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }}</td>
                <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">{{ number_format($item->line_discount, 2) }}</td>
                <td class="text-right">{{ number_format($item->line_total, 2) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr>
        <td>Subtotal:</td>
        <td class="text-right">{{ $tenant->currency }} {{ number_format($sale->subtotal, 2) }}</td>
    </tr>
    @if($sale->discount_total > 0)
        <tr>
            <td>Descuento:</td>
            <td class="text-right">- {{ number_format($sale->discount_total, 2) }}</td>
        </tr>
    @endif
    <tr>
        <td>ITBIS ({{ rtrim(rtrim(number_format($tenant->tax_rate, 2), '0'), '.') }}%):</td>
        <td class="text-right">{{ number_format($sale->tax_total, 2) }}</td>
    </tr>
    <tr class="total">
        <td>TOTAL:</td>
        <td class="text-right">{{ $tenant->currency }} {{ number_format($sale->total, 2) }}</td>
    </tr>
</table>

<div class="payment-box">
    <div class="label">Detalle de pago</div>
    @if($sale->paid_cash > 0)
        <div>Efectivo: {{ number_format($sale->paid_cash, 2) }}</div>
    @endif
    @if($sale->paid_card > 0)
        <div>Tarjeta: {{ number_format($sale->paid_card, 2) }}</div>
    @endif
    @if($sale->paid_transfer > 0)
        <div>Transferencia: {{ number_format($sale->paid_transfer, 2) }}</div>
    @endif
    @if($sale->change_due > 0)
        <div style="font-weight:bold; margin-top:4px;">Vuelto: {{ number_format($sale->change_due, 2) }}</div>
    @endif
</div>

@if($sale->notes)
    <div style="margin-top:14px; font-size:10px; color:#666;">
        <strong>Notas:</strong> {{ $sale->notes }}
    </div>
@endif

<div class="footer">
    Gracias por su compra · {{ $tenant->business_name }} · {{ now()->format('d/m/Y H:i') }}
</div>

</body>
</html>
