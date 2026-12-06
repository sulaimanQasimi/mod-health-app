/**
 * Open a payment receipt slip in a dedicated print window.
 * Prefers a sized window over a nameless tab so layout/print work reliably.
 */
export function openReceiptSlip(url: string): Window | null {
    if (!url) {
        return null;
    }

    const features = [
        'popup=yes',
        'width=780',
        'height=920',
        'left=120',
        'top=40',
        'menubar=no',
        'toolbar=no',
        'location=no',
        'status=no',
        'resizable=yes',
        'scrollbars=yes',
    ].join(',');

    const slip = window.open(url, 'finance_receipt_slip', features);

    if (slip) {
        slip.focus();
        return slip;
    }

    // Popup blocked — fall back to a normal tab.
    window.open(url, '_blank', 'noopener,noreferrer');
    return null;
}
