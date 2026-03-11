<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt {{ $order->order_number }}</title>

<style>

body{
    font-family: "Segoe UI", Arial, sans-serif;
    background:#f6f6f6;
    padding:40px;
    color:#222;
}

.receipt{
    max-width:720px;
    margin:auto;
    background:white;
    border-radius:10px;
    box-shadow:0 4px 14px rgba(0,0,0,0.08);
    overflow:hidden;
}

.header{
    background:#111;
    color:white;
    padding:20px 28px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.logo{
    display:flex;
    align-items:center;
}

.logo img{
    height:40px;
    margin-right:12px;
}

.logo span{
    font-size:18px;
    font-weight:600;
}

.header-right{
    text-align:right;
}

.header-right small{
    color:#ccc;
}

.section{
    padding:20px 28px;
}

.meta{
    display:flex;
    justify-content:space-between;
    font-size:13px;
    color:#555;
}

.meta div{
    margin-bottom:4px;
}

.table{
    width:100%;
    border-collapse:collapse;
    margin-top:16px;
}

.table th{
    text-align:left;
    font-size:12px;
    text-transform:uppercase;
    color:#777;
    border-bottom:2px solid #eee;
    padding:8px 0;
}

.table td{
    padding:10px 0;
    border-bottom:1px solid #f0f0f0;
}

.total{
    margin-top:20px;
    border-top:2px solid #eee;
    padding-top:12px;
}

.total-row{
    display:flex;
    justify-content:space-between;
    margin:6px 0;
}

.total-row.grand{
    font-size:18px;
    font-weight:bold;
}

.badge{
    display:inline-block;
    padding:4px 8px;
    border-radius:6px;
    background:#e6f4ea;
    color:#1e7d34;
    font-size:12px;
}

.footer{
    padding:16px 28px;
    background:#fafafa;
    font-size:12px;
    color:#777;
    text-align:center;
}

</style>
</head>

<body>

<div class="receipt">

<!-- HEADER -->
<div class="header">

<div class="logo">
<img src="{{ asset('img/logo.png') }}" alt="GTB Logo">
<span>GTB Marketplace</span>
</div>

<div class="header-right">
<div><strong>Receipt</strong></div>
<small>#{{ $order->order_number }}</small>
</div>

</div>

<div class="section">

<div class="meta">
<div>
<strong>Date</strong><br>
{{ optional($order->placed_at)->format('d M Y, H:i') }}
</div>

<div>
<strong>Status</strong><br>
<span class="badge">{{ ucfirst($order->status) }}</span>
</div>
</div>

<br>

<div class="meta">
<div>
<strong>Customer</strong><br>
{{ $customer->name }}<br>
{{ $customer->email }}
</div>

<div>
<strong>Vendor</strong><br>
{{ optional($order->user)->vendor_store_name ?: optional($order->user)->name ?: 'Vendor' }}
</div>
</div>

<table class="table">

<thead>
<tr>
<th>Item</th>
<th>Qty</th>
<th>Unit Price</th>
<th>Total</th>
</tr>
</thead>

<tbody>

<tr>

<td>
{{ optional($order->product)->name ?: 'Product' }}

@if(!empty($order->selected_variations))
<br>
<small style="color:#777">
{{ collect($order->selected_variations)->map(fn($value,$key)=>$key.': '.$value)->implode(' • ') }}
</small>
@endif

</td>

<td>{{ number_format($order->quantity) }}</td>

<td>Ksh {{ number_format($order->unit_price) }}</td>

<td>Ksh {{ number_format($order->total_amount) }}</td>

</tr>

</tbody>

</table>

<div class="total">

<div class="total-row">
<span>Subtotal</span>
<span>Ksh {{ number_format($order->total_amount) }}</span>
</div>

@if($order->payment_method === 'mpesa')
<div class="total-row">
<span>M-Pesa Receipt</span>
<span>
{{ data_get($order->payment_meta,'mpesa_receipt_number') 
?: data_get($order->payment_meta,'receipt_number') 
?: 'Pending' }}
</span>
</div>
@endif

<div class="total-row grand">
<span>Total Paid</span>
<span>Ksh {{ number_format($order->total_amount) }}</span>
</div>

</div>

</div>

<div class="footer">
Thank you for shopping with <strong>GTB Marketplace</strong>.<br>
This receipt was generated electronically.
</div>

</div>

</body>
</html>