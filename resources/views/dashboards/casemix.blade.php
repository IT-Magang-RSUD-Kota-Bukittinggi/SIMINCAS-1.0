@extends('layouts.app')

@section('title', 'Dashboard Admin Casemix — SIMINCAS')

@section('content')
  @include('dashboards.partials.banner', ['role' => 'admin_casemix', 'title' => 'Dashboard Admin Casemix'])
  @include('dashboards.partials.stats-casemix')

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 space-y-6">
      @include('dashboards.partials.modules-casemix')
    </div>
    <aside class="lg:col-span-4">
      @include('dashboards.partials.activity-panel', ['role' => 'admin_casemix'])
    </aside>
  </div>
@endsection
