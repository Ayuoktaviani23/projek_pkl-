// Fungsi untuk membaca data notifikasi dari HTML dan menyimpannya ke window
document.addEventListener("DOMContentLoaded", () => {
  const container = document.createElement("div");
  container.className = "notification-container";
  document.body.appendChild(container);

  // Ambil data dari elemen HTML
  const notifEl = document.getElementById("notification-data");
  if (notifEl) {
    window.sessionNotification = {
      type: notifEl.getAttribute("data-type"),
      title: notifEl.getAttribute("data-title"),
      message: notifEl.getAttribute("data-message"),
      icon: notifEl.getAttribute("data-icon")
    };
  }

  const notifProfileEl = document.getElementById("notification-profile-data");
  if (notifProfileEl) {
    window.sessionNotificationProfile = {
      type: notifProfileEl.getAttribute("data-type"),
      title: notifProfileEl.getAttribute("data-title"),
      message: notifProfileEl.getAttribute("data-message"),
      icon: notifProfileEl.getAttribute("data-icon"),
      link: notifProfileEl.getAttribute("data-link")
    };
  }

  // Tampilkan notifikasi utama
  if (window.sessionNotification) {
    showNotification(window.sessionNotification);
  }

  // Tampilkan notifikasi profile (dengan delay)
  if (window.sessionNotificationProfile) {
    setTimeout(() => showNotification(window.sessionNotificationProfile), 2000);
  }

  // Fungsi menampilkan notifikasi
  function showNotification(data) {
    const notif = document.createElement("div");
    notif.className = `notification ${data.type}`;
    notif.innerHTML = `
      <i class="${data.icon}"></i>
      <div>
        <strong>${data.title}</strong><br>
        ${data.message}
        ${data.link ? `<br><a href="${data.link}" style="color: #ffc107; text-decoration: underline;">Klik di sini</a>` : ""}
      </div>
    `;

    container.appendChild(notif);

    setTimeout(() => {
      notif.remove();
    }, 5000);
  }
});
