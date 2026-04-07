console.log("Buyer Home JS Loaded");

// Elements
const roomList = document.getElementById("roomList");
const searchInput = document.getElementById("searchLocation");

// Get rooms from localStorage
let rooms = JSON.parse(localStorage.getItem("rooms")) || [];

// ===============================
// DISPLAY ROOMS
// ===============================
function renderRooms(list) {
  roomList.innerHTML = "";

  if (list.length === 0) {
    roomList.innerHTML = "<p>No rooms available</p>";
    return;
  }

  list.forEach(room => {
    if (room.status !== "Active") return;

    const card = document.createElement("div");
    card.className = "room-card";

    card.innerHTML = `
      <img src="${room.images?.[0] || '../assets/images/default-room.jpg'}">
      <div class="room-info">
        <h3>${room.name}</h3>
        <p>📍 ${room.location}</p>
        <span class="price">₹${room.price} / month</span>
        <button class="view-btn" data-id="${room.id}">
          View Details
        </button>
      </div>
    `;

    roomList.appendChild(card);
  });
}

// ===============================
// SEARCH BY LOCATION
// ===============================
function searchRooms() {
  const keyword = searchInput.value.toLowerCase();

  const filtered = rooms.filter(room =>
    room.location.toLowerCase().includes(keyword)
  );

  renderRooms(filtered);
}

// ===============================
// VIEW DETAILS
// ===============================
roomList.addEventListener("click", function (e) {
  if (e.target.classList.contains("view-btn")) {
    const roomId = e.target.dataset.id;
    window.location.href = `room-details.html?id=${roomId}`;
  }
});

// ===============================
// INIT
// ===============================
renderRooms(rooms);