<div class="infotext p-6 sm:p-8 dark:text-white">
    @if(app()->getLocale() == "en")
        {{ App\Support\RichText::toHtml($infotext[1]) }}
    @else
        {{ App\Support\RichText::toHtml($infotext[0]) }}
    @endif
</div>