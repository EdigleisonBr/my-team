{{-- Erro 419 --}}
@extends('errors.layout')

@section('error-icon', 'bx-time-five')
@section('error-title', 'Página expirada')
@section('error-message', 'Ficou muito tempo parada e, por segurança, o formulário expirou. Volte, recarregue a página e tente de novo.')
@section('error-action')
    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Voltar</a>
@endsection
