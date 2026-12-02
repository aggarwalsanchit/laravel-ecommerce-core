@php
    $chartValues = array_values($values);
    $minValue = min(0, min($chartValues));
    $maxValue = max(0, max($chartValues));
    $span = max(1, $maxValue - $minValue);
    $zeroY = 18 + 142 * $maxValue / $span;
    $step = 552 / max(1, count($values));
@endphp
<div class="card h-100"><div class="card-body">
    <h4 class="card-title mb-1">{{ $chartTitle }}</h4><p class="text-muted mb-3">{{ $chartSubtitle }}</p>
    <svg viewBox="0 0 600 188" width="100%" role="img" aria-label="{{ $chartTitle }}">
        @foreach([18,53.5,89,124.5,160] as $lineY)<line x1="34" x2="586" y1="{{ $lineY }}" y2="{{ $lineY }}" stroke="currentColor" opacity=".12"/>@endforeach
        <line x1="34" x2="586" y1="{{ $zeroY }}" y2="{{ $zeroY }}" stroke="currentColor" opacity=".45"/>
        <g fill="currentColor" font-size="9"><text x="0" y="14">{{ number_format($maxValue,0) }}</text><text x="0" y="174">{{ number_format($minValue,0) }}</text></g>
        @foreach($values as $date=>$value)
            @php $barY=18+142*($maxValue-$value)/$span; @endphp
            <rect x="{{ 34+$loop->index*$step+2 }}" y="{{ min($zeroY,$barY) }}" width="{{ max(1,$step-4) }}" height="{{ abs($zeroY-$barY) }}" fill="{{ $value < 0 ? 'var(--bs-danger)' : 'var(--bs-primary)' }}" rx="2"><title>{{ $date }}: {{ $money ? '₹'.number_format($value,2) : number_format($value) }}</title></rect>
        @endforeach
        <g font-size="10" fill="currentColor"><text x="34" y="185">{{ array_key_first($values) }}</text><text x="586" y="185" text-anchor="end">{{ array_key_last($values) }}</text></g>
    </svg>
    @if(!array_filter($values))<p class="text-muted text-center mb-0">No activity recorded in this period.</p>@endif
</div></div>
