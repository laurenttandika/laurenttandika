@extends('errors.layout')

@section('code', '403')
@section('title', 'Huna Ruhusa')
@section('message', ($exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.') ? $exception->getMessage() : 'Huna ruhusa ya kufikia ukurasa huu.')
