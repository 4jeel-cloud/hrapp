// Internet connection status handler
document.addEventListener('DOMContentLoaded', function() {
    const internetError = document.createElement('div');
    internetError.className = 'internet-error';
    internetError.innerHTML = `
        <div class="internet-error-content">
            <i class="fas fa-wifi"></i>
            <span>No internet connection. Please check your network settings.</span>
            <button class="retry-btn" onclick="checkConnection()">Retry</button>
        </div>
    `;
    document.body.appendChild(internetError);

    // Check connection status
    function checkConnection() {
        if (navigator.onLine) {
            internetError.classList.remove('show');
        } else {
            internetError.classList.add('show');
        }
    }

    // Initial check
    checkConnection();

    // Listen for online/offline events
    window.addEventListener('online', checkConnection);
    window.addEventListener('offline', checkConnection);

    // Make checkConnection available globally
    window.checkConnection = checkConnection;
}); 