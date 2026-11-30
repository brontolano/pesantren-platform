(function () {
    const organizationInput = document.getElementById('consultation-organization');
    const topicInput = document.getElementById('consultation-topic');
    const detailsInput = document.getElementById('consultation-details');
    const submitButton = document.getElementById('consultation-submit');
    const status = document.getElementById('consultation-status');
    const fallbackLink = document.getElementById('consultation-fallback');

    if (!organizationInput || !topicInput || !detailsInput || !submitButton || !status || !fallbackLink) {
        return;
    }

    let handoffStarted = false;

    submitButton.addEventListener('click', function () {
        if (handoffStarted) {
            return;
        }

        if (!organizationInput.reportValidity()) {
            organizationInput.focus();
            return;
        }

        if (!topicInput.reportValidity()) {
            topicInput.focus();
            return;
        }

        const organization = organizationInput.value.trim();
        const topic = topicInput.value;
        const details = detailsInput.value.trim();
        const message = [
            'Assalamu’alaikum, saya ingin berkonsultasi tentang layanan digital Pesantren.online.',
            '',
            'Nama lembaga: ' + organization,
            'Kebutuhan: ' + topic,
            details ? 'Keterangan: ' + details : '',
        ].filter(Boolean).join('\n');
        const destination = 'https://wa.me/6285572711197?text=' + encodeURIComponent(message);

        handoffStarted = true;
        submitButton.disabled = true;
        fallbackLink.href = destination;
        fallbackLink.hidden = false;
        status.textContent = 'Draf konsultasi disiapkan. Periksa WhatsApp dan tekan Kirim untuk mengirim pesan.';

        try {
            const whatsappWindow = window.open(destination, '_blank');
            if (whatsappWindow) {
                whatsappWindow.opener = null;
            }
        } catch (error) {
            status.textContent = 'Draf siap. Buka tautan WhatsApp di bawah, lalu tekan Kirim untuk mengirim pesan.';
        }
    });
}());
