{{ __('auth::verification.mail.intro', ['app' => config('app.name')]) }}

{{ $code }}

{{ __('auth::verification.mail.expires', ['minutes' => $minutes]) }}

{{ __('auth::verification.mail.ignore') }}
