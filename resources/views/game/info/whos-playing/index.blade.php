@extends('layouts.app')

@section('content')
    <div class="px-4">
        <div class="mx-auto mb-5 w-full pt-7 pb-10 lg:w-3/4">
            <div class="px-2 lg:px-0">
                <x-core.page.title title="Who's Playing Tlessa?" route="{{ route('welcome') }}" link="Home" />
            </div>

            <x-core.separator.separator />

            <p class="mb-5 text-center text-gray-800 italic dark:text-gray-300">
                Sometimes we might be slow, sometimes we might be busy, who ever could be online?
            </p>

            <div id="whos-playing-app"></div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/information/whos-playing/whos-playing-app.tsx')
@endpush
