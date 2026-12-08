@php
    $asView = $asView ?? false;
    $barNumber = trim((string) $quotationNumber);
    $showDetails = ($canFields ?? false) || ($canStatus ?? false);
    $companyKey = mb_strtolower(trim((string) ($estimateData['header']['companyName'] ?? '')));
    $partyMatch = $companyKey === '' ? null : collect($parties ?? [])->first(
        fn ($party) => mb_strtolower(trim((string) $party['name'])) === $companyKey
    );
@endphp
<div class="quoBar no-print">
    <div class="quoBarTitle">
        <h1>
<span class="quoBarTitleText">{{ ($asView || $estimateId !== '') ? 'Quotation' : 'New quotation' }}</span>
            <span class="quoBarNumber" @if ($barNumber === '') hidden @endif>{{ $barNumber }}</span>
        </h1>
        @if ($estimateLocked)
            <span class="badge is-locked"><i class="fa-solid fa-lock"></i> Locked</span>
        @endif
        <div class="estimateSaveStatus is-hidden" role="status" aria-live="polite" aria-hidden="true"></div>
    </div>

    <div class="quoBarActions">
        @if (!$asView)
            <div class="pills quoRate" role="group" aria-label="Rate type">
                <button type="button" class="rateToggleBtn" data-rate-mode="b2b">B2B</button>
                <button type="button" class="rateToggleBtn is-active" data-rate-mode="d2c">B2C</button>
            </div>
        @endif

        <button type="button" class="btn secondary small estimatePrintBtn"><i class="fa-solid fa-print"></i> Print</button>

        @if ($asView)
            @if ($canEdit)
                <a class="btn small" href="{{ url('/estimate?id='.$estimateId.'&start=1') }}"><i class="fa-solid fa-pen"></i> Edit</a>
            @endif
            @if ($canList)
                <a class="btn secondary small" href="{{ $isManager ? url('/manager/estimates') : url('/estimates') }}">Quotations</a>
            @endif
        @else
            @if ($canLock && $estimateId !== '' && !$estimateLocked)
                <form class="quoInlineForm" method="post" action="{{ url('/estimates/'.$estimateId.'/lock') }}" onsubmit="return confirm('Lock this quotation? It cannot be edited after locking.');">
                    @csrf
                    <input type="hidden" name="locked" value="1">
                    <input type="hidden" name="redirect" value="editor">
                    <button type="submit" class="btn secondary small"><i class="fa-solid fa-lock"></i> Lock</button>
                </form>
            @endif
            @if ($canVendor && $estimateId !== '')
                <button type="button" class="btn secondary small estimateCreateVendorBtn">Create Vendor Requirement</button>
            @endif
            @if ($isAdmin)
                <button type="button" class="btn secondary small estimateCalculatorBtn"><i class="fa-solid fa-calculator"></i> Calculator</button>
            @endif
            @if ($canCreate)
                <a class="btn small" href="{{ url('/estimate') }}"><i class="fa-solid fa-plus"></i> New quotation</a>
            @endif
            @if ($canList)
                <a class="btn secondary small" href="{{ $isManager ? url('/manager/estimates') : url('/estimates') }}">Quotations</a>
            @endif
        @endif
    </div>
</div>

@if ($showDetails)
<section class="quoDetails card no-print" id="quoDetails"
    data-id="{{ $estimateId }}"
    data-contacts-base="{{ url('/api/parties') }}"
    data-phone-url="{{ route('api.estimates.phone') }}"
    data-fields-url="{{ route('api.estimates.fields') }}"
    data-status-url="{{ route('api.estimates.status') }}">
    <div class="cardHead">
        <h2>Details</h2>
        <span class="muted quoDetailsHint" @if ($estimateId !== '') hidden @endif>Add items to the quotation first. It saves automatically, then these fields unlock.</span>
        <span class="quoDetailsState" aria-live="polite"></span>
    </div>
    <div class="cardBody quoDetailsGrid">
        @if ($canFields)
            <div class="quoField quoContactField">
                <span id="quoContactLabel">Contact person</span>
                <div class="quoContact" data-party-id="{{ $partyMatch['id'] ?? '' }}" data-party-name="{{ $partyMatch['name'] ?? '' }}">
                    <button type="button" class="quoContactBtn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="quoContactLabel" @if ($estimateId === '' || !$partyMatch) disabled @endif>
                        <span class="quoContactText">
                            <span class="quoContactName">{{ $projectOwner }}</span>
                            <span class="quoContactPhone">{{ $listPhone }}</span>
                            <span class="quoContactPlaceholder">Choose a contact person</span>
                        </span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="quoContactMenu" hidden>
                        <div class="quoContactList" role="listbox" aria-labelledby="quoContactLabel"></div>
                        <button type="button" class="quoContactSaveCurrent" hidden></button>
                        <button type="button" class="quoContactNew"><i class="fa-solid fa-plus"></i> New contact person</button>
                        <form class="quoContactForm" hidden>
                            <input type="text" class="quoContactNameInput" placeholder="Name" maxlength="255" autocomplete="off" required>
                            <input type="text" class="quoContactPhoneInput" placeholder="Phone" maxlength="32" autocomplete="off" inputmode="tel">
                            <p class="quoContactError" hidden></p>
                            <div class="quoContactFormActions">
                                <button type="button" class="btn secondary small quoContactCancel">Cancel</button>
                                <button type="submit" class="btn small">Add &amp; select</button>
                            </div>
                        </form>
                    </div>
                </div>
                <small class="quoContactHelp" @if ($estimateId === '' || $partyMatch) hidden @endif>Choose the organisation on the quotation first, then pick one of its contact people.</small>
            </div>
        @elseif ($projectOwner !== '' || $listPhone !== '')
            <div class="quoField">
                <span>Contact person</span>
                <div class="quoContactStatic">{{ $projectOwner }}@if ($listPhone !== '') <small>{{ $listPhone }}</small>@endif</div>
            </div>
        @endif
        @if ($canStatus)
            <div class="quoField">
                <span>Status</span>
                <div class="pills quoStatus" role="group" aria-label="Quotation status">
                    @foreach (['open', 'accepted', 'rejected'] as $statusOption)
                        <button type="button" class="quoStatusPill {{ $workflowStatus === $statusOption ? 'is-active' : '' }}" data-status="{{ $statusOption }}" aria-pressed="{{ $workflowStatus === $statusOption ? 'true' : 'false' }}" @if ($estimateId === '') disabled @endif>{{ estimate_workflow_status_label($statusOption) }}</button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endif
