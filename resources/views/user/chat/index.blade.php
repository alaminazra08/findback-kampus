
@extends('user.layouts.campus')

@section('title', 'Chat Admin')

@section('content')
<link rel="stylesheet" href="{{ asset('css/user/claim-chat-ux.css') }}?v=20261128-1">
<link rel="stylesheet" href="{{ asset('css/chat/chat-consistency-responsive.css') }}?v=20261202-1">
@php
    $fromClaim = $selectedClaim && request()->query('from') === 'claim';
    $closeUrl = $fromClaim ? route('user.claims.show', $selectedClaim->id) : route('user.chat.index');
@endphp

    


<a href="{{ route('user.claims.index') }}">← Kembali ke Pengajuan Klaim</a>
@include('user.chat.modal')
@endsection
