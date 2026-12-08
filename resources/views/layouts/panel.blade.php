<div class="panelHead">
    <div>
        <h2>@yield('panelTitle')</h2>
        @hasSection('panelSub')
            <p>@yield('panelSub')</p>
        @endif
    </div>
    <button type="button" class="panelClose" data-panel-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
</div>
<div class="panelBody">
    @yield('formBody')
</div>
<div class="panelFoot">
    @yield('formFooter')
</div>
@stack('scripts')
