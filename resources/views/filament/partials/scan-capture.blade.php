@php
    $route = request()->route()?->getName();

    // Two desk scanners, two payloads:
    //  - Visitors and borrowing requests pages → student card, which carries a UUID.
    //  - Loans page → the copy's nomor induk buku, a short free-form
    //    code (e.g. INV-000123).
    $mode = match ($route) {
        'filament.admin.resources.visits.index',
        'filament.admin.resources.borrowing-requests.index' => 'card',
        'filament.admin.resources.loans.index' => 'copy',
        default => null,
    };
@endphp

@if ($mode)
    {{-- Keyboard-wedge capture for the desk barcode/QR scanner. Invisible: it
         only listens for scans and forwards the code to the Livewire page. --}}
    <script>
        (() => {
            const mode = @js($mode);
            const uuidPattern = /[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}/i;
            const copyPattern = /^[0-9A-Za-z][0-9A-Za-z._\/-]{2,63}$/;

            let buffer = '';
            let timer = null;
            let scannedAt = 0;

            const flush = () => {
                const value = buffer.trim();
                buffer = '';
                clearTimeout(timer);

                if (value === '' || !window.Livewire) {
                    return;
                }

                if (mode === 'card') {
                    const match = value.match(uuidPattern);

                    if (match) {
                        scannedAt = Date.now();
                        window.Livewire.dispatch('scan-card', { uuid: match[0].toLowerCase() });
                    }

                    return;
                }

                // Copy codes: keep letters/digits/dashes as scanned (case is
                // significant for the lookup), reject anything else.
                if (copyPattern.test(value)) {
                    scannedAt = Date.now();
                    window.Livewire.dispatch('scan-book', { code: value });
                }
            };

            window.addEventListener('keydown', (event) => {
                if (event.ctrlKey || event.metaKey || event.altKey) {
                    return;
                }

                const tag = (event.target.tagName || '').toUpperCase();

                if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || event.target.isContentEditable) {
                    return;
                }

                if (event.key === 'Enter' || event.key === 'Tab') {
                    flush();

                    // This key ends the scan. It must not press the focused button of
                    // a dialog that still belongs to the previous card or copy.
                    if (Date.now() - scannedAt < 500) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    return;
                }

                if (/^[0-9A-Za-z._\/-]$/.test(event.key)) {
                    buffer += event.key;
                    clearTimeout(timer);
                    timer = setTimeout(flush, 350);
                }
            }, true);
        })();
    </script>
@endif
