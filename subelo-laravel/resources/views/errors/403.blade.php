@extends('errors.layout')

@section('title', 'Acceso prohibido')
@section('code', '403')
@section('heading', 'Tarjeta roja')
@section('icon', 'fa-hand')
@section('card', 'bg-danger text-on-danger')
@section('message', 'No tienes permiso para entrar aquí o para hacer esa acción. Si crees que es un error, comprueba con qué cuenta has iniciado sesión.')
