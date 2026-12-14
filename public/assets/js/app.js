const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let openHelpPanel = null;
let activeHelpTrigger = null;
let helpPanelCloseTimer = null;
let activeMedicationEditTrigger = null;

const closeMedicationEditor = (restoreFocus = false) => {
  const editor = document.getElementById('medication-editor');
  if (!editor) return;
  editor.hidden = true;
  editor.classList.remove('is-open');
  document.querySelectorAll('[data-medication-edit]').forEach((button) => {
    button.setAttribute('aria-expanded', 'false');
  });
  if (restoreFocus) activeMedicationEditTrigger?.focus({ preventScroll: true });
  activeMedicationEditTrigger = null;
};

const closeHelpPanel = (panel = openHelpPanel, restoreFocus = false) => {
  if (!panel) return;
  window.clearTimeout(helpPanelCloseTimer);
  const trigger = activeHelpTrigger;
  panel.classList.remove('is-open');
  document.querySelectorAll('[data-toggle-help]').forEach((button) => {
    if (button.getAttribute('aria-controls') === panel.id) button.setAttribute('aria-expanded', 'false');
  });
  if (openHelpPanel === panel) {
    openHelpPanel = null;
    activeHelpTrigger = null;
  }
  helpPanelCloseTimer = window.setTimeout(() => {
    panel.hidden = true;
  }, prefersReducedMotion ? 0 : 220);
  if (restoreFocus) trigger?.focus({ preventScroll: true });
};

document.addEventListener('click', (event) => {
  const roleTab = event.target.closest('[data-role-tab]');
  if (roleTab) {
    const toolbar = roleTab.closest('[data-table-filter]');
    const roleFilter = toolbar?.querySelector('[data-filter-role]');
    if (toolbar && roleFilter) {
      toolbar.querySelectorAll('[data-role-tab]').forEach((tab) => {
        tab.setAttribute('aria-pressed', String(tab === roleTab));
      });
      roleFilter.value = roleTab.dataset.roleTab === 'all' ? '' : roleTab.dataset.roleTab;
      roleFilter.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  const activityTab = event.target.closest('[data-activity-filter]');
  if (activityTab) {
    const filterGroup = activityTab.closest('[data-dashboard-activity-filter]');
    const activityCard = filterGroup?.closest('.admin-activity-card');
    if (filterGroup && activityCard) {
      filterGroup.querySelectorAll('[data-activity-filter]').forEach((tab) => {
        tab.setAttribute('aria-pressed', String(tab === activityTab));
      });
      const category = activityTab.dataset.activityFilter;
      const rows = [...activityCard.querySelectorAll('[data-dashboard-activity-row]')];
      let visibleRows = 0;
      rows.forEach((row) => {
        const isVisible = category === 'all' || row.dataset.activityCategory === category;
        row.hidden = !isVisible;
        visibleRows += isVisible ? 1 : 0;
      });
      const emptyState = activityCard.querySelector('[data-dashboard-activity-empty]');
      if (emptyState) emptyState.hidden = visibleRows > 0;
    }
  }

  const medicationEditButton = event.target.closest('[data-medication-edit]');
  if (medicationEditButton) {
    const editor = document.getElementById('medication-editor');
    const form = editor?.querySelector('[data-medication-edit-form]');
    const nameInput = document.getElementById('edit-medication-name');
    const descriptionInput = document.getElementById('edit-medication-description');
    if (editor && form && nameInput instanceof HTMLInputElement && descriptionInput instanceof HTMLTextAreaElement) {
      activeMedicationEditTrigger = medicationEditButton;
      form.action = medicationEditButton.dataset.medicationUrl || '/admin/medications';
      nameInput.value = medicationEditButton.dataset.medicationName || '';
      descriptionInput.value = medicationEditButton.dataset.medicationDescription || '';
      editor.hidden = false;
      editor.classList.add('is-open');
      document.querySelectorAll('[data-medication-edit]').forEach((button) => {
        button.setAttribute('aria-expanded', String(button === medicationEditButton));
      });
      editor.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'nearest' });
      nameInput.focus({ preventScroll: true });
    }
  }

  if (event.target.closest('[data-close-medication-editor]')) {
    closeMedicationEditor(true);
  }

  const helpTrigger = event.target.closest('[data-toggle-help]');
  if (helpTrigger) {
    const panelId = helpTrigger.getAttribute('data-toggle-help');
    const panel = panelId ? document.getElementById(panelId) : null;
    if (panel) {
      if (openHelpPanel === panel) {
        closeHelpPanel(panel);
      } else {
        closeHelpPanel(openHelpPanel);
        window.clearTimeout(helpPanelCloseTimer);
        panel.hidden = false;
        panel.classList.remove('is-open');
        window.requestAnimationFrame(() => panel.classList.add('is-open'));
        helpTrigger.setAttribute('aria-expanded', 'true');
        openHelpPanel = panel;
        activeHelpTrigger = helpTrigger;
      }
    }
  }

  const closeHelpButton = event.target.closest('[data-close-help]');
  if (closeHelpButton) {
    const panel = closeHelpButton.closest('[data-help-panel]');
    closeHelpPanel(panel, true);
  }

  const passwordButton = event.target.closest('[data-password-toggle]');
  if (passwordButton) {
    const inputId = passwordButton.getAttribute('data-password-toggle');
    const input = inputId ? document.getElementById(inputId) : null;
    if (input instanceof HTMLInputElement) {
      const showPassword = input.type === 'password';
      input.type = showPassword ? 'text' : 'password';
      passwordButton.querySelector('use')?.setAttribute('href', showPassword ? '#icon-eye-off' : '#icon-eye');
      passwordButton.classList.toggle('is-visible', showPassword);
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

const navToggle = document.querySelector('[data-mobile-menu-toggle], [data-nav-toggle]');
const controlledNavigationId = navToggle?.getAttribute('aria-controls');
const primaryNavigation = document.getElementById(controlledNavigationId || 'primary-navigation');
const appSidebar = document.querySelector('.app-sidebar');
const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
const sidebarCollapseToggle = document.querySelector('[data-sidebar-toggle]');
const isMobileNavigation = () => window.matchMedia(appSidebar ? '(max-width: 1023.98px)' : '(max-width: 991.98px)').matches;

const setNavigationOpen = (isOpen) => {
  if (!navToggle || !primaryNavigation) return;
  const wasOpen = navToggle.getAttribute('aria-expanded') === 'true';
  navToggle.setAttribute('aria-expanded', String(isOpen));
  navToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
  if (appSidebar) {
    appSidebar.classList.toggle('is-open', isOpen);
    document.body.classList.toggle('sidebar-open', isOpen);
    const hideDrawerFromAccessibilityTree = isMobileNavigation() && !isOpen;
    appSidebar.inert = hideDrawerFromAccessibilityTree;
    if (isMobileNavigation()) appSidebar.setAttribute('aria-hidden', String(hideDrawerFromAccessibilityTree));
    else appSidebar.removeAttribute('aria-hidden');
  } else {
    primaryNavigation.classList.toggle('is-open', isOpen);
    const hideDrawerFromAccessibilityTree = isMobileNavigation() && !isOpen;
    primaryNavigation.inert = hideDrawerFromAccessibilityTree;
    if (isMobileNavigation()) primaryNavigation.setAttribute('aria-hidden', String(hideDrawerFromAccessibilityTree));
    else primaryNavigation.removeAttribute('aria-hidden');
  }
  navToggle.querySelector('use')?.setAttribute('href', isOpen ? '#icon-close' : '#icon-menu');
  if (isOpen && appSidebar && isMobileNavigation()) {
    appSidebar.querySelector('a[href]')?.focus({ preventScroll: true });
  } else if (isOpen && isMobileNavigation()) {
    primaryNavigation.querySelector('a[href]')?.focus({ preventScroll: true });
  } else if (!isOpen && wasOpen && isMobileNavigation()) {
    navToggle.focus({ preventScroll: true });
  }
};

navToggle?.addEventListener('click', () => {
  setNavigationOpen(navToggle.getAttribute('aria-expanded') !== 'true');
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && navToggle?.getAttribute('aria-expanded') === 'true') {
    setNavigationOpen(false);
  }
});

setNavigationOpen(false);
window.addEventListener('resize', () => {
  const wasOpen = navToggle?.getAttribute('aria-expanded') === 'true';
  const focusedHref = document.activeElement instanceof HTMLAnchorElement
    ? document.activeElement.getAttribute('href')
    : null;
  setNavigationOpen(false);
  if (wasOpen && !isMobileNavigation() && primaryNavigation?.id === 'mobile-nav-drawer') {
    const desktopDestination = [...document.querySelectorAll('[data-public-nav] a[href]')]
      .find((link) => link.getAttribute('href') === focusedHref);
    desktopDestination?.focus({ preventScroll: true });
  }
});

primaryNavigation?.addEventListener('click', (event) => {
  if (event.target.closest('a')) setNavigationOpen(false);
});

sidebarBackdrop?.addEventListener('click', () => setNavigationOpen(false));

const publicHeader = document.querySelector('[data-public-header]');
const publicNavigation = document.querySelector('[data-public-nav]');
if (publicHeader && publicNavigation) {
  const sectionLinks = [...publicNavigation.querySelectorAll('a[href^="#"]')];
  const landingSections = sectionLinks
    .map((link) => document.getElementById(link.hash.slice(1)))
    .filter((section) => section instanceof HTMLElement);
  let landingScrollFrame = 0;

  const updateLandingContext = () => {
    landingScrollFrame = 0;
    publicHeader.classList.toggle('is-scrolled', window.scrollY > 16);
    if (landingSections.length === 0) return;

    const activationLine = publicHeader.getBoundingClientRect().height + 96;
    let activeSection = landingSections[0];
    landingSections.forEach((section) => {
      if (section.getBoundingClientRect().top <= activationLine) activeSection = section;
    });
    if (window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 32) {
      activeSection = landingSections[landingSections.length - 1];
    }

    const allSectionLinks = [
      ...sectionLinks,
      ...document.querySelectorAll('[data-public-mobile-nav] a[href^="#"]'),
    ];
    allSectionLinks.forEach((link) => {
      const isActive = link.hash === `#${activeSection.id}`;
      link.classList.toggle('is-active', isActive);
      if (isActive) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  };

  const scheduleLandingContextUpdate = () => {
    if (landingScrollFrame) return;
    landingScrollFrame = window.requestAnimationFrame(updateLandingContext);
  };

  window.addEventListener('scroll', scheduleLandingContextUpdate, { passive: true });
  window.addEventListener('resize', scheduleLandingContextUpdate);
  window.addEventListener('hashchange', scheduleLandingContextUpdate);
  updateLandingContext();
}

const updateSidebarCollapseState = (isCollapsed) => {
  document.body.classList.toggle('sidebar-collapsed', isCollapsed);
  sidebarCollapseToggle?.setAttribute('aria-expanded', String(!isCollapsed));
  sidebarCollapseToggle?.setAttribute('aria-label', isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi');
  try {
    window.localStorage.setItem('medtrack-sidebar-collapsed', String(isCollapsed));
  } catch {
    // The selected layout remains active for this page when storage is unavailable.
  }
};

let savedSidebarState = null;
try {
  savedSidebarState = window.localStorage.getItem('medtrack-sidebar-collapsed');
} catch {
  // The workspace remains usable when storage is unavailable.
}
if (savedSidebarState === 'true') updateSidebarCollapseState(true);
sidebarCollapseToggle?.addEventListener('click', () => {
  updateSidebarCollapseState(!document.body.classList.contains('sidebar-collapsed'));
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && !document.getElementById('medication-editor')?.hidden) {
    closeMedicationEditor(true);
  }

  if (event.key === 'Escape' && openHelpPanel) {
    closeHelpPanel(openHelpPanel, true);
  }

  if (event.key === 'Escape' && navToggle?.getAttribute('aria-expanded') === 'true') {
    setNavigationOpen(false);
    navToggle.focus();
  }

  if (event.key === 'Tab' && appSidebar?.classList.contains('is-open') && isMobileNavigation()) {
    const drawerFocusables = [...appSidebar.querySelectorAll(
      'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])'
    )].filter((element) => !element.hasAttribute('hidden'));
    const firstDrawerItem = drawerFocusables[0];
    const lastDrawerItem = drawerFocusables[drawerFocusables.length - 1];
    if (event.shiftKey && document.activeElement === firstDrawerItem) {
      event.preventDefault();
      lastDrawerItem?.focus();
    } else if (!event.shiftKey && document.activeElement === lastDrawerItem) {
      event.preventDefault();
      firstDrawerItem?.focus();
    }
  }

  if (event.key === 'Tab' && !appSidebar && primaryNavigation?.classList.contains('is-open') && isMobileNavigation()) {
    const publicDrawerFocusables = [...primaryNavigation.querySelectorAll('a[href], button:not([disabled])')]
      .filter((element) => !element.hasAttribute('hidden'));
    const firstDrawerItem = publicDrawerFocusables[0];
    const lastDrawerItem = publicDrawerFocusables[publicDrawerFocusables.length - 1];
    if (event.shiftKey && document.activeElement === firstDrawerItem) {
      event.preventDefault();
      lastDrawerItem?.focus();
    } else if (!event.shiftKey && document.activeElement === lastDrawerItem) {
      event.preventDefault();
      firstDrawerItem?.focus();
    }
  }

  if (event.key !== 'Tab' || !confirmationDialog?.open) return;
  const focusable = [...confirmationDialog.querySelectorAll(
    'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
  )].filter((element) => !element.hasAttribute('hidden'));
  if (focusable.length === 0) return;
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
});

const confirmationDialog = document.querySelector('[data-confirm-dialog]');
const confirmationMessage = confirmationDialog?.querySelector('[id="confirm-dialog-message"]');
let pendingConfirmation = null;

confirmationDialog?.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => {
  const submitter = pendingConfirmation?.submitter;
  pendingConfirmation = null;
  confirmationDialog.close();
  submitter?.focus();
});

confirmationDialog?.querySelector('[data-confirm-accept]')?.addEventListener('click', () => {
  if (!pendingConfirmation) return;
  const { form, submitter } = pendingConfirmation;
  pendingConfirmation = null;
  form.dataset.confirmed = 'true';
  confirmationDialog.close();
  if (submitter instanceof HTMLButtonElement) form.requestSubmit(submitter);
  else form.requestSubmit();
});

confirmationDialog?.addEventListener('close', () => {
  if (!pendingConfirmation) return;
  const submitter = pendingConfirmation.submitter;
  pendingConfirmation = null;
  submitter?.focus();
});

document.addEventListener('submit', (event) => {
  const form = event.target.closest('form[method="post"]');
  if (!form) return;

  if (form.dataset.submitting === 'true') {
    event.preventDefault();
    return;
  }

  const confirmation = form.getAttribute('data-confirm');
  if (confirmation && form.dataset.confirmed !== 'true') {
    event.preventDefault();
    if (!confirmationDialog || typeof confirmationDialog.showModal !== 'function') return;
    if (confirmationMessage) confirmationMessage.textContent = confirmation;
    const destructive = /hapus|nonaktif|cabut|dilewati|batalkan/i.test(confirmation)
      || form.querySelector('input[name="status"]')?.value === 'inactive'
      || event.submitter?.value === 'skipped';
    confirmationDialog.dataset.danger = String(destructive);
    const acceptButton = confirmationDialog.querySelector('[data-confirm-accept]');
    if (acceptButton) {
      acceptButton.classList.toggle('btn-danger', destructive);
      acceptButton.classList.toggle('btn-primary', !destructive);
      acceptButton.textContent = destructive ? 'Ya, lanjutkan' : 'Konfirmasi';
    }
    pendingConfirmation = {
      form,
      submitter: event.submitter instanceof HTMLButtonElement ? event.submitter : null,
    };
    confirmationDialog.showModal();
    return;
  }
  delete form.dataset.confirmed;

  form.dataset.submitting = 'true';
  form.setAttribute('aria-busy', 'true');
  const submitButton = event.submitter instanceof HTMLButtonElement
    ? event.submitter
    : form.querySelector('button[type="submit"]');
  if (submitButton instanceof HTMLButtonElement) {
    submitButton.dataset.originalContent = submitButton.innerHTML;
    submitButton.classList.add('is-submitting');
    submitButton.setAttribute('aria-disabled', 'true');
    submitButton.innerHTML = '<svg class="button-spinner" aria-hidden="true"><use href="#icon-spinner"></use></svg><span>Memproses…</span>';
    form.closest('.schedule-card')?.classList.add('is-confirming');
  }
});

window.addEventListener('pageshow', () => {
  document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
    delete form.dataset.submitting;
    form.removeAttribute('aria-busy');
    const button = form.querySelector('.is-submitting');
    if (button) {
      button.classList.remove('is-submitting');
      button.removeAttribute('aria-disabled');
      if (button.dataset.originalContent) {
        button.innerHTML = button.dataset.originalContent;
        delete button.dataset.originalContent;
      }
    }
  });
});

document.querySelectorAll('[data-page-reload]').forEach((button) => {
  button.addEventListener('click', () => window.location.reload());
});

document.querySelectorAll('[data-print-page]').forEach((button) => {
  button.addEventListener('click', () => window.print());
});

const setRowVisibility = (row, isVisible) => {
  if (isVisible) {
    const wasHidden = row.hidden;
    row.hidden = false;
    row.dataset.filterVisible = 'true';
    row.classList.remove('is-filter-hidden');
    if (wasHidden) {
      row.classList.add('is-filter-match');
      window.setTimeout(() => row.classList.remove('is-filter-match'), 280);
    }
    return;
  }

  row.dataset.filterVisible = 'false';
  row.classList.add('is-filter-hidden');
  window.setTimeout(() => {
    if (row.dataset.filterVisible === 'false') row.hidden = true;
    row.classList.remove('is-filter-hidden');
  }, prefersReducedMotion ? 0 : 150);
};

const setEmptyStateVisibility = (emptyRow, hasMatches) => {
  if (!emptyRow) return;
  emptyRow.hidden = hasMatches;
  emptyRow.classList.toggle('filter-empty-feedback', !hasMatches);
};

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
      setRowVisibility(row, isVisible);
      visibleRows += isVisible ? 1 : 0;
    });
    setEmptyStateVisibility(emptyRow, visibleRows !== 0);
    if (count) count.textContent = `Menampilkan ${visibleRows} dari ${rows.length} data`;
  };

  search?.addEventListener('input', updateRows);
  [roleFilter, statusFilter].forEach((control) => control?.addEventListener('change', updateRows));
  updateRows();
});

document.querySelectorAll('[data-audit-filter]').forEach((toolbar) => {
  const table = document.getElementById(toolbar.getAttribute('data-audit-filter'));
  if (!table) return;

  const search = toolbar.querySelector('[data-audit-search]');
  const fromDate = toolbar.querySelector('[data-audit-from]');
  const toDate = toolbar.querySelector('[data-audit-to]');
  const exportLink = document.querySelector('[data-audit-export]');
  const count = toolbar.querySelector('[data-filter-count]');
  const pageLabel = document.querySelector('[data-audit-page]');
  const previousPage = document.querySelector('[data-audit-prev]');
  const nextPage = document.querySelector('[data-audit-next]');
  const rows = [...table.querySelectorAll('[data-audit-row]')];
  const emptyRow = table.querySelector('[data-filter-empty]');
  const pageSize = 25;
  let currentPage = 1;

  const updateExportLink = () => {
    if (!exportLink) return;
    const parameters = new URLSearchParams();
    if (search?.value.trim()) parameters.set('q', search.value.trim());
    if (fromDate?.value) parameters.set('from', fromDate.value);
    if (toDate?.value) parameters.set('to', toDate.value);
    const queryString = parameters.toString();
    exportLink.href = `/admin/audit-logs.csv${queryString ? `?${queryString}` : ''}`;
  };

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
    rows.forEach((row) => setRowVisibility(row, visibleSet.has(row)));
    setEmptyStateVisibility(emptyRow, matchingRows.length !== 0);
    if (count) count.textContent = `Menampilkan ${visibleSet.size} dari ${matchingRows.length} data`;
    if (pageLabel) pageLabel.textContent = `Halaman ${currentPage} dari ${pageCount}`;
    if (previousPage instanceof HTMLButtonElement) previousPage.disabled = currentPage <= 1;
    if (nextPage instanceof HTMLButtonElement) nextPage.disabled = currentPage >= pageCount;
    updateExportLink();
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
  window.addEventListener('beforeprint', () => {
    const query = search?.value.trim().toLocaleLowerCase('id') ?? '';
    rows.forEach((row) => {
      const rowDate = row.dataset.date ?? '';
      const matchesQuery = row.textContent.toLocaleLowerCase('id').includes(query);
      const matchesFrom = !fromDate?.value || rowDate >= fromDate.value;
      const matchesTo = !toDate?.value || rowDate <= toDate.value;
      row.hidden = !(matchesQuery && matchesFrom && matchesTo);
    });
    if (emptyRow) emptyRow.hidden = true;
  });
  window.addEventListener('afterprint', updateRows);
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
      setRowVisibility(row, isVisible);
      visibleRows += isVisible ? 1 : 0;
    });
    setEmptyStateVisibility(emptyRow, visibleRows !== 0);
    if (count) count.textContent = `Menampilkan ${visibleRows} dari ${rows.length} data`;
  });
});

document.querySelectorAll('[data-avatar-name]').forEach((avatar) => {
  const initials = Array.from(avatar.dataset.avatarName.trim().split(/\s+/))
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => Array.from(part)[0] || '')
    .join('')
    .toLocaleUpperCase('id');
  if (initials) avatar.textContent = initials;
});

const formatCountValue = (value, decimals) => new Intl.NumberFormat('id-ID', {
  minimumFractionDigits: decimals,
  maximumFractionDigits: decimals,
}).format(value);

document.querySelectorAll('.stat-value[data-count-target]').forEach((element, index) => {
  const target = Number(element.dataset.countTarget);
  if (!Number.isFinite(target)) return;
  const decimals = Math.max(0, Math.min(2, Number(element.dataset.countDecimals) || 0));
  const suffix = element.dataset.countSuffix || '';
  element.style.setProperty('--stagger-index', String(index));

  const renderFinal = () => { element.textContent = `${formatCountValue(target, decimals)}${suffix}`; };
  if (prefersReducedMotion || !('requestAnimationFrame' in window)) {
    renderFinal();
    return;
  }

  const startTime = performance.now();
  const duration = 650;
  const tick = (now) => {
    const progress = Math.min(1, (now - startTime) / duration);
    const eased = 1 - ((1 - progress) ** 3);
    element.textContent = `${formatCountValue(target * eased, decimals)}${suffix}`;
    if (progress < 1) window.requestAnimationFrame(tick);
  };
  element.textContent = `${formatCountValue(0, decimals)}${suffix}`;
  window.requestAnimationFrame(tick);
});

const adherenceRings = document.querySelectorAll('[data-adherence-ring]');
const animateAdherenceRing = (ring) => {
  const percentage = Math.max(0, Math.min(100, Number(ring.dataset.adherenceRing) || 0));
  ring.style.setProperty('--ring-offset', String(270 - (270 * percentage / 100)));
  ring.classList.add('is-visible');
};
if (prefersReducedMotion) {
  adherenceRings.forEach(animateAdherenceRing);
} else if ('IntersectionObserver' in window) {
  const ringObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      animateAdherenceRing(entry.target);
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.3 });
  adherenceRings.forEach((ring) => ringObserver.observe(ring));
} else {
  adherenceRings.forEach(animateAdherenceRing);
}

const toastTimers = new WeakMap();
const dismissToast = (toast) => {
  const timer = toastTimers.get(toast);
  if (timer) window.clearTimeout(timer);
  toast.classList.add('is-closing');
  window.setTimeout(() => toast.remove(), 190);
};
document.querySelectorAll('[data-toast]').forEach((toast) => {
  toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismissToast(toast));
  toastTimers.set(toast, window.setTimeout(() => dismissToast(toast), 4500));
});

const themeToggle = document.querySelector('[data-theme-toggle]');
const prefersDarkTheme = window.matchMedia('(prefers-color-scheme: dark)');
let savedTheme = null;

try {
  savedTheme = window.localStorage.getItem('medtrack-theme');
} catch {
  // The interface can still follow the system theme when storage is unavailable.
}

if (savedTheme === 'light' || savedTheme === 'dark') {
  document.documentElement.dataset.theme = savedTheme;
}

const currentTheme = () => document.documentElement.dataset.theme
  || (prefersDarkTheme.matches ? 'dark' : 'light');

const updateThemeToggle = () => {
  if (!themeToggle) return;
  const isDark = currentTheme() === 'dark';
  themeToggle.setAttribute('aria-label', isDark ? 'Gunakan tema terang' : 'Gunakan tema gelap');
  themeToggle.setAttribute('aria-pressed', String(isDark));
};

themeToggle?.addEventListener('click', () => {
  const nextTheme = currentTheme() === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = nextTheme;
  try {
    window.localStorage.setItem('medtrack-theme', nextTheme);
  } catch {
    // The selected theme remains active for this page when storage is unavailable.
  }
  updateThemeToggle();
});

if (typeof prefersDarkTheme.addEventListener === 'function') {
  prefersDarkTheme.addEventListener('change', () => {
    if (!document.documentElement.hasAttribute('data-theme')) updateThemeToggle();
  });
}

updateThemeToggle();

const revealTargets = [...document.querySelectorAll(
  '.page-heading, .stat-grid > *, .content-card, .auth-card, .auth-aside, .hero-copy, .hero-card, .section-heading, .feature-card, .workflow-step, .role-section, .role-card, .cta-band-inner, .empty-state, .site-footer'
)];
if (!prefersReducedMotion && revealTargets.length > 0) {
  revealTargets.forEach((element, index) => {
    element.style.setProperty('--stagger-index', String(index));
    element.classList.add('motion-reveal');
  });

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
