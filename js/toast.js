function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');

    const toast = document.createElement('div');
    toast.className = 'toast ' + type;

    const icons = {
        success: "✔",
        error: "✖",
        info: "ℹ"
    };

    toast.innerHTML = `<span>${icons[type] || ""}</span> ${message}`;

    container.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 3500);
}