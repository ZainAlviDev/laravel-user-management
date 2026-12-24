@extends('layouts.roster')
@section('content')
<small>Account access</small>
<h1>Sign in</h1>
<p>Use your work email and password.</p>
<form method="post" action="/login">
    @csrf
    @if ($errors->any())
        <div class="error" role="alert">{{ $errors->first() }}</div>
    @endif
    <label for="email">Email address</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="name@company.com" maxlength="254" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button type="submit">Sign in</button>
</form>
@endsection
