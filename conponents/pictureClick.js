document
  .querySelectorAll(".photoVoiture, .firstPic, .photoVoiture2")
  .forEach((photo) => {
    photo.addEventListener("click", (event) => {
      document.querySelector(".body").classList.add("grey");
      document.querySelector(".modale").classList.remove("hidden");
      document.querySelector(".photoModal").src = event.currentTarget.src;
      document.querySelector(".photoModal").alt = event.currentTarget.alt;
    });
  });

document.querySelector(".cross").addEventListener("click", () => {
  document.querySelector(".body").classList.remove("grey");
  document.querySelector(".modale").classList.add("hidden");
});
