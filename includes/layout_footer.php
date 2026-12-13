    </main>
  </div>

  <script>
    (function () {
      const sidebar = document.getElementById('app-sidebar');
      const backdrop = document.getElementById('sidebar-backdrop');
      const openBtn = document.getElementById('sidebar-open');
      const closeBtn = document.getElementById('sidebar-close');

      function setSidebar(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }

      if (openBtn) openBtn.addEventListener('click', () => setSidebar(true));
      if (closeBtn) closeBtn.addEventListener('click', () => setSidebar(false));
      if (backdrop) backdrop.addEventListener('click', () => setSidebar(false));

      // Konfirmasi hapus untuk semua form dengan atribut data-confirm
      document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
          const msg = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
          if (!window.confirm(msg)) {
            event.preventDefault();
          }
        });
      });
    })();
  </script>
</body>
</html>
