<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>{{ $ticket->event->title }} Ticket</title>

<style>

body{
    margin:0;
    font-family:Arial, Helvetica, sans-serif;
    background:#f3f4f6;
    display:flex;
    align-items:center;
    justify-content:center;
    height:100vh;
}

/* ticket card */

.ticket-card{
    width:360px;
    background:white;
    border-radius:18px;
    box-shadow:0 15px 35px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* header */

.ticket-header{
    background:#111827;
    color:white;
    padding:20px;
    text-align:center;
}

.event-title{
    font-size:20px;
    font-weight:700;
}

.ticket-type{
    font-size:14px;
    opacity:0.85;
    margin-top:5px;
}

/* body */

.ticket-body{
    padding:25px;
    text-align:center;
}

/* QR section */

.qr-wrapper{
    position:relative;
    display:inline-block;
    margin-top:10px;
}

.qr-wrapper svg{
    width:240px;
    height:240px;
}

/* logo inside QR */

.qr-logo{
    position:absolute;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    width:44px;
    height:44px;
    background:white;
    padding:5px;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,0.15);
}

/* footer */

.ticket-footer{
    margin-top:20px;
}

.ticket-number{
    font-size:13px;
    color:#6b7280;
}

.scan-text{
    margin-top:6px;
    font-size:12px;
    color:#9ca3af;
}

</style>

</head>

<body>

<div class="ticket-card">

<div class="ticket-header">
<div class="event-title">
{{ $ticket->event->title }}
</div>

<div class="ticket-type">
{{ $ticket->product->name ?? $ticket->product->product_type }}
</div>
</div>

<div class="ticket-body">

<div class="qr-wrapper">

{!! $qrSvg !!}

<img src="{{ asset('img/logo.png') }}" class="qr-logo">

</div>

<div class="ticket-footer">

<div class="ticket-number">
Ticket #: {{ $ticket->ticket_code }}
</div>

<div class="scan-text">
Scan this code at event entry
</div>

</div>

</div>

</div>

</body>
</html>