<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    <link rel="stylesheet" href="{{asset('Elements/style_etudiant.css')}}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css">
</head>
<body>
    <div class="container_authentification">
        <div class="authentification">
            <div class="form-login">
                <div class="top">
                    <h3>BIENVENUE À</h3>
                    <div class="logo">
                        <img src="{{asset('Elements/images/logo.png')}}" alt="">
                    </div>
                    <span>Authentifiez-vous pour accéder à votre espace.</span>
                </div>
                @if (session('success'))
                    <p class="login_message login_success" role="status">{{ session('success') }}</p>
                @endif
                <form method="POST" action="{{ route('connexion.envoyer') }}">
                    @csrf
                    <div class="input-box">
                        <span><i class="fa-regular fa-user"></i></span>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="Adresse e-mail..." required autofocus autocomplete="username">
                    </div>
                    @error('email')
                        <p class="login_message login_error" role="alert">{{ $message }}</p>
                    @enderror
                    <div class="input-box">
                        <span><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" id="password" placeholder="Mot de passe..." required autocomplete="current-password">
                        <button type="button" class="toggle_password" id="togglePassword" aria-label="Afficher ou masquer le mot de passe"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    @error('password')
                        <p class="login_message login_error" role="alert">{{ $message }}</p>
                    @enderror
                    <label class="remember_me">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))> Se souvenir de moi
                    </label>
                    <div class="forgot_password">
                        <p>Vous avez oublié votre mot de passe ?</p>
                        <span class="disabled_link" aria-disabled="true" title="Bientôt disponible">Mot de passe oublié · Bientôt disponible</span>
                    </div>
                    <button type="submit" class="submit">CONNECTEZ-VOUS</button>
                </form>
                <script>
                    document.getElementById('togglePassword').addEventListener('click', () => {
                        const field = document.getElementById('password');
                        field.type = field.type === 'password' ? 'text' : 'password';
                    });
                </script>
            </div>
            <div class="presentation">
                <div class="logo_presentation">
                    <img src="{{asset('Elements/images/logo.png')}}" alt="">
                </div>
                <div class="presentation_text">
                    <p>Bénéficiez de notre formation de qualité sur cette plateforme</p>
                </div>
            </div>
        </div>
    </div>
<script src="{{asset('Elements/js/navigation.js')}}"></script>
</body>
</html>
