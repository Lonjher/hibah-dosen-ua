<x-layouts::auth :title="__('419')">
    <x-error-page
        code="419"
        title="Session Expired"
        message="Your session has expired due to inactivity. Please reload the page and try again."
    />
</x-layouts::auth>
