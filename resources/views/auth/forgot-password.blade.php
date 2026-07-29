<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/icons8-leave-48.png') }}" type="image/png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <title>Forgot Password</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/auth-login.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/form-pending.css') }}">
</head>
<body>
    <div class="wrapper">
        <!-- Title and Icon Back Button -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">Forgot Password</h2>
            <a 
                href="{{ route('login') }}" 
                id="backButton" 
                style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background-color: #007BFF; color: white; border-radius: 50%; text-decoration: none; font-size: 18px;">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>
        <form method="POST" action="{{ route('password.email') }}" id="forgotPasswordForm" data-pending data-pending-label="Sending…">
            @csrf
            @if (session('status'))
                <div class="status-message">{{ session('status') }}</div>
            @endif
            @error('email')
                <span class="error">{{ $message }}</span>
            @enderror
            <div class="input-box">
                <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="input-box button">
                <input type="submit" value="Send Reset Link">
            </div>
        </form>
    </div>

    <script src="{{ asset('assets/js/form-pending.js') }}"></script>
</body>
</html>
