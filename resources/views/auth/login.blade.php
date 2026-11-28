```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Payables Management</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #071c32, #123c5a, #092c3a);
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: #ffffff;
            padding: 42px 38px;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
        }

        .brand {
            text-align: center;
            margin-bottom: 32px;
        }

        .brand-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            border-radius: 18px;
            background: #092c3a;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: 800;
        }

        .brand h1 {
            font-size: 25px;
            color: #092c3a;
            font-weight: 800;
            letter-spacing: -0.8px;
        }

        .brand p {
            color: #8995a3;
            font-size: 13px;
            margin-top: 8px;
        }

        .welcome {
            margin-bottom: 26px;
        }

        .welcome h2 {
            font-size: 21px;
            color: #172b3c;
            margin-bottom: 7px;
        }

        .welcome p {
            font-size: 13px;
            color: #84909d;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #34495e;
            margin-bottom: 9px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-control {
            width: 100%;
            height: 49px;
            border: 1px solid #dce3e9;
            border-radius: 9px;
            padding: 0 14px;
            font-size: 14px;
            color: #263746;
            outline: none;
            transition: 0.2s;
            background: #fbfcfd;
        }

        .form-control:focus {
            border-color: #167a9c;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(22, 122, 156, 0.10);
        }

        .password-input {
            padding-right: 65px;
        }

        .toggle-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #167a9c;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .remember-row {
            display: flex;
            align-items: center;
            margin: 4px 0 25px;
        }

        .remember-row input {
            width: 16px;
            height: 16px;
            accent-color: #092c3a;
            cursor: pointer;
        }

        .remember-row label {
            font-size: 13px;
            color: #647383;
            margin-left: 9px;
            cursor: pointer;
        }

        .login-btn {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 9px;
            background: #092c3a;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s;
        }

        .login-btn:hover {
            background: #14536b;
            transform: translateY(-1px);
            box-shadow: 0 7px 18px rgba(9, 44, 58, 0.20);
        }

        .error-box {
            background: #fff1f0;
            border: 1px solid #ffd5d2;
            color: #c0392b;
            border-radius: 8px;
            padding: 12px 15px;
            font-size: 12px;
            margin-bottom: 22px;
        }

        .error-box p {
            margin: 4px 0;
        }

        .footer {
            text-align: center;
            color: #aab5c0;
            font-size: 11px;
            margin-top: 26px;
        }

        @media(max-width: 480px) {
            .login-card {
                padding: 35px 24px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-card">

        <div class="brand">
            <div class="brand-icon">P</div>
            <h1>PAYABLES</h1>
            <p>Management System</p>
        </div>

        <div class="welcome">
            <h2>Welcome Back!</h2>
            <p>Please sign in to access your account.</p>
        </div>

        @if ($errors->any())
            <div class="error-box">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email address"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="input-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control password-input"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button type="button"
                            class="toggle-password"
                            onclick="togglePassword()">
                        Show
                    </button>
                </div>
            </div>

            <div class="remember-row">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="login-btn">
                Sign In &nbsp; →
            </button>

        </form>

    </div>

    <div class="footer">
        &copy; {{ date('Y') }} Payables Management System.
        All rights reserved.
    </div>

</div>

<script>
    function togglePassword() {
        const password = document.getElementById('password');
        const button = document.querySelector('.toggle-password');

        if (password.type === 'password') {
            password.type = 'text';
            button.textContent = 'Hide';
        } else {
            password.type = 'password';
            button.textContent = 'Show';
        }
    }
</script>

</body>
</html>
```