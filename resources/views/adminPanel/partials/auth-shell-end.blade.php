        </div>
      </section>
    </main>
    <script>
      // পাসওয়ার্ড দেখা/লুকানো
      document.querySelectorAll('[data-bm-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var input = document.getElementById(btn.getAttribute('data-bm-toggle-password'));
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          btn.setAttribute('aria-pressed', show ? 'true' : 'false');
          btn.setAttribute('aria-label', show ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখুন');
          btn.querySelector('i').className = show ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
        });
      });
    </script>
    @stack('authScripts')
  </body>
</html>
