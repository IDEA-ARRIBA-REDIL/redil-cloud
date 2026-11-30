@extends('layouts/layoutMaster')

@section('title', 'Configurar Mi Tiempo con Dios')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css">
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
  <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  @livewire('configuracion.gestionar-tiempo-con-dios')
</div>
@endsection
