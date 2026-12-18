@extends('errors.layout')

@section('title', 'Demasiadas peticiones')
@section('code', '429')
@section('heading', 'Juego demasiado rápido')
@section('icon', 'fa-gauge-high')
@section('message', 'Has hecho demasiadas peticiones en poco tiempo. Espera un minuto y vuelve a intentarlo.')
