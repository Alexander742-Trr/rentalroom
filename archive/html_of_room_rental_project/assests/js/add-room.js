const imageInput = document.getElementById("roomImages");
const preview = document.getElementById("imagePreview");

imageInput.addEventListener("change", function () {
  preview.innerHTML = ""; // clear old previews

  Array.from(this.files).forEach(file => {
    if (!file.type.startsWith("image/")) return;

    const reader = new FileReader();
    reader.onload = function (e) {
      const img = document.createElement("img");
      img.src = e.target.result;
      preview.appendChild(img);
    };
    reader.readAsDataURL(file);
  });
});

document.getElementById("addRoomForm").addEventListener("submit", function (e) {
  e.preventDefault();

  const rooms = JSON.parse(localStorage.getItem("rooms")) || [];

  const newRoom = {
    id: Date.now(),
    name: roomName.value,
    location: location.value,
    price: price.value,
    status: status.value
  };

  rooms.push(newRoom);
  localStorage.setItem("rooms", JSON.stringify(rooms));

  alert("Room added successfully");
  window.location.href = "owner-dashboard.html";
});
