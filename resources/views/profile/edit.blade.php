@extends('layouts.marketplace')
@section('title', 'Profil & Akun')
@section('heading', 'Profil & Akun')
@section('content')
<div class="row g-4"><div class="col-xl-8">
    <div class="content-card mb-4">@include('profile.partials.update-profile-information-form')</div>
    <div class="content-card mb-4">@include('profile.partials.update-password-form')</div>
    <div class="content-card">@include('profile.partials.delete-user-form')</div>
</div>
<div class="col-xl-4"><div class="content-card">
    <h6 class="fw-bold mb-2"><i class="bi bi-palette me-2 text-red"></i>Tampilan</h6>
    <p class="small text-secondary">Pilih mode terang atau gelap. Pilihanmu diingat di perangkat ini.</p>
    @include('partials.theme-toggle')
    @if($user->role === 'seller')<hr><a href="{{ route('sellers.show', $user->id) }}" class="btn btn-soft w-100"><i class="bi bi-eye me-1"></i>Lihat profil toko publik</a>@endif
</div></div></div>
@endsection
