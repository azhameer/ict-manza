      </main>

      <footer class="app-footer">
        <div class="footer-bottom" style="padding-top:1.25rem;border-top:1px solid var(--border-subtle);">
          <div><?= e($settings['footer_copyright']) ?></div>
          <div class="footer-legal-links">
            <button type="button" data-open-modal="modalTerms">Syarat &amp; Ketentuan</button>
            <button type="button" data-open-modal="modalPrivacy">Kebijakan Privasi</button>
          </div>
        </div>
      </footer>
    </div>
  </div>

  <button type="button" class="scroll-top-btn" id="scrollTopBtn" aria-label="Kembali ke atas">
    <?= ict_icon('chevron-up', 20) ?>
  </button>

  <!-- Lightbox Foto Profil Sidebar -->
  <div class="modal-backdrop avatar-lightbox-backdrop" id="modalSidebarAvatar" role="dialog" aria-modal="true" aria-label="Pratinjau Foto Profil">
    <div class="avatar-lightbox-box">
      <button type="button" class="avatar-lightbox-close" data-close-modal aria-label="Tutup">
        <?= ict_icon('close', 24) ?>
      </button>
      <div class="avatar-lightbox-name"><?= e($currentUser['full_name'] ?? '') ?></div>
      <div class="avatar-lightbox-media">
        <?php if (!empty($currentUser['avatar_url'])): ?>
          <img src="../<?= e(ict_safe_url($currentUser['avatar_url'])) ?>" alt="<?= e($currentUser['full_name'] ?? 'Foto Profil') ?>">
        <?php else: ?>
          <div class="avatar-lightbox-initials"><?= e($currentUser['avatar_initials'] ?: ict_initials($currentUser['full_name'] ?? 'IM')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php require dirname(__DIR__, 2) . '/includes/legal_modals.php'; ?>
  <script src="../assets/js/custom-select.js"></script>
  <script src="../assets/js/app.js"></script>
</body>
</html>
