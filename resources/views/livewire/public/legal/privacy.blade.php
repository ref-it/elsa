<div class="infotext p-6 sm:p-8 dark:text-white">
    <h1>{{ __('common.privacyPolicy') }}</h1>
    @if(app()->getLocale() == "en")
        {{ App\Support\RichText::toHtml($privacy[1]) }}
    @else
        {{ App\Support\RichText::toHtml($privacy[0]) }}
    @endif
</div>