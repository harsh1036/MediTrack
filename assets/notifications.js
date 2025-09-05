// Request browser notification permission
async function requestNotificationPermission() {
	if (!('Notification' in window)) {
		return false;
	}
	if (Notification.permission === 'granted') return true;
	if (Notification.permission !== 'denied') {
		const p = await Notification.requestPermission();
		return p === 'granted';
	}
	return false;
}

// Fire a simple medication reminder
async function notifyMedication(title, body) {
	const granted = await requestNotificationPermission();
	if (!granted) return;
	const n = new Notification(title || 'MediTrack Reminder', { body: body || '' });
	setTimeout(() => n.close(), 10000);
}

// Example: notify from buttons having data-notify attributes
document.addEventListener('click', function(e) {
	const el = e.target.closest('[data-notify]');
	if (!el) return;
	notifyMedication('Reminder', el.getAttribute('data-notify'));
});


