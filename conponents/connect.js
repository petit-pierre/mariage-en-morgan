if (window.isAuthenticated === true) {
  document.querySelector(".logoutForm").classList.remove("hidden");

  document.querySelector(".plume.sliderEdit").classList.remove("hidden");

  for (let i = 0; i < 14; i++) {
    document.querySelector(".firstEdit" + i).classList.remove("hidden");
  }
}
