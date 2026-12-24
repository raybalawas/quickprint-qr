const input = document.querySelector('#document-input');
const previewCanvas = document.querySelector('#preview-canvas');
const overlayCanvas = document.querySelector('#corner-overlay');
const processButton = document.querySelector('#process-button');
const sendButton = document.querySelector('#send-button');
const skipCrop = document.querySelector('#skip-crop');
const status = document.querySelector('#status');
const uploadUrl = document.querySelector('#scan-page').dataset.uploadUrl;
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

let selectedFile = null;
let readyFile = null;
let cornerPoints = null;
let activeCorner = null;
let scanner = null;
function setStatus(message, isError = false) {
    status.textContent = message;
    status.className = isError ? 'text-sm text-red-600' : 'text-sm text-slate-600';
}

function drawImage(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();

        image.onload = () => {
            previewCanvas.width = image.naturalWidth;
            previewCanvas.height = image.naturalHeight;
            previewCanvas.getContext('2d').drawImage(image, 0, 0);
            overlayCanvas.width = image.naturalWidth;
            overlayCanvas.height = image.naturalHeight;
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Could not read this image.'));
        };
        image.src = url;
    });
}

function fallbackCorners(width, height) {
    const marginX = width * 0.04;
    const marginY = height * 0.04;

    return {
        topLeftCorner: { x: marginX, y: marginY },
        topRightCorner: { x: width - marginX, y: marginY },
        bottomLeftCorner: { x: marginX, y: height - marginY },
        bottomRightCorner: { x: width - marginX, y: height - marginY },
    };
}

function drawCorners() {
    if (!cornerPoints) {
        return;
    }

    const ctx = overlayCanvas.getContext('2d');
    ctx.clearRect(0, 0, overlayCanvas.width, overlayCanvas.height);
    ctx.strokeStyle = '#f97316';
    ctx.fillStyle = '#ffffff';
    ctx.lineWidth = Math.max(4, overlayCanvas.width / 300);

    const points = [
        cornerPoints.topLeftCorner,
        cornerPoints.topRightCorner,
        cornerPoints.bottomRightCorner,
        cornerPoints.bottomLeftCorner,
    ];

    ctx.beginPath();
    ctx.moveTo(points[0].x, points[0].y);
    points.slice(1).forEach((point) => ctx.lineTo(point.x, point.y));
    ctx.closePath();
    ctx.stroke();

    points.forEach((point) => {
        ctx.beginPath();
        ctx.arc(point.x, point.y, Math.max(14, overlayCanvas.width / 80), 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();
    });
}

async function detectCorners() {
    if (!window.cv?.Mat || typeof window.jscanify !== 'function') {
        cornerPoints = fallbackCorners(previewCanvas.width, previewCanvas.height);
        drawCorners();
        return;
    }

    scanner ??= new window.jscanify();

    const mat = window.cv.imread(previewCanvas);
    const contour = scanner.findPaperContour(mat);
    mat.delete();

    cornerPoints = contour
        ? scanner.getCornerPoints(contour)
        : fallbackCorners(previewCanvas.width, previewCanvas.height);

    if (contour) {
        contour.delete();
    }

    drawCorners();
}

function getPointerPosition(event) {
    const rect = overlayCanvas.getBoundingClientRect();

    return {
        x: (event.clientX - rect.left) * (overlayCanvas.width / rect.width),
        y: (event.clientY - rect.top) * (overlayCanvas.height / rect.height),
    };
}

function closestCorner(position) {
    const entries = Object.entries(cornerPoints);
    let closest = null;
    let closestDistance = Infinity;

    entries.forEach(([name, point]) => {
        const distance = Math.hypot(position.x - point.x, position.y - point.y);
        if (distance < closestDistance) {
            closestDistance = distance;
            closest = name;
        }
    });

    return closestDistance < overlayCanvas.width * 0.09 ? closest : null;
}

overlayCanvas.addEventListener('pointerdown', (event) => {
    activeCorner = closestCorner(getPointerPosition(event));
    if (activeCorner) {
        overlayCanvas.setPointerCapture(event.pointerId);
    }
});

overlayCanvas.addEventListener('pointermove', (event) => {
    if (!activeCorner) {
        return;
    }

    const position = getPointerPosition(event);
    cornerPoints[activeCorner] = {
        x: Math.max(0, Math.min(overlayCanvas.width, position.x)),
        y: Math.max(0, Math.min(overlayCanvas.height, position.y)),
    };
    drawCorners();
});

overlayCanvas.addEventListener('pointerup', () => {
    activeCorner = null;
});

async function processRawImage() {
    if (!selectedFile || !cornerPoints) {
        throw new Error('Select an image first.');
    }

    const outputCanvas = document.createElement('canvas');
    outputCanvas.width = 1240;
    outputCanvas.height = 1754;
    const context = outputCanvas.getContext('2d');
    context.filter = 'grayscale(1) contrast(1.25) brightness(1.08)';

    if (window.cv?.Mat && typeof window.jscanify === 'function') {
        scanner ??= new window.jscanify();
        const extracted = scanner.extractPaper(
            previewCanvas,
            outputCanvas.width,
            outputCanvas.height,
            cornerPoints
        );

        if (extracted) {
            context.drawImage(extracted, 0, 0);
        } else {
            drawFullImage(context, outputCanvas);
        }
    } else {
        drawFullImage(context, outputCanvas);
    }

    const pdf = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        compress: true,
    });
    pdf.addImage(outputCanvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, 210, 297);

    const blob = pdf.output('blob');
    readyFile = new File([blob], 'quickprint.pdf', { type: 'application/pdf' });
    sendButton.disabled = false;
    setStatus('Document cropped and formatted. Review corners if needed.');
}

function drawFullImage(context, outputCanvas) {
    const sourceWidth = previewCanvas.width;
    const sourceHeight = previewCanvas.height;
    const scale = Math.min(
        outputCanvas.width / sourceWidth,
        outputCanvas.height / sourceHeight
    );
    const width = sourceWidth * scale;
    const height = sourceHeight * scale;
    const x = (outputCanvas.width - width) / 2;
    const y = (outputCanvas.height - height) / 2;

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, outputCanvas.width, outputCanvas.height);
    context.drawImage(previewCanvas, x, y, width, height);
}

input.addEventListener('change', async () => {
    selectedFile = input.files?.[0] ?? null;
    readyFile = null;
    sendButton.disabled = true;

    if (!selectedFile) {
        return;
    }

    if (selectedFile.type === 'application/pdf') {
        readyFile = selectedFile;
        sendButton.disabled = false;
        setStatus('PDF selected. It will be sent as-is.');
        return;
    }

    if (skipCrop.checked) {
        readyFile = selectedFile;
        sendButton.disabled = false;
        setStatus('Skip crop enabled. Original file will be sent.');
        return;
    }

    setStatus('Processing image...');

    try {
        await drawImage(selectedFile);
        setStatus('Image loaded. Detecting document edges...');
        await detectCorners();
        processButton.disabled = false;
        setStatus('Document detected. Formatting...');
        await processRawImage();
    } catch (error) {
        setStatus(error.message, true);
    }
});

skipCrop.addEventListener('change', () => {
    if (skipCrop.checked && selectedFile) {
        readyFile = selectedFile;
        sendButton.disabled = false;
        setStatus('Skip crop enabled. Original file will be sent.');
    } else if (selectedFile) {
        sendButton.disabled = true;
        setStatus('Auto crop enabled.');
    }
});

processButton.addEventListener('click', async () => {
    processButton.disabled = true;
    setStatus('Formatting document...');

    try {
        await processRawImage();
    } catch (error) {
        setStatus(error.message, true);
    } finally {
        processButton.disabled = false;
    }
});

sendButton.addEventListener('click', async () => {
    if (!readyFile) {
        return;
    }

    sendButton.disabled = true;
    setStatus('Sending document...');

    const form = new FormData();
    form.append('document', readyFile);
    form.append('document_type', readyFile.type === 'application/pdf' ? 'pdf' : 'image');

    try {
        const response = await fetch(uploadUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: form,
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || 'Upload failed.');
        }

        setStatus('Sent successfully. You can close this page.');
    } catch (error) {
        setStatus(error.message, true);
        sendButton.disabled = false;
    }
});
import { jsPDF } from 'jspdf';

