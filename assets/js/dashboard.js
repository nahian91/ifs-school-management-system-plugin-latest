document.addEventListener('DOMContentLoaded', function () {
	var clockEl = document.getElementById('educoreLiveClock');
	if (clockEl) {
		setInterval(function () {
			var now = new Date();
			var hours = String(now.getHours()).padStart(2, '0');
			var minutes = String(now.getMinutes()).padStart(2, '0');
			var seconds = String(now.getSeconds()).padStart(2, '0');
			clockEl.textContent = hours + ':' + minutes + ':' + seconds;
		}, 1000);
	}
});