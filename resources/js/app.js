const recipientField = document.querySelector('[data-recipient-input]');
const recipientCount = document.querySelector('[data-recipient-count]');
const scheduleHint = document.querySelector('[data-schedule-hint]');
const sendMode = document.querySelector('[data-send-mode]');

if (recipientField && recipientCount) {
    const parseRecipients = (rawValue) =>
        rawValue
            .split(/[\n,;]+/)
            .map((entry) => entry.replace(/\D+/g, '').trim())
            .filter(Boolean);

    const renderRecipientState = () => {
        const recipients = parseRecipients(recipientField.value);
        const total = recipients.length;
        const isBulk = total > 1;
        const singleHint =
            recipientField.dataset.singleHint || 'Single-recipient sends can include an optional schedule time.';
        const bulkHint =
            recipientField.dataset.bulkHint ||
            "Bulk sends use Advanta's sendbulk endpoint. Scheduling is documented only for single-recipient sends.";

        recipientCount.textContent =
            total === 0 ? 'No recipients yet' : `${total} recipient${total === 1 ? '' : 's'} ready`;

        if (scheduleHint) {
            scheduleHint.textContent = isBulk ? bulkHint : singleHint;
        }

        if (sendMode) {
            sendMode.textContent = isBulk ? 'Bulk send' : 'Single recipient';
        }
    };

    renderRecipientState();
    recipientField.addEventListener('input', renderRecipientState);
}
