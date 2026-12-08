"use strict";

document.addEventListener("DOMContentLoaded", function () {
  // 1. Tutup pesan alert / flash notification
  document.querySelectorAll("[data-dismiss]").forEach(function (button) {
    button.addEventListener("click", function () {
      var target = button.closest(".alert");
      if (target) {
        target.remove();
      }
    });
  });

  // 2. Toggle navigasi mobile (hamburger menu)
  var navToggle = document.querySelector("[data-nav-toggle]");
  var nav = document.querySelector("[data-nav]");
  if (navToggle && nav) {
    navToggle.addEventListener("click", function () {
      var open = nav.classList.toggle("is-open");
      navToggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }

  // 3. Countdown batas pendaftaran kegiatan
  document.querySelectorAll("[data-countdown]").forEach(function (node) {
    var deadline = new Date(node.getAttribute("data-countdown"));
    if (Number.isNaN(deadline.getTime())) {
      return;
    }

    var render = function () {
      var seconds = Math.max(0, Math.floor((deadline.getTime() - Date.now()) / 1000));
      if (seconds === 0) {
        node.textContent = "Pendaftaran ditutup";
        return;
      }
      var days = Math.floor(seconds / 86400);
      var hours = Math.floor((seconds % 86400) / 3600);
      var minutes = Math.floor((seconds % 3600) / 60);
      node.textContent = days + " hari " + hours + " jam " + minutes + " menit";
    };

    render();
    window.setInterval(render, 60000);
  });

  // 4. Efek glow saat kartu kegiatan dipilih (klik & touchscreen) tanpa memblokir link detail
  var cards = document.querySelectorAll(".glass-card, .event-card");
  cards.forEach(function (card) {
    var activateCard = function () {
      cards.forEach(function (c) {
        c.classList.remove("is-selected");
      });
      card.classList.add("is-selected");
    };

    card.addEventListener("pointerdown", activateCard, { passive: true });
    card.addEventListener("focusin", activateCard);
  });

  // 5. Tombol ikon mata tampil/sembunyikan password pada seluruh form
  document.querySelectorAll("[data-password-toggle]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var targetId = btn.getAttribute("data-password-toggle");
      var wrap = btn.closest(".password-field-wrap");
      var input = targetId ? document.getElementById(targetId) : (wrap ? wrap.querySelector("input") : null);
      if (!input) {
        return;
      }

      var isHidden = input.type === "password";
      input.type = isHidden ? "text" : "password";
      btn.setAttribute("aria-pressed", isHidden ? "true" : "false");
      btn.setAttribute("aria-label", isHidden ? "Sembunyikan password" : "Tampilkan password");

      var eyeOpen = btn.querySelector("[data-eye-open]");
      var eyeClosed = btn.querySelector("[data-eye-closed]");
      if (eyeOpen && eyeClosed) {
        eyeOpen.style.display = isHidden ? "none" : "block";
        eyeClosed.style.display = isHidden ? "block" : "none";
      }
    });
  });
});