const toggle = document.querySelector('.nav-toggle');
toggle?.addEventListener('click', () => {
    const open = document.querySelector('#main-nav').classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
});
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));
document.querySelectorAll('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));
document.querySelectorAll('[data-back]').forEach(button => button.addEventListener('click', () => window.history.back()));
document.querySelectorAll('canvas[data-chart]').forEach(canvas => {
    if (typeof Chart === 'undefined') return;
    const data = JSON.parse(canvas.dataset.chart);
    new Chart(canvas, {type: 'bar', data: {labels: Object.keys(data), datasets: [{data: Object.values(data), backgroundColor: '#2563eb', borderRadius: 5}]},
        options: {maintainAspectRatio: false, plugins: {legend: {display: false}}, scales: {y: {beginAtZero: true}}}});
});
