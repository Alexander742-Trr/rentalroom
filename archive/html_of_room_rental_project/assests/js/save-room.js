const savedRoomsList = document.getElementById("savedRoomsList");

let savedRooms = JSON.parse(localStorage.getItem("savedRooms")) || [];

if (savedRooms.length === 0) {
  savedRoomsList.innerHTML = "<p>No saved rooms yet ❤️</p>";
}

savedRooms.forEach(room => {
  const card = document.createElement("div");
  card.classList.add("room-card");

  card.innerHTML = `
    <h3>${room.name}</h3>
    <p>📍 ${room.location}</p>
    <p><strong>₹${room.price} / month</strong></p>
    <div class="actions">
      <a href="room-details.html?id=${room.id}" class="view-btn">View</a>
      <button class="remove-btn" data-id="${room.id}">Remove</button>
    </div>
  `;

  savedRoomsList.appendChild(card);
});

// Remove saved room
document.addEventListener("click", function (e) {
  if (e.target.classList.contains("remove-btn")) {
    const id = e.target.dataset.id;

    savedRooms = savedRooms.filter(room => String(room.id) !== String(id));
    localStorage.setItem("savedRooms", JSON.stringify(savedRooms));

    location.reload();
  }
});