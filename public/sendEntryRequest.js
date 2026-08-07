function getBearerTokenFromCookie()
{
    return document.cookie.match(new RegExp('(^| )bearerToken=([^;]+)'))[2];
}

function updateParticipantStatus(participantId, isLeave)
{
    const rowElement = document.getElementById('roleListItem-' + participantId);
    if (!rowElement) {
        return;
    }
    if (isLeave) {
        rowElement.innerHTML = rowElement.innerHTML.replace('🎪 na akci', '👋 pryč');
    } else {
        rowElement.innerHTML = rowElement.innerHTML.replace('⌛ na cestě', '🎪 na akci');
    }
}

async function sendEntryRequest(event, form, participantId, participantName)
{
    event.preventDefault();
    const resultElement = form.getElementsByClassName('formResult')[0];
    resultElement.innerText = '↻';
    const isLeave = form.action.includes('/leave/');

    try {
        const response = await fetch(
            form.action,
            {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'authorization': 'Bearer ' + getBearerTokenFromCookie(),
                },
            },
        );

        const responseData = await response.json();
        if (!response.ok) {
            resultElement.innerText = '☠';
            const reason = responseData.reason ? ' — ' + responseData.reason : '';
            showResultOverlay('rejected', 'ZAMÍTNUTO', participantName + reason);
            return;
        }

        resultElement.innerText = '✔';
        updateParticipantStatus(participantId, isLeave);
        showResultOverlay('success', isLeave ? 'ODCHOD OK' : 'VSTUP OK', participantName);
    } catch (error) {
        resultElement.innerText = '☠';
        showResultOverlay('error', 'CHYBA SPOJENÍ', 'zkus znovu');
        console.log(error.message);
    }
}

async function sendGroupRequest(event, form, leaderName)
{
    event.preventDefault();
    const resultElement = form.getElementsByClassName('formResult')[0];
    resultElement.innerText = '↻';
    const isLeave = form.action.includes('/leave/');

    try {
        const response = await fetch(
            form.action,
            {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'authorization': 'Bearer ' + getBearerTokenFromCookie(),
                },
            },
        );

        const responseData = await response.json();
        if (!response.ok) {
            resultElement.innerText = '☠';
            const reason = responseData.reason ? ' — ' + responseData.reason : '';
            showResultOverlay('rejected', 'ZAMÍTNUTO', leaderName + reason);
            return;
        }

        resultElement.innerText = '✔';
        const alteredIds = responseData.alteredParticipantIds || [];
        alteredIds.forEach(id => updateParticipantStatus(id, isLeave));
        showResultOverlay(
            'success',
            isLeave ? 'ODCHOD OK' : 'VSTUP OK',
            leaderName + (isLeave ? ' — odešlo ' : ' — vstoupilo ') + alteredIds.length + ' lidí',
        );
    } catch (error) {
        resultElement.innerText = '☠';
        showResultOverlay('error', 'CHYBA SPOJENÍ', 'zkus znovu');
        console.log(error.message);
    }
}
