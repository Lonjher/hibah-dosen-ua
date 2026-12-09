<x-layouts::auth :title="__('401')">
    <x-error-page
        code="401"
        title="Authentication Required"
        message="You must sign in to access this page."
    />
</x-layouts::auth>
