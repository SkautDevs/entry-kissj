function getBearerTokenFromCookie()
{
    return document.cookie.match(new RegExp('(^| )bearerToken=([^;]+)'))[2];
}

// kissj answers 401 with an empty or plain-text body, so only JSON bodies are parsed
async function readKissjResponse(response)
{
    const contentType = response.headers.get('Content-Type') || '';

    return contentType.includes('application/json') ? await response.json() : null;
}

// for a failed kissj response: 401 asks for a new token, otherwise shows the kissj reason or the HTTP status
function showKissjFailure(response, responseData, subject)
{
    if (response.status === 401) {
        showInvalidTokenOverlay();
        return;
    }
    const reason = responseData && responseData.reason
        ? responseData.reason
        : 'HTTP ' + response.status;
    showResultOverlay('rejected', 'ZAMÍTNUTO', [subject, reason].filter(Boolean).join(' — '));
}

// ISO 8601 timestamp from kissj to "YYYY-MM-DD HH:MM"
function formatEntryDateTime(entryDateTime)
{
    return (entryDateTime || '').replace('T', ' ').substring(0, 16);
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

async function postToKissj(form)
{
    return fetch(
        form.action,
        {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'authorization': 'Bearer ' + getBearerTokenFromCookie(),
            },
        },
    );
}

async function sendEntryRequest(event, form, participantId, participantName)
{
    event.preventDefault();
    const resultElement = form.getElementsByClassName('formResult')[0];
    resultElement.innerText = '↻';
    const isLeave = form.action.includes('/leave/');

    try {
        const response = await postToKissj(form);
        const responseData = await readKissjResponse(response);
        if (!response.ok || responseData === null) {
            resultElement.innerText = '☠';
            showKissjFailure(response, responseData, participantName);
            return;
        }

        // the participant is in the target state either way, so the row gets updated in both cases
        updateParticipantStatus(participantId, isLeave);

        // no alteredParticipantId means kissj changed nothing - the participant had entered or left before
        if (!('alteredParticipantId' in responseData)) {
            resultElement.innerText = '☠';
            if (isLeave) {
                showResultOverlay('rejected', 'UŽ ODEŠEL', participantName);
            } else {
                showResultOverlay(
                    'rejected',
                    'UŽ VSTOUPIL',
                    participantName + ' — ' + formatEntryDateTime(responseData.entryDateTime),
                );
            }
            return;
        }

        resultElement.innerText = '✔';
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
        const response = await postToKissj(form);
        const responseData = await readKissjResponse(response);
        if (!response.ok || responseData === null) {
            resultElement.innerText = '☠';
            showKissjFailure(response, responseData, leaderName);
            return;
        }

        const alteredIds = responseData.alteredParticipantIds || [];
        if (alteredIds.length === 0) {
            resultElement.innerText = '☠';
            showResultOverlay('rejected', 'NIKDO NEZMĚNĚN', leaderName);
            return;
        }

        resultElement.innerText = '✔';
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
