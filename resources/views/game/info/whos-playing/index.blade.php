@extends('layouts.app')

@section('content')
    <div id="whos-playing-app" class="px-4 pt-3 pb-14"></div>
@endsection

@push('scripts')
    @vite('resources/js/information/whos-playing/whos-playing-app.tsx')
@endpush
