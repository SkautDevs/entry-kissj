const SCAN_INTERVAL_MS = 300;
const SCAN_DEBOUNCE_MS = 10000; // long enough to lower the phone after a green; a genuine later re-scan still shows the red fraud signal

let scanStream = null;
let scanTimer = null;
let lastScannedCode = null;
let lastScannedAt = 0;
let scanRequestInFlight = false;

async function openScanView()
{
    if (!('BarcodeDetector' in window)) {
        showResultOverlay('error', 'SKENER NEPODPOROVÁN', 'tento prohlížeč neumí číst QR — použij filtr a seznam');
        return;
    }

    if (scanStream !== null || scanTimer !== null) {
        return;
    }

    const video = document.getElementById('scanVideo');
    try {
        scanStream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}});
    } catch (error) {
        showResultOverlay('error', 'KAMERA NEDOSTUPNÁ', 'povol přístup ke kameře a zkus znovu');
        console.log(error.message);
        return;
    }
    video.srcObject = scanStream;
    await video.play();

    document.getElementById('scanView').style.display = 'flex';
    const detector = new BarcodeDetector({formats: ['qr_code']});
    scanTimer = setInterval(() => detectQrCode(detector, video), SCAN_INTERVAL_MS);
}

function closeScanView()
{
    if (scanTimer !== null) {
        clearInterval(scanTimer);
        scanTimer = null;
    }
    if (scanStream !== null) {
        scanStream.getTracks().forEach(track => track.stop());
        scanStream = null;
    }
    document.getElementById('scanVideo').srcObject = null;
    document.getElementById('scanView').style.display = 'none';
    scanRequestInFlight = false;
    lastScannedAt = 0;
}

async function detectQrCode(detector, video)
{
    if (scanRequestInFlight || video.readyState < 2) {
        return;
    }

    let barcodes;
    try {
        barcodes = await detector.detect(video);
    } catch (error) {
        return; // transient decode errors are expected between frames
    }
    if (barcodes.length === 0) {
        return;
    }

    const code = barcodes[0].rawValue;
    const now = Date.now();
    if (code === lastScannedCode && now - lastScannedAt < SCAN_DEBOUNCE_MS) {
        return;
    }
    lastScannedCode = code;
    lastScannedAt = now;
    await sendScanEntryRequest(code);
}

function isOnSignList(fullName)
{
    const signNames = JSON.parse(document.getElementById('scanView').dataset.signNames || '[]');
    // same normalization as SignList::normalizeName - lowercase, sorted tokens
    const key = (fullName || '').toLowerCase().trim().split(/\s+/).sort().join(' ');

    return signNames.includes(key);
}

async function sendScanEntryRequest(entryCode)
{
    scanRequestInFlight = true;
    const kissjBaseUrl = document.getElementById('scanView').dataset.kissjBaseUrl;

    try {
        const response = await fetch(
            kissjBaseUrl + 'v3/entry/code/' + encodeURIComponent(entryCode),
            {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({eventSecret: getBearerTokenFromCookie()}),
                signal: AbortSignal.timeout(10000),
            },
        );

        const responseData = await response.json();
        if (!response.ok) {
            showResultOverlay('rejected', 'ZAMÍTNUTO', responseData.reason || '');
            return;
        }
        if (responseData.status === 'used') {
            const enteredAt = (responseData.entryDateTime || '').replace('T', ' ').substring(0, 16);
            showResultOverlay('rejected', 'UŽ VSTOUPIL', responseData.fullName + ' — ' + enteredAt);
            return;
        }

        const tshirt = responseData.tshirtSize ? ' — 👕 ' + responseData.tshirtSize : '';
        const needsSign = isOnSignList(responseData.fullName) ? ' — ✍️ potřeba podepsat' : '';
        showResultOverlay('success', 'VSTUP OK', responseData.fullName + ' — věk ' + (responseData.ageAtEventStart ?? '?') + tshirt + needsSign);
        refreshList();
    } catch (error) {
        showResultOverlay('error', 'CHYBA SPOJENÍ', 'zkus znovu');
        console.log(error.message);
        lastScannedAt = 0;
    } finally {
        scanRequestInFlight = false;
    }
}
