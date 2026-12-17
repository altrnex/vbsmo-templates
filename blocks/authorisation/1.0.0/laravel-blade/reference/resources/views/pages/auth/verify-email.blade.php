<x-layouts::auth :title="__('Verify email')">
    <x-auth-header :title="__('Verify email')" :description="__('Check your inbox for your verification link.')" />
    @if (session('status') === 'verification-link-sent')
        <p>{{ __('A new link has been sent.') }}</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <flux:button type="submit">{{ __('Resend verification email') }}</flux:button>
    </form>
</x-layouts::auth>
