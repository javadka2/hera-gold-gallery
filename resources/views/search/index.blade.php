<x-dynamic-component :component="$layoutComponent" :title="$pageTitle">
    @php
        $resultCount = collect($groups)->sum(fn ($group) => count($group['items']));
    @endphp

    <section class="hera-search-page" aria-labelledby="hera-search-title">
        <div class="hera-search-page-heading">
            <div>
                <span>{{ app()->isLocale('fa') ? 'جست‌وجوی سراسری HERA' : 'HERA global search' }}</span>
                <h2 id="hera-search-title">{{ $pageTitle }}</h2>
                @if ($term !== '')
                    <p>{{ app()->isLocale('fa') ? 'نتایج برای' : 'Results for' }} <strong>«{{ $term }}»</strong></p>
                @else
                    <p>{{ app()->isLocale('fa') ? 'برای پیدا کردن کاربر، مشتری، کالا، سند یا فاکتور جست‌وجو کنید.' : 'Find users, customers, products, documents, invoices and more.' }}</p>
                @endif
            </div>
            @if ($term !== '' && $resultCount > 0)
                <span class="hera-search-count">{{ localizeNumber($resultCount) }} {{ app()->isLocale('fa') ? 'نتیجه' : 'results' }}</span>
            @endif
        </div>

        @if (mb_strlen($term) === 1)
            <div class="hera-search-empty">
                <span class="hera-search-empty-icon" aria-hidden="true">⌕</span>
                <strong>{{ app()->isLocale('fa') ? 'عبارت جست‌وجو کوتاه است' : 'Search term is too short' }}</strong>
                <p>{{ app()->isLocale('fa') ? 'حداقل دو حرف یا عدد وارد کنید.' : 'Enter at least two characters or digits.' }}</p>
            </div>
        @elseif ($term === '')
            <div class="hera-search-empty">
                <span class="hera-search-empty-icon" aria-hidden="true">⌕</span>
                <strong>{{ app()->isLocale('fa') ? 'چه چیزی را پیدا کنیم؟' : 'What are you looking for?' }}</strong>
                <p>{{ app()->isLocale('fa') ? 'عبارت موردنظرتان را در کادر جست‌وجوی بالای صفحه وارد کنید.' : 'Enter a search term in the search bar above.' }}</p>
            </div>
        @elseif ($resultCount === 0)
            <div class="hera-search-empty">
                <span class="hera-search-empty-icon" aria-hidden="true">⌕</span>
                <strong>{{ __('No results found') }}</strong>
                <p>{{ app()->isLocale('fa') ? 'عبارت دیگری را امتحان کنید یا املای آن را بررسی کنید.' : 'Try another term or check the spelling.' }}</p>
            </div>
        @else
            <div class="hera-search-groups">
                @foreach ($groups as $group)
                    <section class="hera-search-group" aria-label="{{ $group['label'] }}">
                        <h3>{{ $group['label'] }} <span>{{ localizeNumber(count($group['items'])) }}</span></h3>
                        <div class="hera-search-results-list">
                            @foreach ($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="hera-search-result">
                                    <span class="hera-search-result-copy">
                                        <strong>{{ $item['title'] }}</strong>
                                        @if (!empty($item['subtitle']))
                                            <small>{{ $item['subtitle'] }}</small>
                                        @endif
                                    </span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14m-6-6 6 6-6 6" />
                                    </svg>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </section>
</x-dynamic-component>
