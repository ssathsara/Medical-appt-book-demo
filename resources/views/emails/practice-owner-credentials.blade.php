<x-mail::message>
# Welcome to {{ $clinic->name }}

An account has been created for you as the practice owner of **{{ $clinic->name }}**.

Use the credentials below to log in. You will be required to set a new password on your first login.

- **Email:** {{ $user->email }}
- **Temporary password:** {{ $temporaryPassword }}

<x-mail::button :url="url('/')">
Log In
</x-mail::button>

If you did not expect this account, please contact the clinic administrator.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
