{{-- Erro 429 --}}
@extends('errors.layout')

@section('error-icon', 'bx-stopwatch')
@section('error-title', 'Muitas tentativas')
@section('error-message', 'Espere um minuto e tente de novo.')

