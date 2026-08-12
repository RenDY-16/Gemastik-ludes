</main>

<footer class="footer-bumdes mt-auto py-4">
  <div class="container text-center text-md-start">
    <div class="row gy-3">
      <div class="col-md-4">
        <h6 class="fw-bold"><i class="fa-solid fa-leaf"></i> BUMDes Berkah</h6>
        <p class="small mb-0">Sistem Informasi Pemasaran Produk Lokal Berbasis Website<br>
        Desa Moncongloe Lappara</p>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold">Lokasi</h6>
        <p class="small mb-0"><i class="fa-solid fa-location-dot"></i> Kawasan Kuliner Savana Lappara (Savala),<br>
        Desa Moncongloe Lappara, Sulawesi Selatan</p>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold">Kontak</h6>
        <p class="small mb-0"><i class="fa-solid fa-phone"></i> 0812-3450-0001<br>
        <i class="fa-solid fa-envelope"></i> admin@bumdesberkah.id</p>
      </div>
    </div>
    <hr class="border-light opacity-25">
    <p class="small text-center mb-0">&copy; <?= date('Y') ?> BUMDes Berkah - Desa Moncongloe Lappara. Dikembangkan sebagai bagian dari Tugas Akhir/Skripsi.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
  // Convert any select.form-select to a 100% theme-customized dropdown
  document.querySelectorAll("select.form-select").forEach(function(select) {
    if (select.dataset.customEnhanced) return;
    select.dataset.customEnhanced = "true";

    const wrapper = document.createElement("div");
    wrapper.className = "custom-select-wrapper position-relative d-inline-block w-100";

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = (select.className || "form-select") + " custom-select-trigger d-flex align-items-center justify-content-between text-start w-100";

    const label = document.createElement("span");
    label.className = "text-truncate me-2";

    const icon = document.createElement("i");
    icon.className = "fa-solid fa-chevron-down small text-muted ms-auto";

    btn.appendChild(label);
    btn.appendChild(icon);

    const menu = document.createElement("ul");
    menu.className = "dropdown-menu shadow-lg border-0 w-100 p-1 mt-1 rounded-3";
    menu.style.maxHeight = "240px";
    menu.style.overflowY = "auto";
    menu.style.zIndex = "1055";

    const syncState = function() {
      const idx = select.selectedIndex >= 0 ? select.selectedIndex : 0;
      const opt = select.options[idx];
      label.textContent = opt ? opt.textContent : "";
      
      menu.querySelectorAll(".dropdown-item").forEach(function(item, i) {
        if (i === idx) {
          item.classList.add("active");
        } else {
          item.classList.remove("active");
        }
      });
    };

    Array.from(select.options).forEach(function(opt, index) {
      const li = document.createElement("li");
      const a = document.createElement("a");
      a.className = "dropdown-item rounded-2 py-2 px-3 small";
      a.href = "#";
      a.textContent = opt.textContent;

      a.addEventListener("click", function(e) {
        e.preventDefault();
        select.selectedIndex = index;
        select.dispatchEvent(new Event("change", { bubbles: true }));
        syncState();
        menu.classList.remove("show");
      });

      li.appendChild(a);
      menu.appendChild(li);
    });

    syncState();

    btn.addEventListener("click", function(e) {
      e.preventDefault();
      e.stopPropagation();
      document.querySelectorAll(".custom-select-wrapper .dropdown-menu.show").forEach(function(m) {
        if (m !== menu) m.classList.remove("show");
      });
      menu.classList.toggle("show");
    });

    document.addEventListener("click", function(e) {
      if (!wrapper.contains(e.target)) {
        menu.classList.remove("show");
      }
    });

    select.style.display = "none";
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
    wrapper.appendChild(btn);
    wrapper.appendChild(menu);
  });
});
</script>
</body>
</html>
