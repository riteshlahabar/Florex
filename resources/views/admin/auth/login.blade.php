{{-- Cuba's sign-in screen (authentication/login.blade.php): login-card > login-main > theme-form. --}}
<x-admin.layout title="Sign in">
    <div class="container-fluid p-0">
        <div class="row m-0">
            <div class="col-12 p-0">
                <div class="login-card login-dark">
                    <div>
                        <div>
                            <a class="logo" href="{{ route('admin.login') }}">
                                <img class="img-fluid for-light" src="{{ asset(setting('brand.logo') ?: 'images/florex/florex-logo.webp') }}" alt="{{ setting('brand.name') ?: 'FLOREX' }} admin">
                            </a>
                        </div>
                        <div class="login-main">
                            <form novalidate method="POST" action="{{ route('admin.login.attempt') }}" class="theme-form">
                                @csrf
                                <h4>Sign in to account</h4>
                                <p>Staff sign-in. Customers sign in on the storefront.</p>

                                <x-admin.messages />

                                <div class="form-group" data-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                                    <label class="col-form-label" for="email">Email Address <span class="txt-danger">*</span></label>
                                    <input id="email" class="form-control" name="email" type="email" value="{{ old('email') }}" required autofocus
                                           aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-error">
                                    @error('email')
                                        <div class="invalid-feedback d-block" id="email-error" role="alert">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group" data-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                                    <label class="col-form-label" for="password">Password <span class="txt-danger">*</span></label>
                                    <div class="form-input position-relative">
                                        <input id="password" class="form-control" name="password" type="password" required placeholder="*********"
                                               aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-error">
                                        {{-- Feather icons: Cuba draws this one with Font Awesome, which FLOREX does not load. --}}
                                        <button type="button" class="show-hide f-light border-0 bg-transparent p-0" aria-label="Show password" aria-pressed="false">
                                            <i data-feather="eye" width="16" height="16"></i>
                                            <i data-feather="eye-off" width="16" height="16" class="d-none"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="invalid-feedback d-block" id="password-error" role="alert">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group mb-0">
                                    <div class="form-check">
                                        <input class="checkbox-primary form-check-input" id="remember" name="remember" value="1" type="checkbox">
                                        <label class="text-muted form-check-label" for="remember">Remember me</label>
                                    </div>
                                    <div class="text-end">
                                        <button class="btn btn-primary btn-block w-100 mt-3" type="submit">Sign in</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin.layout>
