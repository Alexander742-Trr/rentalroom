const imageInput = document.getElementById("roomImages");
const preview = document.getElementById("imagePreview");

if (imageInput && preview) {
  imageInput.addEventListener("change", function () {
    preview.innerHTML = "";

    Array.from(this.files).forEach((file) => {
      if (!file.type.startsWith("image/")) return;

      const reader = new FileReader();
      reader.onload = function (e) {
        const img = document.createElement("img");
        img.src = e.target.result;
        img.alt = "preview";
        preview.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  });
}
