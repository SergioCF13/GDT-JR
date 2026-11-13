@extends('adminlte::page')

@section('title', 'Registrar servicio')

@section('content_header')
    <h1>Registrar servicio</h1>
@stop

@section('content')
    @include('servicios._form')
@stop
