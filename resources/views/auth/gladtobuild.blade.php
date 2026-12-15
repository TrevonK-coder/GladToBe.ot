@extends('layouts.app')

@section('title', 'Glad To Be | Signing you in')

@section('content')
<section class="mx-auto w-[95%] max-w-md py-16 text-center">
    <p class="text-sm text-[#CFC1B4]">Signing you in with Glad To Build…</p>
    <form id="gtb-handoff" action="{{ route('gladtobuild.login') }}" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="access_token" id="gtb-token">
    </form>
</section>
<script>
    (function () {
        // The hub passes the session as #sb=<token>; the fragment never reaches a server log.
        var m = /(?:^|[#&])sb=([^&]+)/.exec(location.hash || '');
        history.replaceState(null, '', location.pathname);
        if (!m) { location.replace(@js(route('login'))); return; }
        document.getElementById('gtb-token').value = decodeURIComponent(m[1]);
        document.getElementById('gtb-handoff').submit();
    })();
</script>
@endsection
