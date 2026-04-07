// // ===============================
// // ROOM DETAILS JS (UPDATED)
// // ===============================

// // Get room id from URL
// const params = new URLSearchParams(window.location.search);
// const roomId = params.get("id");

// // Get rooms from localStorage
// const rooms = JSON.parse(localStorage.getItem("rooms")) || [];

// // Find room
// const room = rooms.find(r => String(r.id) === String(roomId));

// // If room not found
// if (!room) {
//   alert("Room not found");
//   window.location.href = "index.html";
// }

// // Fill room details
// document.querySelector(".info h1").textContent = room.name;
// document.querySelector(".location").textContent = "📍 " + room.location;
// document.querySelector(".price").innerHTML = `₹${room.price} <span>/ month</span>`;
// document.querySelector(".desc").textContent = room.description || "No description available";

// // ===============================
// // CONTACT OWNER BUTTON
// // ===============================
// document.getElementById("contactBtn").addEventListener("click", () => {
//   alert(
//     "Owner Details:\n\n" +
//     "📞 Phone: " + (room.phone || "+91-9876543210") + "\n" +
//     "📧 Email: " + (room.email || "owner@roomify.com")
//   );
// });

// // ===============================
// // SAVE ROOM BUTTON
// // ===============================
// document.getElementById("saveBtn").addEventListener("click", () => {
//   let savedRooms = JSON.parse(localStorage.getItem("savedRooms")) || [];

//   const alreadySaved = savedRooms.some(r => r.id == room.id);

//   if (alreadySaved) {
//     alert("Room already saved ❤️");
//     return;
//   }

//   savedRooms.push(room);
//   localStorage.setItem("savedRooms", JSON.stringify(savedRooms));

//   alert("Room saved successfully ✅");
// });
const saveBtn = document.getElementById("saveBtn");

let savedRooms = JSON.parse(localStorage.getItem("savedRooms")) || [];

// Check already saved
const alreadySaved = savedRooms.some(r => String(r.id) === String(room.id));

if (alreadySaved) {
  saveBtn.textContent = "❤️ Saved";
  saveBtn.disabled = true;
}

saveBtn.addEventListener("click", () => {
  savedRooms.push(room);
  localStorage.setItem("savedRooms", JSON.stringify(savedRooms));

  saveBtn.textContent = "❤️ Saved";
  saveBtn.disabled = true;

  alert("Room saved successfully ❤️");
});
// localStorage.setItem("room", JSON.stringify([
//   {
//     id: "1",
//     name: "1 BHK Room for Rent",
//     location: "Delhi, Rohini Sector 11",
//     price: 8000,
//     description: "Spacious 1 BHK room with good ventilation",
//     phone: "+91-9999999999",
//     email: "owner@roomify.com"
//   }
// ]));