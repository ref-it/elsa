<div class="infotext p-6 sm:p-8 dark:text-white">
    <h1>{{ __('common.accessibility') }}</h1>
    @if(app()->getLocale() == "en")
        {{ App\Support\RichText::toHtml($accessibility[1]) }}
    @else
        {{ App\Support\RichText::toHtml($accessibility[0]) }}
    @endif
</div>