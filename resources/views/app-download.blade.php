@extends('layouts.guest')

@section('title', 'Descargar la app')

@section('content')
@php($brandSettings = \App\Modules\Core\Models\TenantSetting::forTenant(\App\Modules\Core\Models\Tenant::fromHost(request()->getHost())))
<div class="antigravity-composer">
    <div class="antigravity-auth-card">
        <div class="card-brand-logo-wrap">
            <img src="{{ $brandSettings->appLogoUrl() }}" alt="{{ $brandSettings->tradeName() }}" class="card-brand-logo">
        </div>
        <h2 class="card-hero-title">Descargar la app</h2>
        <p class="card-hero-subtitle">Versión {{ $version }} para Android. La descarga empieza sola; si no, toca el botón.</p>
        <a href="{{ $url }}" class="organic-stone-btn text-decoration-none">
            <span class="btn-engraved-text">Descargar</span>
            <span class="btn-engraved-arrow">↓</span>
        </a>
        <meta http-equiv="refresh" content="1;url={{ $url }}">
    </div>
</div>
@endsection
