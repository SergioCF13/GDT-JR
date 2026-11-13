@extends('adminlte::page')

@section('title', 'Editar servicio')

@section('content_header')
    <h1>Editar servicio {{ $servicio->service_number }}</h1>
@stop

@section('content')
    @include('servicios._form')
@stop
