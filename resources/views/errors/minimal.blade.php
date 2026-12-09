@php
    $status = $exception->getStatusCode() ?? 500;
    $titles = [
        400 => 'Bad Request',
        405 => 'Method Not Allowed',
        408 => 'Request Timeout',
        422 => 'Unprocessable Data',
    ];
@endphp

<x-layouts::auth :title="__('Error')">
    <x-error-page
        :code="$status"
        :title="$titles[$status] ?? 'Something Went Wrong'"
        message="Your request could not be processed at this time. Please try again or return to the home page."
        icon="exclamation-triangle"
    />
</x-layouts::auth>
