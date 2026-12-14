<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; margin: 0; padding: 24px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .company-name { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0 0 4px; }
        .muted { color: #64748b; font-size: 11px; margin: 2px 0; }
        .invoice-title { font-size: 18px; font-weight: bold; text-align: right; color: #1d4ed8; }
        .meta-table { width: 100%; margin-bottom: 18px; border-collapse: collapse; }
        .meta-table td { vertical-align: top; padding: 4px 0; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items-table th { background: #f1f5f9; color: #0f172a; text-align: left; padding: 8px; border-bottom: 1px solid #cbd5e1; font-size: 11px; }
        .items-table td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
        .text-right { text-align: right; }
        .totals-table { width: 280px; margin-left: auto; border-collapse: collapse; }
        .totals-table td { padding: 5px 8px; }
        .totals-table .grand { font-weight: bold; font-size: 13px; border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a; }
        .footer { margin-top: 28px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <table class="meta-table" style="border-bottom: 2px solid #0f172a; padding-bottom: 10px;">
        <tr>
            <td>
                <p class="company-name">{{ $company['company_name'] ?? 'Company' }}</p>
                @if(!empty($company['address']))<p class="muted">{{ $company['address'] }}</p>@endif
                @if(!empty($company['phone']))<p class="muted">Phone: {{ $company['phone'] }}</p>@endif
                @if(!empty($company['email']))<p class="muted">Email: {{ $company['email'] }}</p>@endif
            </td>
            <td class="text-right">
                <div class="invoice-title">INVOICE</div>
                <p class="muted"><strong>No:</strong> {{ $sale->invoice_no }}</p>
                <p class="muted"><strong>Date:</strong> {{ \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d') }}</p>
                <p class="muted"><strong>Status:</strong> {{ strtoupper($sale->payment_status) }}</p>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Bill To:</strong><br>
                {{ $sale->customer?->name ?? 'Walk-in Customer' }}<br>
                @if($sale->customer?->mobile)<span class="muted">{{ $sale->customer->mobile }}</span><br>@endif
                @if($sale->customer?->address)<span class="muted">{{ $sale->customer->address }}</span>@endif
            </td>
            <td class="text-right">
                <strong>Warehouse:</strong> {{ $sale->warehouse?->name }}<br>
                @if($sale->use_courier)
                    <strong>Courier:</strong> {{ $sale->courier?->name }}<br>
                    @if($sale->courier_tracking_no)<span class="muted">Tracking: {{ $sale->courier_tracking_no }}</span>@endif
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="text-right">Qty</th>
                <th>Unit</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $idx => $item)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $item->product_name ?? 'Product #' . $item->product_id }}</td>
                <td class="text-right">{{ number_format((float) $item->quantity, 2) }}</td>
                <td>{{ $item->unit_name ?? '-' }}</td>
                <td class="text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                <td class="text-right">{{ number_format((float) $item->subtotal, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">{{ number_format((float) $sale->subtotal, 2) }}</td>
        </tr>
        @if((float) $sale->discount_amount > 0)
        <tr>
            <td>Discount</td>
            <td class="text-right">-{{ number_format((float) $sale->discount_amount, 2) }}</td>
        </tr>
        @endif
        @if((float) $sale->tax_amount > 0)
        <tr>
            <td>Tax / VAT</td>
            <td class="text-right">{{ number_format((float) $sale->tax_amount, 2) }}</td>
        </tr>
        @endif
        <tr class="grand">
            <td>Total</td>
            <td class="text-right">{{ number_format((float) $sale->total_amount, 2) }}</td>
        </tr>
        <tr>
            <td>Received</td>
            <td class="text-right">{{ number_format((float) $sale->received_amount, 2) }}</td>
        </tr>
        <tr>
            <td><strong>Due</strong></td>
            <td class="text-right"><strong>{{ number_format((float) $sale->due_amount, 2) }}</strong></td>
        </tr>
    </table>

    @if($sale->remarks)
        <p class="muted" style="margin-top: 16px;"><strong>Remarks:</strong> {{ $sale->remarks }}</p>
    @endif

    <div class="footer">
        {{ $invoiceConfig['footer_note'] ?? 'Thank you for your business.' }}
    </div>
</body>
</html>
