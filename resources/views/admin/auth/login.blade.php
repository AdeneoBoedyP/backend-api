<!DOCTYPE html>
<html>
<head>
    <title>Login Admin</title>
</head>
<body>

<h1>Login Admin</h1>

@if ($errors->any())
    <div style="color:red">
        {{ $errors->first() }}
    </div>
@endif

<form method="POST" action="{{ route('admin.login.submit') }}">
    @csrf

    <p>Email</p>

    <input
        type="email"
        name="email"
        value="{{ old('email') }}"
        required>

    <br><br>

    <p>Password</p>

    <input
        type="password"
        name="password"
        required>

    <br><br>

    <button type="submit">
        Login
    </button>

</form>

</body>
</html>