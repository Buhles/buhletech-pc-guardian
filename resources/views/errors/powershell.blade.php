@extends('layouts.app')

@section('title', 'Windows did not answer')
@section('heading', 'Windows did not answer')
@section('subheading', 'The information for this page could not be read.')

@section('content')
    @include('partials.error', ['message' => $message])

    <a href="{{ url()->current() }}" class="mt-6 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-500">Try again</a>
@endsection
