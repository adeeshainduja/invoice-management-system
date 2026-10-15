@php
    $user = auth()->user();
    $isSettingsActive = request()->routeIs('companies.*')
        || request()->routeIs('templates.*')
        || request()->routeIs('activity-logs.*')
        || request()->routeIs('users.*')
        || request()->routeIs('settings.*');
@endphp

<aside class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="logo" title="Dashboard">
            <i data-lucide="file-text"></i>
            <div>
                <strong>Quotation & Invoice</strong>
                <small>Management System</small>
            </div>
        </a>

        <button type="button" class="sidebar-close-btn" id="sidebarClose" aria-label="Close sidebar">
            <i data-lucide="x"></i>
        </button>
    </div>

    <div class="sidebar-menu">
        <nav>
            {{-- 1. INVOICES --}}
            @if($user->hasPermission('invoices.view'))
                <a
                    href="{{ route('invoices.index') }}"
                    class="{{ request()->routeIs('invoices.*') ? 'active' : '' }}"
                >
                    <i data-lucide="receipt-text"></i>
                    Invoice
                </a>
            @endif

            {{-- 2. QUOTATIONS --}}
            @if($user->hasPermission('quotations.view'))
                <a
                    href="{{ route('quotations.index') }}"
                    class="{{ request()->routeIs('quotations.*') ? 'active' : '' }}"
                >
                    <i data-lucide="file-text"></i>
                    Quotations
                </a>
            @endif

            {{-- 3. PAYMENTS --}}
            @if($user->hasPermission('payments.view'))
                <a
                    href="{{ route('payments.index') }}"
                    class="{{ request()->routeIs('payments.*') ? 'active' : '' }}"
                >
                    <i data-lucide="credit-card"></i>
                    Payment
                </a>
            @endif

            {{-- INCOMES --}}
            @if($user->hasPermission('incomes.view'))
                <a
                    href="{{ route('incomes.index') }}"
                    class="{{ request()->routeIs('incomes.*') ? 'active' : '' }}"
                >
                    <i data-lucide="trending-up"></i>
                    Income
                </a>
            @endif

            {{-- EXPENSES --}}
            @if($user->hasPermission('expenses.view'))
                <a
                    href="{{ route('expenses.index') }}"
                    class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}"
                >
                    <i data-lucide="trending-down"></i>
                    Expenses
                </a>
            @endif

            {{-- FINANCIAL STATEMENT --}}
            @if($user->hasPermission('incomes.view') || $user->hasPermission('expenses.view') || $user->hasPermission('reports.view'))
                <a
                    href="{{ route('statements.index') }}"
                    class="{{ request()->routeIs('statements.*') ? 'active' : '' }}"
                >
                    <i data-lucide="sheet"></i>
                    Statement
                </a>
            @endif

            {{-- FINANCIAL CALENDAR --}}
            @if($user->hasPermission('incomes.view') || $user->hasPermission('invoices.view') || $user->hasPermission('quotations.view'))
                <a
                    href="{{ route('calendar.index') }}"
                    class="{{ request()->routeIs('calendar.*') ? 'active' : '' }}"
                >
                    <i data-lucide="calendar"></i>
                    Calendar
                </a>
            @endif

            {{-- 4. CUSTOMERS --}}
            @if($user->hasPermission('customers.view'))
                <a
                    href="{{ route('customers.index') }}"
                    class="{{ request()->routeIs('customers.*') ? 'active' : '' }}"
                >
                    <i data-lucide="users"></i>
                    Customers
                </a>
            @endif

            {{-- 5. REPORTS --}}
            @if($user->hasPermission('reports.view'))
                <a
                    href="{{ route('reports.index') }}"
                    class="{{ request()->routeIs('reports.*') ? 'active' : '' }}"
                >
                    <i data-lucide="bar-chart"></i>
                    Reports
                </a>
            @endif

            {{-- DOCUMENTS --}}
            @if($user->hasPermission('documents.view'))
                <a
                    href="{{ route('documents.index') }}"
                    class="{{ request()->routeIs('documents.*') ? 'active' : '' }}"
                >
                    <i data-lucide="folder"></i>
                    Documents
                </a>
            @endif

            {{-- 6. SETTINGS (COLLAPSIBLE DROPDOWN) --}}
            @php
                $canAccessSettingsGroup = $user->hasPermission('companies.view')
                    || $user->hasPermission('templates.view')
                    || (Route::has('activity-logs.index') && $user->hasPermission('activity_logs.view'))
                    || $user->isAdmin()
                    || (Route::has('settings.index') && $user->hasPermission('settings.view'));
            @endphp

            @if($canAccessSettingsGroup)
                <div class="sidebar-dropdown {{ $isSettingsActive ? 'open has-active' : '' }}" id="settingsDropdown">
                    <button
                        type="button"
                        class="sidebar-dropdown-toggle"
                        id="settingsDropdownToggle"
                        aria-expanded="{{ $isSettingsActive ? 'true' : 'false' }}"
                    >
                        <div class="toggle-left">
                            <i data-lucide="settings" class="menu-icon"></i>
                            <span>Settings</span>
                        </div>
                        <i data-lucide="chevron-down" class="chevron-icon"></i>
                    </button>

                    <div class="sidebar-submenu" id="settingsSubmenu">
                        {{-- Companies --}}
                        @if($user->hasPermission('companies.view'))
                            <a
                                href="{{ route('companies.index') }}"
                                class="{{ request()->routeIs('companies.*') ? 'active' : '' }}"
                            >
                                <i data-lucide="building-2"></i>
                                Companies
                            </a>
                        @endif

                        {{-- Templates --}}
                        @if($user->hasPermission('templates.view'))
                            <a
                                href="{{ route('templates.index') }}"
                                class="{{ request()->routeIs('templates.*') ? 'active' : '' }}"
                            >
                                <i data-lucide="notebook-tabs"></i>
                                Templates
                            </a>
                        @endif

                        {{-- Activity Log --}}
                        @if(Route::has('activity-logs.index') && $user->hasPermission('activity_logs.view'))
                            <a
                                href="{{ route('activity-logs.index') }}"
                                class="{{ request()->routeIs('activity-logs.*') ? 'active' : '' }}"
                            >
                                <i data-lucide="history"></i>
                                Activity Log
                            </a>
                        @endif

                        {{-- Users & Permissions (Admin Only) --}}
                        @if($user->isAdmin())
                            <a
                                href="{{ route('users.index') }}"
                                class="{{ request()->routeIs('users.*') ? 'active' : '' }}"
                            >
                                <i data-lucide="user-cog"></i>
                                User & Permissions
                            </a>
                        @endif

                        {{-- Payment Methods --}}
                        @if($user->isAdmin() || $user->hasPermission('settings.view'))
                            <a
                                 href="{{ route('settings.payment-methods.index') }}"
                                 class="{{ request()->routeIs('settings.payment-methods.*') ? 'active' : '' }}"
                            >
                                 <i data-lucide="credit-card"></i>
                                 Payment Methods
                            </a>
                        @endif

                        {{-- Other Settings (Current Settings Section) --}}
                        @if(Route::has('settings.index') && $user->hasPermission('settings.view'))
                            <a
                                href="{{ route('settings.index') }}"
                                class="{{ request()->routeIs('settings.*') ? 'active' : '' }}"
                            >
                                <i data-lucide="sliders"></i>
                                Other Settings
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </nav>
    </div>

    <div class="sidebar-footer">
        <form
            method="POST"
            action="{{ route('logout') }}"
            class="logout-form"
        >
            @csrf

            <button
                type="submit"
                class="sidebar-logout"
            >
                <i data-lucide="log-out"></i>
                Logout
            </button>
        </form>
    </div>

</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
    (function () {
        function initSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const closeBtn = document.getElementById('sidebarClose');
            const settingsToggle = document.getElementById('settingsDropdownToggle');
            const settingsDropdown = document.getElementById('settingsDropdown');

            function openSidebar() {
                if (sidebar) sidebar.classList.add('open');
                if (overlay) overlay.classList.add('active');
                if (window.innerWidth <= 1024) {
                    document.body.style.overflow = 'hidden';
                }
            }

            function closeSidebar() {
                if (sidebar) sidebar.classList.remove('open');
                if (overlay) overlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            // Mobile toggle buttons
            document.querySelectorAll('.menu, .menu-btn').forEach(function (btn) {
                btn.onclick = function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (sidebar && sidebar.classList.contains('open')) {
                        closeSidebar();
                    } else {
                        openSidebar();
                    }
                };
            });

            if (closeBtn) {
                closeBtn.onclick = function (e) {
                    e.preventDefault();
                    closeSidebar();
                };
            }

            if (overlay) {
                overlay.onclick = function (e) {
                    e.preventDefault();
                    closeSidebar();
                };
            }

            // Settings dropdown toggle
            if (settingsToggle && settingsDropdown) {
                settingsToggle.onclick = function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const isOpen = settingsDropdown.classList.toggle('open');
                    settingsToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                };
            }

            window.addEventListener('resize', function () {
                if (window.innerWidth > 1024) {
                    closeSidebar();
                }
            });

            if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                lucide.createIcons();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSidebar);
        } else {
            initSidebar();
        }
    })();
</script>