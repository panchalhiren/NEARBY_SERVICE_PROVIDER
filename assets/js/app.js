function quickSearch(service) {
  window.location.href = "search_results.php?service=" + service;
}

function getLocation() {
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(position => {
      const lat = position.coords.latitude;
      const lon = position.coords.longitude;
      window.location.href = 
        `search_results.php?lat=${lat}&lon=${lon}`;
    }, error => {
      console.error('Geolocation error:', error);
      showNotification('Unable to access your location. Please enable location services.', 'error');
    });
  } else {
    console.warn('Geolocation not supported by browser');
    showNotification('Geolocation is not supported by your browser.', 'error');
  }
}

function showNotification(message, type = 'info') {
  const notification = document.createElement('div');
  notification.className = `notification notification-${type}`;
  notification.textContent = message;
  notification.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 20px;
    background: ${type === 'error' ? '#ef4444' : '#38bdf8'};
    color: white;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    z-index: 9999;
    animation: slideIn 0.3s ease;
  `;
  document.body.appendChild(notification);
  setTimeout(() => {
    notification.style.animation = 'slideOut 0.3s ease';
    setTimeout(() => notification.remove(), 300);
  }, 3000);
}
