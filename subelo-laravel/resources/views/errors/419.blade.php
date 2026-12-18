@extends('errors.layout')

@section('title', 'La página ha caducado')
@section('code', '419')
@section('heading', 'Tiempo cumplido')
@section('icon', 'fa-stopwatch')
@section('message', 'Has tardado un rato y, por seguridad, el formulario ha caducado. Vuelve atrás, recarga la página e inténtalo otra vez.')

@section('actions')
    <a href="javascript:history.back()" class="btn !border-white/50 !text-white hover:!bg-white/10 !px-6 !min-h-12 text-base">Volver atrás</a>
@endsection
