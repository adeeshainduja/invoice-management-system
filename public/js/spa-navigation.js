/**
 * SPA Navigation for Quotation & Invoice Management System
 * Intercepts internal GET navigation for seamless page transitions without full page reload.
 */

(function () {
    'use strict';

    let currentAbortController = null;

    /**
     * Show loading progress bar and slightly dim the content container.
     */
    function showLoading() {
        const bar = document.getElementById('spa-loading-bar');
        const container = document.getElementById('page-content');
        if (bar) {
            bar.classList.remove('is-finished');
            bar.classList.add('is-loading');
        }
        if (container) {
            container.classList.add('spa-loading');
        }
    }

    /**
     * Hide loading progress bar and restore container opacity.
     */
    function hideLoading() {
        const bar = document.getElementById('spa-loading-bar');
        const container = document.getElementById('page-content');
        if (bar) {
            bar.classList.remove('is-loading');
            bar.classList.add('is-finished');
            setTimeout(function () {
                bar.classList.remove('is-finished');
            }, 300);
        }
        if (container) {
            container.classList.remove('spa-loading');
        }
    }

    /**
     * Update active state of sidebar navigation links.
     */
    function updateActiveSidebar(targetUrl) {
        const navLinks = document.querySelectorAll('.sidebar-menu nav a');
        if (!navLinks.length) return;

        try {
            const urlObj = new URL(targetUrl, window.location.origin);
            const currentPath = urlObj.pathname.replace(/\/$/, '') || '/';

            let hasActiveChild = false;

            navLinks.forEach(function (link) {
                const linkObj = new URL(link.href, window.location.origin);
                const linkPath = linkObj.pathname.replace(/\/$/, '') || '/';

                let isActive = false;
                if (linkPath === currentPath) {
                    isActive = true;
                } else if (linkPath === '/dashboard' && (currentPath === '/' || currentPath === '/dashboard')) {
                    isActive = true;
                } else if (linkPath !== '/' && linkPath !== '/dashboard' && currentPath.startsWith(linkPath)) {
                    isActive = true;
                }

                if (isActive) {
                    link.classList.add('active');
                    if (link.closest('.sidebar-submenu')) {
                        hasActiveChild = true;
                    }
                } else {
                    link.classList.remove('active');
                }
            });

            const settingsDropdown = document.getElementById('settingsDropdown');
            const settingsToggle = document.getElementById('settingsDropdownToggle');
            if (settingsDropdown) {
                if (hasActiveChild) {
                    settingsDropdown.classList.add('open');
                    settingsDropdown.classList.add('has-active');
                    if (settingsToggle) {
                        settingsToggle.setAttribute('aria-expanded', 'true');
                    }
                } else {
                    settingsDropdown.classList.remove('has-active');
                }
            }
        } catch (e) {
            console.error('Error updating active sidebar:', e);
        }
    }

    /**
     * Execute newly fetched scripts sequentially (loading external scripts first, then inline scripts).
     */
    async function executeScripts(newMain, doc) {
        // Collect scripts inside newMain
        const innerScripts = Array.from(newMain.querySelectorAll('script'));

        // Collect scripts inside #page-scripts-container
        const scriptsContainer = doc.getElementById('page-scripts-container');
        const containerScripts = scriptsContainer ? Array.from(scriptsContainer.querySelectorAll('script')) : [];

        // Collect scripts at the bottom of the body (excluding global layout scripts like Lucide and SPA navigation)
        const bodyScripts = Array.from(doc.body.querySelectorAll('script')).filter(function (s) {
            if (s.src && (s.src.includes('lucide') || s.src.includes('spa-navigation'))) {
                return false;
            }
            if (s.textContent.includes('lucide.createIcons') && !s.textContent.includes('Chart')) {
                return false;
            }
            if (innerScripts.includes(s) || containerScripts.includes(s)) {
                return false;
            }
            if (s.closest('.content-wrapper') || s.closest('#sidebar')) {
                return false;
            }
            return true;
        });

        const allScripts = [...innerScripts, ...containerScripts, ...bodyScripts];

        for (const oldScript of allScripts) {
            if (oldScript.src) {
                // If this external script is already loaded in document, skip loading it again
                const alreadyLoaded = document.querySelector(`script[src="${oldScript.src}"]`);
                if (alreadyLoaded) {
                    continue;
                }

                await new Promise(function (resolve) {
                    const newScript = document.createElement('script');
                    Array.from(oldScript.attributes).forEach(function (attr) {
                        newScript.setAttribute(attr.name, attr.value);
                    });
                    newScript.onload = resolve;
                    newScript.onerror = resolve; // Continue even if one script fails
                    document.body.appendChild(newScript);
                });
            } else {
                // Inline script execution: execute within an anonymous block or function to avoid top-level const/let redeclarations across SPA page visits
                try {
                    const newScript = document.createElement('script');
                    Array.from(oldScript.attributes).forEach(function (attr) {
                        newScript.setAttribute(attr.name, attr.value);
                    });
                    newScript.textContent = oldScript.textContent;
                    document.body.appendChild(newScript);
                    newScript.remove(); // Clean up inline element after global evaluation
                } catch (scriptErr) {
                    console.warn('[SPA Navigation] Inline script warning/error:', scriptErr);
                }
            }
        }
    }

    /**
     * Reinitialize components after page content replacement.
     */
    function initializePageComponents() {
        // 1. Re-render Lucide icons
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        // 2. Reinitialize dashboard period filter if on dashboard
        if (typeof window.initDashboardPeriodFilter === 'function') {
            window.initDashboardPeriodFilter();
        }

        // 3. Dispatch custom events for any page-level handlers
        document.dispatchEvent(new CustomEvent('page:loaded'));
        document.dispatchEvent(new CustomEvent('content:updated'));
    }

    /**
     * Update page stylesheets and inline <style> elements on SPA navigation.
     */
    async function updatePageStyles(doc) {
        // Collect page-specific stylesheets from fetched document
        const newLinks = Array.from(doc.querySelectorAll('head link[rel="stylesheet"], #page-content link[rel="stylesheet"]'))
            .filter(function (link) {
                const href = link.getAttribute('href') || '';
                return href && !href.includes('dashboard.css'); // dashboard.css is global layout
            });

        // Collect page-specific <style> tags from fetched document
        const newInlineStyles = Array.from(doc.querySelectorAll('head style, #page-content style'))
            .filter(function (style) {
                // Ignore the global SPA loading bar style
                return !style.textContent.includes('spa-loading-bar');
            });

        // Remove previous page-specific dynamic inline styles
        const existingDynamicStyles = document.querySelectorAll('style[data-spa-style="true"]');
        existingDynamicStyles.forEach(function (s) { s.remove(); });

        // Inject new stylesheets (if not already loaded in head)
        const loadPromises = [];
        newLinks.forEach(function (link) {
            const href = link.getAttribute('href');
            if (href && !document.querySelector(`head link[href="${href}"]`)) {
                const newLink = document.createElement('link');
                newLink.rel = 'stylesheet';
                newLink.href = href;
                newLink.setAttribute('data-spa-style', 'true');

                const promise = new Promise(function (resolve) {
                    newLink.onload = resolve;
                    newLink.onerror = resolve;
                    setTimeout(resolve, 800); // Safety timeout so navigation never hangs
                });
                loadPromises.push(promise);
                document.head.appendChild(newLink);
            }
        });

        // Inject new inline styles
        newInlineStyles.forEach(function (style) {
            const newStyle = document.createElement('style');
            newStyle.setAttribute('data-spa-style', 'true');
            newStyle.textContent = style.textContent;
            document.head.appendChild(newStyle);
        });

        // Wait for external stylesheets to finish loading before proceeding
        if (loadPromises.length > 0) {
            await Promise.all(loadPromises);
        }
    }

    /**
     * Core SPA navigation function.
     */
    async function navigateSpa(url, pushState = true) {
        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();

        const mainContainer = document.getElementById('page-content');
        if (!mainContainer) {
            window.location.href = url;
            return;
        }

        showLoading();

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-SPA-Request': 'true'
                },
                signal: currentAbortController.signal
            });

            const finalUrl = response.url || url;

            // If redirected to login or external destination
            if (response.redirected && (finalUrl.includes('/login') || !finalUrl.startsWith(window.location.origin))) {
                window.location.href = finalUrl;
                return;
            }

            // If non-HTML content (e.g. PDF/Excel file downloads)
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('text/html')) {
                window.location.href = finalUrl;
                return;
            }

            if (!response.ok) {
                hideLoading();
                mainContainer.innerHTML = `
                    <div style="padding: 48px; text-align: center; color: #dc2626; background: #fff; border-radius: 8px; margin: 24px; border: 1px solid #fee2e2;">
                        <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">Failed to Load Page</h2>
                        <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">
                            An error occurred (${response.status} ${response.statusText}).
                        </p>
                        <button type="button" onclick="window.location.reload()" style="padding: 9px 18px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 14px; cursor: pointer; font-weight: 500;">
                            Reload Page
                        </button>
                    </div>
                `;
                return;
            }

            const htmlText = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(htmlText, 'text/html');

            const newMain = doc.getElementById('page-content') || doc.querySelector('main');
            if (!newMain) {
                window.location.href = finalUrl;
                return;
            }

            // 1. Update Document Title
            if (doc.title) {
                document.title = doc.title;
            }

            // 2. Inject and update stylesheets and inline styles
            await updatePageStyles(doc);

            // 3. Update main container class and replace content
            mainContainer.className = newMain.className;
            mainContainer.innerHTML = newMain.innerHTML;

            // 4. Update History API
            if (pushState) {
                window.history.pushState({ url: finalUrl }, '', finalUrl);
            }

            // 5. Update active sidebar item
            updateActiveSidebar(finalUrl);

            // 6. Close mobile sidebar overlay if open
            if (window.innerWidth <= 1024) {
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar) sidebar.classList.remove('open');
                if (overlay) overlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            // 7. Execute page scripts
            await executeScripts(newMain, doc);

            // 8. Reinitialize icons and page components
            initializePageComponents();

            // 9. Scroll to top of window
            window.scrollTo({ top: 0, behavior: 'instant' });

            hideLoading();
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            console.error('SPA Navigation Error:', err);
            hideLoading();
            mainContainer.innerHTML = `
                <div style="padding: 48px; text-align: center; color: #dc2626; background: #fff; border-radius: 8px; margin: 24px; border: 1px solid #fee2e2;">
                    <h2 style="font-size: 20px; font-weight: 600; margin-bottom: 8px;">Network Error</h2>
                    <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">
                        Unable to connect to the server. Please check your connection.
                    </p>
                    <button type="button" onclick="window.location.reload()" style="padding: 9px 18px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-size: 14px; cursor: pointer; font-weight: 500;">
                        Retry
                    </button>
                </div>
            `;
        }
    }

    /**
     * Intercept clicks on links for SPA navigation.
     */
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a');
        if (!link) return;

        // Skip if default was already prevented by an inline handler or custom handler
        if (e.defaultPrevented) return;

        // Only left-clicks without modifier keys
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        // Skip target="_blank"
        if (link.target && link.target !== '_self') return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

        // Same origin only
        if (link.origin !== window.location.origin) return;

        // Skip downloads and exports
        if (
            link.hasAttribute('download') ||
            link.getAttribute('rel') === 'external' ||
            link.classList.contains('no-spa') ||
            href.includes('/pdf') ||
            href.includes('/export') ||
            href.includes('/download') ||
            href.endsWith('.pdf') ||
            href.endsWith('.xlsx') ||
            href.endsWith('.csv')
        ) {
            return;
        }

        // Intercept sidebar navigation links, breadcrumbs, and report navigation links
        const isSidebar = link.closest('.sidebar-menu') !== null;
        const isBreadcrumb = link.closest('.breadcrumb') !== null;
        const isSpaLink = link.hasAttribute('data-spa') || link.classList.contains('view-report-btn');

        if (!isSidebar && !isBreadcrumb && !isSpaLink) {
            return;
        }

        e.preventDefault();
        navigateSpa(link.href, true);
    });

    /**
     * Support browser back/forward buttons (popstate).
     */
    window.addEventListener('popstate', function () {
        navigateSpa(window.location.href, false);
    });

    // Set initial state
    window.history.replaceState({ url: window.location.href }, '', window.location.href);
})();
