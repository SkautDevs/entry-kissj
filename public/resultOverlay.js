const OVERLAY_SUCCESS_HIDE_MS = 2000;

function showResultOverlay(kind, title, detail, onClick = hideResultOverlay)
{
    hideResultOverlay();

    const overlay = document.createElement('div');
    overlay.id = 'resultOverlay';
    overlay.className = 'resultOverlay resultOverlay-' + kind;

    const heading = document.createElement('h1');
    heading.innerText = title;
    overlay.appendChild(heading);

    if (detail) {
        const detailElement = document.createElement('p');
        detailElement.innerText = detail;
        overlay.appendChild(detailElement);
    }

    overlay.addEventListener('click', onClick);
    document.body.appendChild(overlay);

    if (kind === 'success') {
        setTimeout(() => {
            if (document.getElementById('resultOverlay') === overlay) {
                hideResultOverlay();
            }
        }, OVERLAY_SUCCESS_HIDE_MS);
    }
}

// kissj rejected the token (401) - tapping leads to the token form
function showInvalidTokenOverlay()
{
    showResultOverlay('rejected', 'NEPLATNÝ TOKEN', 'klepni a zadej nový', () => {
        window.location.href = 'showBearerTokenInput';
    });
}

function hideResultOverlay()
{
    const overlay = document.getElementById('resultOverlay');
    if (overlay) {
        overlay.remove();
    }
}
