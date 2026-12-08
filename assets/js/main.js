/**
 * Public Medicine Stock Search, Category Filter & Pagination
 */

document.addEventListener('DOMContentLoaded', () => {
  // Copy-to-clipboard buttons (e.g., Drug Licence Number)
  document.querySelectorAll('.copy-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const targetSelector = btn.getAttribute('data-copy-target');
      const targetEl = targetSelector ? document.querySelector(targetSelector) : null;
      const text = targetEl ? targetEl.textContent.trim() : '';
      if (!text) return;

      try {
        await navigator.clipboard.writeText(text);
        const label = btn.querySelector('span');
        const icon = btn.querySelector('i');
        if (label) label.textContent = 'Copied!';
        if (icon) icon.className = 'bi bi-check2 me-1';
        setTimeout(() => {
          if (label) label.textContent = 'Copy';
          if (icon) icon.className = 'bi bi-clipboard me-1';
        }, 1800);
      } catch (e) {
        // Clipboard permission unavailable; ignore silently
      }
    });
  });

  // Floating Back to Top button
  const backToTopBtn = document.getElementById('backToTopBtn');
  if (backToTopBtn) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 360) {
        backToTopBtn.classList.add('show');
      } else {
        backToTopBtn.classList.remove('show');
      }
    }, { passive: true });

    backToTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Dynamic Home Hero Info Cards Modal
  const homeInfoModalEl = document.getElementById('homeInfoModal');
  const cardData = window.PHARMACY_CARD_DATA || null;
  if (homeInfoModalEl && cardData && typeof bootstrap !== 'undefined') {
    const homeModal = new bootstrap.Modal(homeInfoModalEl);
    const modalTitle = document.getElementById('homeInfoModalLabel');
    const modalSub = document.getElementById('homeInfoModalSub');
    const modalIcon = document.getElementById('homeInfoModalIcon');
    const modalBody = document.getElementById('homeInfoModalBody');
    const modalFooter = document.getElementById('homeInfoModalFooter');

    function escVal(v) {
      const d = document.createElement('div');
      d.textContent = v ?? '';
      return d.innerHTML;
    }

    function openHomeCard(type) {
      let footerHtml = '<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>';

      if (type === 'address') {
        modalIcon.innerHTML = '<i class="bi bi-geo-alt"></i>';
        modalTitle.textContent = 'Store Location & Address';
        modalSub.textContent = cardData.storeName;
        const addr = cardData.address ? escVal(cardData.address).replace(/\n/g, '<br>') : '<span class="text-muted">Address not updated yet.</span>';
        const mapHref = cardData.mapsUrl
          ? cardData.mapsUrl
          : (cardData.address ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(cardData.address) : '');

        modalBody.innerHTML = `
          <div class="p-3 rounded-3 bg-light border mb-3">
            <div class="small text-muted fw-semibold text-uppercase mb-1">Licensed Premises Address</div>
            <div class="fw-medium text-dark" id="modalCopyAddrText">${addr}</div>
          </div>
          ${cardData.licenceNo ? `
            <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-success-subtle border border-success-subtle">
              <span class="small fw-semibold text-success-emphasis">Drug Licence No.</span>
              <span class="fw-bold text-success-emphasis">${escVal(cardData.licenceNo)}</span>
            </div>` : ''}
        `;
        footerHtml = `
          ${cardData.address ? '<button type="button" class="btn btn-outline-primary btn-sm" id="modalCopyAddrBtn"><i class="bi bi-clipboard me-1"></i>Copy Address</button>' : ''}
          ${mapHref ? `<a href="${escVal(mapHref)}" target="_blank" rel="noopener noreferrer" class="btn btn-medical-primary btn-sm"><i class="bi bi-map me-1"></i>Open Google Maps</a>` : ''}
          ${footerHtml}
        `;
      } else if (type === 'contact') {
        modalIcon.innerHTML = '<i class="bi bi-telephone"></i>';
        modalTitle.textContent = 'Contact Information';
        modalSub.textContent = cardData.storeName;
        const telHref = cardData.phone ? 'tel:' + cardData.phone.replace(/\s+/g, '') : '';
        modalBody.innerHTML = `
          <div class="list-group list-group-flush border rounded-3 overflow-hidden">
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
              <div>
                <div class="small text-muted">Phone / Mobile</div>
                <div class="fw-bold">${cardData.phone ? escVal(cardData.phone) : '<span class="text-muted fw-normal">Not configured</span>'}</div>
              </div>
              ${telHref ? `<a href="${escVal(telHref)}" class="btn btn-medical-primary btn-sm"><i class="bi bi-telephone-outbound me-1"></i>Call Now</a>` : ''}
            </div>
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
              <div>
                <div class="small text-muted">Email Address</div>
                <div class="fw-semibold">${cardData.email ? escVal(cardData.email) : '<span class="text-muted fw-normal">Not configured</span>'}</div>
              </div>
              ${cardData.email ? `<a href="mailto:${escVal(cardData.email)}" class="btn btn-outline-primary btn-sm"><i class="bi bi-envelope me-1"></i>Email</a>` : ''}
            </div>
          </div>
        `;
        if (cardData.phone) {
          footerHtml = `<button type="button" class="btn btn-outline-primary btn-sm" id="modalCopyPhoneBtn"><i class="bi bi-clipboard me-1"></i>Copy Number</button>` + footerHtml;
        }
      } else if (type === 'hours') {
        modalIcon.innerHTML = '<i class="bi bi-clock"></i>';
        modalTitle.textContent = 'Opening Hours & Licence';
        modalSub.textContent = cardData.storeName;
        modalBody.innerHTML = `
          <div class="p-3 rounded-3 bg-light border mb-3">
            <div class="small text-muted fw-semibold text-uppercase mb-1">Store Timings</div>
            <div class="fw-bold text-dark">${cardData.hours ? escVal(cardData.hours) : '<span class="text-muted fw-normal">Not configured</span>'}</div>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <div class="p-3 rounded-3 border bg-white h-100">
                <div class="small text-muted">Licence Holder</div>
                <div class="fw-semibold small mt-1">${cardData.licenceHolder ? escVal(cardData.licenceHolder) : 'Authorised Pharmacist'}</div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-3 border bg-white h-100">
                <div class="small text-muted">Stock Verified</div>
                <div class="fw-semibold small mt-1">${escVal(cardData.lastUpdated)}</div>
              </div>
            </div>
          </div>
        `;
        footerHtml = `<a href="#about" class="btn btn-medical-primary btn-sm" data-bs-dismiss="modal" onclick="document.getElementById('about')?.scrollIntoView({behavior:'smooth'})"><i class="bi bi-file-earmark-text me-1"></i>Full Licence Info</a>` + footerHtml;
      } else if (type === 'stock') {
        modalIcon.innerHTML = '<i class="bi bi-capsule-pill"></i>';
        modalTitle.textContent = 'Live Medicine Stock Summary';
        modalSub.textContent = 'Last updated: ' + cardData.lastUpdated;
        modalBody.innerHTML = `
          <div class="row g-3 text-center mb-3">
            <div class="col-4">
              <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle">
                <div class="fs-4 fw-bold text-success">${Number(cardData.inStock)}</div>
                <div class="small fw-semibold text-success-emphasis">In Stock</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3 bg-warning-subtle border border-warning-subtle">
                <div class="fs-4 fw-bold text-warning-emphasis">${Number(cardData.lowStock)}</div>
                <div class="small fw-semibold text-warning-emphasis">Low Stock</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle">
                <div class="fs-4 fw-bold text-danger">${Number(cardData.outOfStock)}</div>
                <div class="small fw-semibold text-danger-emphasis">Out of Stock</div>
              </div>
            </div>
          </div>
          <p class="small text-muted mb-0 text-center">
            Total <strong>${Number(cardData.totalMedicines)}</strong> medicines listed in the store inventory.
          </p>
        `;
        footerHtml = `<button type="button" class="btn btn-medical-primary btn-sm" id="modalJumpStockBtn"><i class="bi bi-search me-1"></i>Browse Stock Table</button>` + footerHtml;
      }

      modalFooter.innerHTML = footerHtml;
      homeModal.show();

      const copyAddrBtn = document.getElementById('modalCopyAddrBtn');
      if (copyAddrBtn) {
        copyAddrBtn.addEventListener('click', async () => {
          try {
            await navigator.clipboard.writeText(cardData.address);
            copyAddrBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
          } catch (e) {}
        });
      }

      const copyPhoneBtn = document.getElementById('modalCopyPhoneBtn');
      if (copyPhoneBtn) {
        copyPhoneBtn.addEventListener('click', async () => {
          try {
            await navigator.clipboard.writeText(cardData.phone);
            copyPhoneBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
          } catch (e) {}
        });
      }

      const jumpStockBtn = document.getElementById('modalJumpStockBtn');
      if (jumpStockBtn) {
        jumpStockBtn.addEventListener('click', () => {
          homeModal.hide();
          document.getElementById('medicine-stock')?.scrollIntoView({ behavior: 'smooth' });
        });
      }
    }

    document.querySelectorAll('[data-home-card]').forEach(card => {
      card.addEventListener('click', () => openHomeCard(card.getAttribute('data-home-card')));
      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          openHomeCard(card.getAttribute('data-home-card'));
        }
      });
    });
  }

  const searchInput = document.getElementById('stockSearchInput');
  const categorySelect = document.getElementById('stockCategorySelect');
  const resetBtn = document.getElementById('stockResetBtn');
  const tableBody = document.getElementById('stockTableBody');
  const paginationNav = document.getElementById('stockPagination');
  const resultsSummary = document.getElementById('stockResultsSummary');
  const statusPills = document.querySelectorAll('.status-pill');
  const heroSearchForm = document.getElementById('heroQuickSearchForm');
  const heroSearchInput = document.getElementById('heroQuickSearchInput');
  const stockSection = document.getElementById('medicine-stock');

  if (!searchInput || !categorySelect || !tableBody) {
    return;
  }

  let currentPage = 1;
  let currentStatus = '';
  let debounceTimer = null;

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
  }

  function statusBadge(status) {
    if (status === 'In Stock') {
      return '<span class="badge-in-stock"><i class="bi bi-check-circle me-1"></i>In Stock</span>';
    }
    if (status === 'Low Stock') {
      return '<span class="badge-low-stock"><i class="bi bi-exclamation-triangle me-1"></i>Low Stock</span>';
    }
    return '<span class="badge-out-stock"><i class="bi bi-x-circle me-1"></i>Out of Stock</span>';
  }

  function renderTable(data) {
    const rows = data.medicines || [];
    if (rows.length === 0) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="8" class="text-center py-4 text-muted">
            <i class="bi bi-search fs-4 d-block mb-2"></i>
            No medicines found matching your search or filter.
          </td>
        </tr>`;
      resultsSummary.textContent = 'Showing 0 medicines';
      paginationNav.innerHTML = '';
      return;
    }

    const startSerial = (data.page - 1) * data.per_page;
    tableBody.innerHTML = rows.map((med, idx) => {
      const mrpDisplay = med.mrp !== null && med.mrp !== '' && Number(med.mrp) > 0
        ? '₹' + Number(med.mrp).toFixed(2)
        : '<span class="text-muted">N/A</span>';

      return `
        <tr>
          <td class="text-muted">${startSerial + idx + 1}</td>
          <td class="fw-semibold">${escapeHtml(med.medicine_name)}</td>
          <td>${escapeHtml(med.generic_name)}</td>
          <td>${med.brand_name ? escapeHtml(med.brand_name) : '<span class="text-muted">-</span>'}</td>
          <td><span class="badge bg-light text-dark border">${escapeHtml(med.category_name)}</span></td>
          <td class="fw-semibold">${Number(med.available_quantity)}</td>
          <td>${mrpDisplay}</td>
          <td>${statusBadge(med.stock_status)}</td>
        </tr>`;
    }).join('');

    const from = startSerial + 1;
    const to = startSerial + rows.length;
    resultsSummary.textContent = `Showing ${from} to ${to} of ${data.total} medicines`;

    renderPagination(data.page, data.total_pages);
  }

  function renderPagination(page, totalPages) {
    if (totalPages <= 1) {
      paginationNav.innerHTML = '';
      return;
    }

    let html = '<ul class="pagination pagination-sm mb-0 justify-content-center">';
    html += `<li class="page-item ${page <= 1 ? 'disabled' : ''}">
      <button class="page-link" data-page="${page - 1}" type="button" ${page <= 1 ? 'disabled' : ''}>Previous</button>
    </li>`;

    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || Math.abs(i - page) <= 2) {
        html += `<li class="page-item ${i === page ? 'active' : ''}">
          <button class="page-link" data-page="${i}" type="button">${i}</button>
        </li>`;
      } else if (Math.abs(i - page) === 3) {
        html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
      }
    }

    html += `<li class="page-item ${page >= totalPages ? 'disabled' : ''}">
      <button class="page-link" data-page="${page + 1}" type="button" ${page >= totalPages ? 'disabled' : ''}>Next</button>
    </li>`;
    html += '</ul>';
    paginationNav.innerHTML = html;
  }

  // Event delegation so both initial server-rendered and AJAX-rendered pagination work
  if (paginationNav) {
    paginationNav.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-page]');
      if (!btn || btn.disabled || btn.closest('.page-item.disabled')) {
        return;
      }
      const target = parseInt(btn.getAttribute('data-page'), 10);
      if (!Number.isNaN(target) && target >= 1 && target !== currentPage) {
        currentPage = target;
        fetchMedicines();
      }
    });
  }

  async function fetchMedicines() {
    const search = searchInput.value.trim();
    const category = categorySelect.value;
    const params = new URLSearchParams({
      search,
      category,
      status: currentStatus,
      page: String(currentPage),
    });

    tableBody.innerHTML = `
      <tr>
        <td colspan="8" class="text-center py-4 text-muted">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Loading medicine stock...
        </td>
      </tr>`;

    try {
      const response = await fetch('api/medicines.php?' + params.toString());
      const data = await response.json();
      if (data.success) {
        renderTable(data);
      }
    } catch (err) {
      tableBody.innerHTML = `
        <tr>
          <td colspan="8" class="text-center py-4 text-danger">
            Unable to load medicine stock. Please refresh the page.
          </td>
        </tr>`;
    }
  }

  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      currentPage = 1;
      fetchMedicines();
    }, 250);
  });

  categorySelect.addEventListener('change', () => {
    currentPage = 1;
    fetchMedicines();
  });

  statusPills.forEach(pill => {
    pill.addEventListener('click', () => {
      statusPills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      currentStatus = pill.getAttribute('data-status') || '';
      currentPage = 1;
      fetchMedicines();
    });
  });

  if (heroSearchForm && heroSearchInput) {
    heroSearchForm.addEventListener('submit', (e) => {
      e.preventDefault();
      searchInput.value = heroSearchInput.value.trim();
      currentPage = 1;
      fetchMedicines();
      if (stockSection) {
        stockSection.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      searchInput.value = '';
      if (heroSearchInput) heroSearchInput.value = '';
      categorySelect.value = '0';
      currentStatus = '';
      statusPills.forEach(p => p.classList.remove('active'));
      const allPill = document.querySelector('.status-pill[data-status=""]');
      if (allPill) allPill.classList.add('active');
      currentPage = 1;
      fetchMedicines();
    });
  }
});
