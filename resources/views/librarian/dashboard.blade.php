@extends('librarian.layout')

@section('title', 'Librarian Dashboard - Bookly')

@section('content')
    @include('librarian.partials.stats')
    @include('librarian.partials.forms')
    @include('librarian.partials.books-table')
    @include('librarian.partials.orders-table')
@endsection
