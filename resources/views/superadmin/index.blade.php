@extends('layouts.master')

@section('content')
    @include('dashboard.overview', ['dashboardRole' => 'superadmin'])
@endsection
