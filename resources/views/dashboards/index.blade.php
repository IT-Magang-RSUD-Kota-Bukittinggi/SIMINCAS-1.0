@extends('layouts.app')

@section('title', 'Dashboard — SIMINCAS')

@php($role = auth()->user()->role ?? 'pegawai')

@section('content')
    {{-- Zona 1: Banner & Quick Action --}}
    @include('dashboard.partials.banner', ['role' => $role])

    {{-- Zona 2: KPI / Statistik per Role --}}
    @if ($role === 'super_admin')
        @include('dashboard.partials.stats-super-admin')
    @elseif ($role === 'verifikator')
        @include('dashboard.partials.stats-verifikator')
    @else
        @include('dashboard.partials.stats-pegawai')
    @endif

    {{-- Zona 3 & 4: Grid Modul Utama + Panel Aktivitas --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-6">
            @if ($role === 'super_admin')
                @include('dashboard.partials.modules-super-admin')
            @elseif ($role === 'verifikator')
                @include('dashboard.partials.modules-verifikator')
            @else
                @include('dashboard.partials.modules-pegawai')
            @endif
        </div>

        <aside class="lg:col-span-4">
            @include('dashboard.partials.activity-panel', ['role' => $role])
        </aside>
    </div>
@endsection
