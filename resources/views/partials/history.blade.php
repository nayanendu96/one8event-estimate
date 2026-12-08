@php
    $historyCreated = $record->created_at ?? null;
    $historyUpdated = $record->updated_at ?? null;
@endphp
@if ($historyCreated || $historyUpdated)
    <div class="historyBlock">
        <h2 class="sectionTitle">History</h2>
        @if ($historyCreated)
            <div class="historyItem">
                <i class="fa-solid fa-plus"></i>
                <span><b>{{ $noun ?? 'Record' }} created</b><br>{{ $historyCreated->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} · {{ $historyCreated->timezone('Asia/Kolkata')->diffForHumans() }}</span>
            </div>
        @endif
        @if ($historyUpdated && (!$historyCreated || $historyUpdated->ne($historyCreated)))
            <div class="historyItem">
                <i class="fa-solid fa-pen"></i>
                <span><b>Last updated</b><br>{{ $historyUpdated->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} · {{ $historyUpdated->timezone('Asia/Kolkata')->diffForHumans() }}</span>
            </div>
        @endif
    </div>
@endif
