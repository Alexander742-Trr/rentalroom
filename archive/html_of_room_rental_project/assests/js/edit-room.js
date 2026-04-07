document.addEventListener("DOMContentLoaded", function () {

  // ===== GET ROOM ID FROM URL =====
  const params = new URLSearchParams(window.location.search);
  const roomId = params.get("id");

  // ===== GET FORM ELEMENTS =====
  const roomNameInput = document.getElementById("roomName");
  const locationInput = document.getElementById("location");
  const priceInput = document.getElementById("price");
  const statusSelect = document.getElementById("status");
  const form = document.getElementById("editRoomForm");

  // ===== GET ROOMS FROM LOCALSTORAGE =====
  let rooms = JSON.parse(localStorage.getItem("rooms")) || [];

  // ===== FIND ROOM =====
  const room = rooms.find(r => r.id == roomId);

  if (!room) {
    alert("Room not found");
    window.location.href = "owner-dashboard.html";
    return;
  }

  // ===== PREFILL FORM =====
  roomNameInput.value = room.name;
  locationInput.value = room.location;
  priceInput.value = room.price;
  statusSelect.value = room.status;

  // ===== UPDATE ROOM =====
  form.addEventListener("submit", function (e) {
    e.preventDefault();

    room.name = roomNameInput.value;
    room.location = locationInput.value;
    room.price = priceInput.value;
    room.status = statusSelect.value;

    localStorage.setItem("rooms", JSON.stringify(rooms));

    alert("Room updated successfully");
    window.location.href = "owner-dashboard.html";
  });

});
