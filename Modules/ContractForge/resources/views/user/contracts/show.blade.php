@extends('layouts.user')

@section('title', 'مشاهده قرارداد ' . $contract->contract_number)

@section('content')
    @include('contractforge::user.contracts.partials.show-content')
@endsection
