const REFRESH_INTERVAL_MS = 60000;

async function refreshList()
{
    let response;
    try {
        response = await fetch(window.location.href);
    } catch (error) {
        return; // offline - keep current data, try again next tick
    }

    if (response.redirected) {
        window.location.reload(); // session expired - land on the token form for real
        return;
    }

    const html = await response.text();
    const freshDocument = new DOMParser().parseFromString(html, 'text/html');

    const openRowIds = Array.from(document.querySelectorAll('details[open]')).map(details => details.id);

    document.querySelectorAll('.roleList').forEach(section => {
        const freshSection = freshDocument.getElementById(section.id);
        if (freshSection) {
            section.replaceWith(freshSection);
        }
    });

    openRowIds.forEach(id => {
        const row = document.getElementById(id);
        if (row) {
            row.setAttribute('open', '');
        }
    });

    filterInput();
}

setInterval(() => {
    if (document.visibilityState === 'visible') {
        refreshList();
    }
}, REFRESH_INTERVAL_MS);

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        refreshList();
    }
});
