document.addEventListener('DOMContentLoaded', () => {
  if (typeof salesData === 'undefined' || !salesData || salesData.length === 0) return;

  const medicineTotals = {};
  salesData.forEach(item => {
    const name = item.medicine_name;
    const qty = parseInt(item.total_qty, 10);
    medicineTotals[name] = (medicineTotals[name] || 0) + qty;
  });

  const canvas = document.getElementById('salesChart');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: Object.keys(medicineTotals),
      datasets: [{
        label: 'Quantity Sold',
        data: Object.values(medicineTotals),
        backgroundColor: 'rgba(70, 116, 160, 0.72)',
        borderColor: '#335f8a',
        borderWidth: 1,
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          labels: {
            color: '#334155',
            font: { family: 'Inter, sans-serif', size: 13 }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(15, 23, 42, 0.06)' },
          ticks: { color: '#64748b' }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#475569' }
        }
      }
    }
  });
});
