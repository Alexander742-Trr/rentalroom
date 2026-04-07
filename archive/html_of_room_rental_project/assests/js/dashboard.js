// ===== DASHBOARD STATS CALCULATION =====
document.addEventListener("DOMContentLoaded", () => {
  const rows = document.querySelectorAll(".rooms tbody tr");

  let totalRooms = rows.length;
  let activeRooms = 0;
  let totalViews = 0; // dummy value for now

  rows.forEach(row => {
    const statusCell = row.querySelector("td.active");
    if (statusCell) {
      activeRooms++;
    }
  });

  document.getElementById("totalRooms").innerText = totalRooms;
  document.getElementById("activeRooms").innerText = activeRooms;
  document.getElementById("totalViews").innerText = totalRooms * 120; // fake views
});


// ===== EDIT BUTTON =====
document.addEventListener("click", function (e) {
  if (e.target.classList.contains("edit-btn")) {
    const roomId = e.target.getAttribute("data-id");

    // redirect to edit page
    window.location.href = `edit-room.html?id=${roomId}`;
  }
});


// ===== DELETE BUTTON =====
document.addEventListener("click", function (e) {
  if (e.target.classList.contains("delete-btn")) {
    const roomId = e.target.getAttribute("data-id");
    const row = e.target.closest("tr");

    const confirmDelete = confirm(
      "Are you sure you want to delete this room?"
    );

    if (confirmDelete) {
      row.remove();
      alert(`Room ID ${roomId} deleted successfully`);
    }
  }
});


// ===== ADD ROOM BUTTON =====
const addBtn = document.querySelector(".add-btn");
if (addBtn) {
  addBtn.addEventListener("click", () => {
    window.location.href = "add-room.html";
  });
}
