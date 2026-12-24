@extends('layouts.roster')
@section('content')
<header>
    <strong>User management</strong>
    <span>{{ $user->name }} · {{ $user->groups->pluck('name')->join(', ') }}</span>
    <form method="post" action="/logout">
        @csrf
        <button>Sign out</button>
    </form>
</header>
<nav aria-label="Management">
    @if ($actions['View']) <x-tab id="users" title="Users" /> @endif
    @can('groups.view') <x-tab id="groups" title="Groups" /> @endcan
    @can('rights.view') <x-tab id="rights" title="Rights" /> @endcan
</nav>
<section id="directory" hidden>
    @include('partials.directory')
</section>
@include('partials.access')
<script src="/js/users.js?v=7" defer></script>
@endsection
