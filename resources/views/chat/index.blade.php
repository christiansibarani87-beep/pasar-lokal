@extends('layouts.marketplace')
@section('title', 'Chat')
@section('heading', 'Chat')

@section('content')
<div class="content-card p-0">
@forelse($conversations as $c)
    @php($partner = $c->partnerOf(auth()->user()))
    @php($last = $c->messages->first())
    <a href="{{ route('chat.show', $c) }}" class="d-flex align-items-center gap-3 p-3 border-bottom text-decoration-none text-body">
        <div class="avatar">{{ strtoupper(substr($partner->nama_tampil, 0, 1)) }}</div>
        <div class="flex-grow-1" style="min-width:0">
            <div class="d-flex justify-content-between gap-2"><strong>{{ $partner->nama_tampil }}</strong><small class="text-secondary">{{ $c->last_message_at?->diffForHumans() }}</small></div>
            <div class="small text-secondary text-truncate">{{ $last ? ($last->sender_id === auth()->id() ? 'Kamu: ' : '').\Illuminate\Support\Str::limit($last->body, 80) : 'Belum ada pesan' }}</div>
        </div>
        @if($c->unread > 0)<span class="badge rounded-pill bg-danger">{{ $c->unread }}</span>@endif
    </a>
@empty
    <div class="text-center text-secondary py-5"><div class="fs-1 text-red"><i class="bi bi-chat-dots"></i></div>Belum ada percakapan.@if(auth()->user()->role === 'buyer')<div class="mt-2"><a href="{{ route('products.index') }}" class="btn btn-red btn-sm">Cari produk dan chat penjual</a></div>@endif</div>
@endforelse
</div>
@endsection
