{{-- Marks an input whose value decides money or fulfillment in production. Always shown, filled or not. --}}
<span {{ $attributes->merge(['class' => 'inline-block w-2 h-2 shrink-0 rounded-full bg-red-600 align-middle']) }} title="{{ __('Production decision') }}"><span class="sr-only">{{ __('Production decision') }}</span></span>
