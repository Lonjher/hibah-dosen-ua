<x-layouts::auth :title="__('429')">
    <x-error-page
        code="429"
        title="Too Many Requests"
        message="You have made too many requests in a short period. Please wait a moment before trying again."
    />
</x-layouts::auth>
