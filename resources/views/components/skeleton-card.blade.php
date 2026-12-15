@props(['count' => 4])

@for ($i = 0; $i < $count; $i++)
    <div class="reloo-skeleton-card" aria-hidden="true">
        <div class="reloo-skeleton reloo-skeleton-thumb"></div>
        <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--short"></div>
        <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--medium"></div>
        <div class="reloo-skeleton reloo-skeleton-line reloo-skeleton-line--short mb-0"></div>
    </div>
@endfor
