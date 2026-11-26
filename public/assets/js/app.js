document.addEventListener('click', (event) => {
  const passwordButton = event.target.closest('[data-password-toggle]');
  if (passwordButton) {
    const inputId = passwordButton.getAttribute('data-password-toggle');
    const input = inputId ? document.getElementById(inputId) : null;
    if (input instanceof HTMLInputElement) {
      const showPassword = input.type === 'password';
      input.type = showPassword ? 'text' : 'password';
      passwordButton.textContent = showPassword ? 'Sembunyikan' : 'Lihat';
      passwordButton.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
      passwordButton.setAttribute('aria-pressed', String(showPassword));
    }
  }

  const addTimeButton = event.target.closest('[data-add-time]');
  if (addTimeButton) {
    const container = document.querySelector('[data-time-list]');
    if (!container) return;
    const maximumInputs = Number(container.getAttribute('data-max-time-inputs')) || 12;
    if (container.querySelectorAll('input[name="times[]"]').length >= maximumInputs) {
      addTimeButton.disabled = true;
      addTimeButton.textContent = 'Batas waktu tercapai';
      return;
    }

    const row = document.createElement('div');
    row.className = 'input-group mb-2';
    const label = document.createElement('label');
    label.className = 'input-group-text';
    label.textContent = 'Waktu tambahan';
    const input = document.createElement('input');
    input.className = 'form-control';
    input.type = 'time';
    input.name = 'times[]';
    input.required = true;
    input.setAttribute('aria-label', 'Waktu konsumsi tambahan');
    const remove = document.createElement('button');
    remove.className = 'btn btn-outline-secondary';
    remove.type = 'button';
    remove.textContent = 'Hapus';
    remove.setAttribute('data-remove-time', 'true');
    row.append(label, input, remove);
    container.append(row);
    input.focus();
  }

  const removeTimeButton = event.target.closest('[data-remove-time]');
  if (removeTimeButton) {
    removeTimeButton.closest('.input-group')?.remove();
  }
});

document.addEventListener('change', (event) => {
  const roleSelect = event.target.closest('[data-role-select]');
  if (!roleSelect) return;

  const selectedRole = roleSelect.value;
  document.querySelectorAll('[data-role-fields]').forEach((section) => {
    const isVisible = section.getAttribute('data-role-fields') === selectedRole;
    section.hidden = !isVisible;
    section.querySelectorAll('input, select').forEach((field) => {
      field.disabled = !isVisible;
    });
  });
});

document.querySelectorAll('[data-role-select]').forEach((select) => {
  select.dispatchEvent(new Event('change', { bubbles: true }));
});

const navToggle = document.querySelector('[data-nav-toggle]');
const primaryNavigation = document.getElementById('primary-navigation');

const setNavigationOpen = (isOpen) => {
  if (!navToggle || !primaryNavigation) return;
  navToggle.setAttribute('aria-expanded', String(isOpen));
  navToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
  primaryNavigation.classList.toggle('is-open', isOpen);
};

navToggle?.addEventListener('click', () => {
  setNavigationOpen(navToggle.getAttribute('aria-expanded') !== 'true');
});

primaryNavigation?.addEventListener('click', (event) => {
  if (event.target.closest('a')) setNavigationOpen(false);
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && navToggle?.getAttribute('aria-expanded') === 'true') {
    setNavigationOpen(false);
    navToggle.focus();
  }
});

document.addEventListener('submit', (event) => {
  const form = event.target.closest('form[method="post"]');
  if (!form) return;

  if (form.dataset.submitting === 'true') {
    event.preventDefault();
    return;
  }

  const confirmation = form.getAttribute('data-confirm');
  if (confirmation && !window.confirm(confirmation)) {
    event.preventDefault();
    return;
  }

  form.dataset.submitting = 'true';
  form.setAttribute('aria-busy', 'true');
  const submitButton = event.submitter instanceof HTMLButtonElement
    ? event.submitter
    : form.querySelector('button[type="submit"]');
  if (submitButton instanceof HTMLButtonElement) {
    submitButton.classList.add('is-submitting');
    submitButton.textContent = 'Memproses…';
  }
});

document.querySelectorAll('[data-table-filter]').forEach((toolbar) => {
  const table = document.getElementById(toolbar.getAttribute('data-table-filter'));
  if (!table) return;

  const search = toolbar.querySelector('[data-filter-search]');
  const roleFilter = toolbar.querySelector('[data-filter-role]');
  const statusFilter = toolbar.querySelector('[data-filter-status]');
  const count = toolbar.querySelector('[data-filter-count]');
  const rows = [...table.querySelectorAll('[data-filter-row]')];
  const emptyRow = table.querySelector('[data-filter-empty]');

  const updateRows = () => {
    const query = search?.value.trim().toLocaleLowerCase('id') ?? '';
    let visibleRows = 0;
    rows.forEach((row) => {
      const matchesQuery = row.textContent.toLocaleLowerCase('id').includes(query);
      const matchesRole = !roleFilter?.value || row.dataset.role === roleFilter.value;
      const matchesStatus = !statusFilter?.value || row.dataset.status === statusFilter.value;
      const isVisible = matchesQuery && matchesRole && matchesStatus;
      row.hidden = !isVisible;
      visibleRows += isVisible ? 1 : 0;
    });
    if (emptyRow) emptyRow.hidden = visibleRows !== 0;
    if (count) count.textContent = `${visibleRows} pengguna ditampilkan`;
  };

  [search, roleFilter, statusFilter].forEach((control) => control?.addEventListener('input', updateRows));
  [roleFilter, statusFilter].forEach((control) => control?.addEventListener('change', updateRows));
  updateRows();
});

document.querySelectorAll('[data-audit-filter]').forEach((toolbar) => {
  const table = document.getElementById(toolbar.getAttribute('data-audit-filter'));
  if (!table) return;

  const search = toolbar.querySelector('[data-audit-search]');
  const fromDate = toolbar.querySelector('[data-audit-from]');
  const toDate = toolbar.querySelector('[data-audit-to]');
  const count = toolbar.querySelector('[data-filter-count]');
  const pageLabel = document.querySelector('[data-audit-page]');
  const previousPage = document.querySelector('[data-audit-prev]');
  const nextPage = document.querySelector('[data-audit-next]');
  const rows = [...table.querySelectorAll('[data-audit-row]')];
  const emptyRow = table.querySelector('[data-filter-empty]');
  const pageSize = 25;
  let currentPage = 1;

  const updateRows = () => {
    const query = search?.value.trim().toLocaleLowerCase('id') ?? '';
    const matchingRows = rows.filter((row) => {
      const rowDate = row.dataset.date ?? '';
      const matchesQuery = row.textContent.toLocaleLowerCase('id').includes(query);
      const matchesFrom = !fromDate?.value || rowDate >= fromDate.value;
      const matchesTo = !toDate?.value || rowDate <= toDate.value;
      return matchesQuery && matchesFrom && matchesTo;
    });
    const pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
    currentPage = Math.min(currentPage, pageCount);
    const firstVisibleIndex = (currentPage - 1) * pageSize;
    const visibleSet = new Set(matchingRows.slice(firstVisibleIndex, firstVisibleIndex + pageSize));
    rows.forEach((row) => { row.hidden = !visibleSet.has(row); });
    if (emptyRow) emptyRow.hidden = matchingRows.length !== 0;
    if (count) count.textContent = `${matchingRows.length} aktivitas cocok dengan filter`;
    if (pageLabel) pageLabel.textContent = `Halaman ${currentPage} dari ${pageCount}`;
    if (previousPage instanceof HTMLButtonElement) previousPage.disabled = currentPage <= 1;
    if (nextPage instanceof HTMLButtonElement) nextPage.disabled = currentPage >= pageCount;
  };

  [search, fromDate, toDate].forEach((control) => control?.addEventListener('input', () => {
    currentPage = 1;
    updateRows();
  }));
  previousPage?.addEventListener('click', () => {
    currentPage = Math.max(1, currentPage - 1);
    updateRows();
  });
  nextPage?.addEventListener('click', () => {
    currentPage += 1;
    updateRows();
  });
  updateRows();
});

document.querySelectorAll('[data-list-filter]').forEach((input) => {
  const table = document.getElementById(input.getAttribute('data-list-filter'));
  if (!table) return;
  const rows = [...table.querySelectorAll('[data-filter-row]')];
  const emptyRow = table.querySelector('[data-filter-empty]');
  const count = document.querySelector(input.getAttribute('data-count-target'));

  input.addEventListener('input', () => {
    const query = input.value.trim().toLocaleLowerCase('id');
    let visibleRows = 0;
    rows.forEach((row) => {
      const isVisible = row.textContent.toLocaleLowerCase('id').includes(query);
      row.hidden = !isVisible;
      visibleRows += isVisible ? 1 : 0;
    });
    if (emptyRow) emptyRow.hidden = visibleRows !== 0;
    if (count) count.textContent = `${visibleRows} pasien ditampilkan`;
  });
});

const revealTargets = document.querySelectorAll(
  '.page-heading, .stat-grid > *, .content-card, .auth-card, .hero-copy, .hero-card, .feature-card, .role-section, .role-card, .empty-state'
);
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion && revealTargets.length > 0) {
  revealTargets.forEach((element) => element.classList.add('motion-reveal'));

  if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0, rootMargin: '0px 0px -24px 0px' });

    revealTargets.forEach((element) => revealObserver.observe(element));
  } else {
    revealTargets.forEach((element) => element.classList.add('is-visible'));
  }
}
