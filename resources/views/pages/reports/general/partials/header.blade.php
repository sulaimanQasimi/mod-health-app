{{-- Official printable header. Lines and logos come from config/request, nothing is hardcoded here. --}}
<div class="general-report-header">
    <div class="general-report-header-grid">
        <div>
            @if ($headerLogos['left'])
                <img src="{{ asset($headerLogos['left']) }}" alt="">
            @endif
        </div>

        <div class="general-report-header-lines">
            @foreach ($headerLines as $line)
                <div>{{ $line !== '' ? $line : "\u{00A0}" }}</div>
            @endforeach
        </div>

        <div>
            @if ($headerLogos['right'])
                <img src="{{ asset($headerLogos['right']) }}" alt="">
            @endif
        </div>
    </div>
</div>
