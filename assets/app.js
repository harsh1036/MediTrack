// MedReminder small helpers
document.addEventListener('DOMContentLoaded', () => {
	// Activate BS tooltips if present
	const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
	tooltipTriggerList.forEach(function (tooltipTriggerEl) {
		if (window.bootstrap && window.bootstrap.Tooltip) new bootstrap.Tooltip(tooltipTriggerEl);
	});

	// Auto-dismiss alerts
	document.querySelectorAll('.alert[data-autoclose]')
		.forEach(el => setTimeout(() => el.remove(), Number(el.getAttribute('data-autoclose')) || 4000));
});


