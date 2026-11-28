document.getElementById('order_id')?.addEventListener('change', function () {
  const orderId = this.value;
  const infoBox = document.getElementById('customer-info');
  if (!infoBox) return;

  if (!orderId) {
    infoBox.innerHTML = '<em>Select an order above to preview patient delivery details.</em>';
    return;
  }

  fetch('get_customer_by_order.php?order_id=' + encodeURIComponent(orderId))
    .then(response => response.json())
    .then(data => {
      if (data.error) {
        infoBox.textContent = data.error;
      } else {
        infoBox.innerHTML =
          '<strong>Patient:</strong> ' + escapeHtml(data.name) + '<br>' +
          '<strong>Email:</strong> ' + escapeHtml(data.email) + '<br>' +
          '<strong>Phone:</strong> ' + escapeHtml(data.phone) + '<br>' +
          '<strong>Address:</strong> ' + escapeHtml([data.house_name, data.street, data.city, data.district, data.pincode].filter(Boolean).join(', '));
      }
    })
    .catch(() => {
      infoBox.textContent = 'Failed to load customer details.';
    });
});

function escapeHtml(val) {
  const div = document.createElement('div');
  div.textContent = val ?? '';
  return div.innerHTML;
}
