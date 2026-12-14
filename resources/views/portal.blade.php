@extends('kassa::layout')

@section('content')
    <h1>{{ __('kassa::portal.title') }}</h1>
    <p class="k-sub">{{ __('kassa::portal.subtitle') }}</p>

    @include('kassa::partials.subscription')

    @if ($subscription)
    @elseif ($plans->isEmpty())
        <div class="k-card k-muted">{{ __('kassa::portal.no_plans') }}</div>
    @else
        @include('kassa::partials.plans')
    @endif

@endsection
