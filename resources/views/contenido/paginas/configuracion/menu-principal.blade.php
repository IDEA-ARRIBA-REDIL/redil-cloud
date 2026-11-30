@extends('layouts/layoutMaster')

@section('title', 'Personalización del menú')

@section('vendor-script')
    @vite('resources/assets/vendor/libs/sortablejs/sortable.js')
@endsection

@section('content')
    @livewire('configuracion.gestionar-menu-principal')
@endsection
