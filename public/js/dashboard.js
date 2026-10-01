/**
 * Dashboard Period Filter & Dynamic AJAX Updates
 */

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initDashboardPeriodFilter() {
    const periodForm = document.getElementById('dashboardPeriodForm');
    const btnApply = document.getElementById('btnFilterApply');
    const monthSelect = document.getElementById('filterMonth');
    const yearSelect = document.getElementById('filterYear');
    const companyInput = document.getElementById('filterCompanyId');

    if (!periodForm || !btnApply || !monthSelect || !yearSelect) return;
    if (periodForm._spaInitialized) return;
    periodForm._spaInitialized = true;

    periodForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const month = monthSelect.value;
        const year = yearSelect.value;
        const companyId = companyInput ? companyInput.value : '';

        const params = new URLSearchParams();
        if (companyId) params.append('company_id', companyId);
        params.append('month', month);
        params.append('year', year);

        const url = `${periodForm.getAttribute('action') || window.location.pathname}?${params.toString()}`;

        // Set button loading state
        const originalBtnText = btnApply.innerHTML;
        btnApply.disabled = true;
        btnApply.classList.add('loading');
        btnApply.textContent = 'Applying...';

        fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (!data.success) return;

            // 1. Update Stat Cards
            const elCompany = document.getElementById('statCompanyCount');
            if (elCompany) elCompany.textContent = data.companyCount;

            const elCustomer = document.getElementById('statCustomerCount');
            if (elCustomer) elCustomer.textContent = data.customerCount;

            const elCustomerPeriod = document.getElementById('statCustomerPeriod');
            if (elCustomerPeriod) elCustomerPeriod.textContent = data.cardPeriodLabel;

            const elQuotation = document.getElementById('statQuotationCount');
            if (elQuotation) elQuotation.textContent = data.quotationCount;

            const elQuotationPeriod = document.getElementById('statQuotationPeriod');
            if (elQuotationPeriod) elQuotationPeriod.textContent = data.cardPeriodLabel;

            const elQuotationGrowth = document.getElementById('statQuotationGrowth');
            if (elQuotationGrowth) {
                const growthVal = data.quotationGrowth;
                elQuotationGrowth.textContent = `${growthVal >= 0 ? '↑' : '↓'} ${Math.abs(growthVal)}%`;
            }

            const elInvoice = document.getElementById('statInvoiceCount');
            if (elInvoice) elInvoice.textContent = data.invoiceCount;

            const elInvoicePeriod = document.getElementById('statInvoicePeriod');
            if (elInvoicePeriod) elInvoicePeriod.textContent = data.cardPeriodLabel;

            const elInvoiceGrowth = document.getElementById('statInvoiceGrowth');
            if (elInvoiceGrowth) {
                const growthVal = data.invoiceGrowth;
                elInvoiceGrowth.textContent = `${growthVal >= 0 ? '↑' : '↓'} ${Math.abs(growthVal)}%`;
            }

            // 2. Update Charts
            if (window.dashboardMonthlyChart) {
                window.dashboardMonthlyChart.data.labels = data.monthlyLabels;
                window.dashboardMonthlyChart.data.datasets[0].data = data.monthlyQuotations;
                window.dashboardMonthlyChart.data.datasets[1].data = data.monthlyInvoices;
                window.dashboardMonthlyChart.update();
            }

            if (window.dashboardInvoiceChart) {
                window.dashboardInvoiceChart.data.datasets[0].data = [
                    data.invoiceStatus.paid,
                    data.invoiceStatus.partial,
                    data.invoiceStatus.unpaid
                ];
                window.dashboardInvoiceChart.update();
            }

            // 3. Update Invoice Status Legends
            const elPaid = document.getElementById('legendPaid');
            if (elPaid) elPaid.textContent = data.invoiceStatus.paid;

            const elPartial = document.getElementById('legendPartial');
            if (elPartial) elPartial.textContent = data.invoiceStatus.partial;

            const elUnpaid = document.getElementById('legendUnpaid');
            if (elUnpaid) elUnpaid.textContent = data.invoiceStatus.unpaid;

            // 4. Update Recent Quotations Table
            const quotationsBody = document.getElementById('recentQuotationsBody');
            if (quotationsBody) {
                if (!data.recentQuotations || data.recentQuotations.length === 0) {
                    quotationsBody.innerHTML = '<tr><td colspan="6" class="empty">No quotations found</td></tr>';
                } else {
                    quotationsBody.innerHTML = data.recentQuotations.map(q => `
                        <tr>
                            <td>${escapeHtml(q.quotation_number)}</td>
                            <td>${escapeHtml(q.business_name)}</td>
                            <td>${escapeHtml(q.date)}</td>
                            <td>${escapeHtml(q.expiry_date)}</td>
                            <td>Rs. ${escapeHtml(q.grand_total)}</td>
                            <td>
                                <span class="status ${escapeHtml(q.status_class)}">
                                    ${escapeHtml(q.status)}
                                </span>
                            </td>
                        </tr>
                    `).join('');
                }
            }

            // 5. Update Recent Invoices Table
            const invoicesBody = document.getElementById('recentInvoicesBody');
            if (invoicesBody) {
                if (!data.recentInvoices || data.recentInvoices.length === 0) {
                    invoicesBody.innerHTML = '<tr><td colspan="5" class="empty">No invoices found</td></tr>';
                } else {
                    invoicesBody.innerHTML = data.recentInvoices.map(inv => `
                        <tr>
                            <td>${escapeHtml(inv.invoice_number)}</td>
                            <td>${escapeHtml(inv.business_name)}</td>
                            <td>${escapeHtml(inv.date)}</td>
                            <td>Rs. ${escapeHtml(inv.grand_total)}</td>
                            <td>
                                <span class="status ${escapeHtml(inv.status_class)}">
                                    ${escapeHtml(inv.status)}
                                </span>
                            </td>
                        </tr>
                    `).join('');
                }
            }

            // 6. Update Bottom Stats
            const elOutstandingAmt = document.getElementById('statOutstandingAmount');
            if (elOutstandingAmt) elOutstandingAmt.textContent = 'Rs. ' + data.outstandingAmount;

            const elOutstandingCount = document.getElementById('statOutstandingCount');
            if (elOutstandingCount) elOutstandingCount.textContent = data.outstandingCount + ' Invoices';

            const elOverdueCount = document.getElementById('statOverdueCount');
            if (elOverdueCount) elOverdueCount.textContent = data.overdueCount;

            const elOverdueAmt = document.getElementById('statOverdueAmount');
            if (elOverdueAmt) elOverdueAmt.textContent = 'Rs. ' + data.overdueAmount;

            const elPaymentsAmt = document.getElementById('statPaymentsAmount');
            if (elPaymentsAmt) elPaymentsAmt.textContent = 'Rs. ' + data.payments;

            const elPaymentsPeriod = document.getElementById('statPaymentsPeriod');
            if (elPaymentsPeriod) elPaymentsPeriod.textContent = data.cardPeriodLabel;

            // Re-render Lucide icons if any
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Update browser URL without reload
            const newUrl = new URL(window.location);
            newUrl.searchParams.set('month', month);
            newUrl.searchParams.set('year', year);
            if (companyId) newUrl.searchParams.set('company_id', companyId);
            window.history.replaceState({}, '', newUrl);
        })
        .catch(err => {
            console.error('Failed to load dashboard data:', err);
            // Fallback to standard form submission if AJAX fails
            periodForm.submit();
        })
        .finally(() => {
            btnApply.disabled = false;
            btnApply.classList.remove('loading');
            btnApply.innerHTML = originalBtnText;
        });
    });
}

window.initDashboardPeriodFilter = initDashboardPeriodFilter;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardPeriodFilter);
} else {
    initDashboardPeriodFilter();
}
