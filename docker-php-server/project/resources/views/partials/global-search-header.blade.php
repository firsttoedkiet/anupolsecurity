@once
    @push('css-page')
        <style>
            .global-search-header-wrap {
                position: relative;
                min-width: 0;
                flex: 1 1 12rem;
                max-width: 22rem;
            }

            .global-search-header-panel {
                display: none;
                position: absolute;
                top: calc(100% + 0.35rem);
                left: 0;
                right: 0;
                z-index: 1080;
                max-height: min(70vh, 24rem);
                overflow: auto;
                background: var(--bs-body-bg, #fff);
                border: 1px solid var(--bs-border-color, #dee2e6);
                border-radius: 0.375rem;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.12);
            }

            .global-search-header-panel.is-open {
                display: block;
            }

            .global-search-header-group-title {
                font-size: 0.7rem;
                letter-spacing: 0.04em;
                padding: 0.5rem 0.75rem 0.25rem;
                margin: 0;
                color: var(--bs-secondary-color);
            }

            .global-search-header-item {
                display: block;
                padding: 0.45rem 0.75rem;
                text-decoration: none;
                color: inherit;
                border-top: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, 0.06));
            }

            .global-search-header-item:hover {
                background: var(--bs-light, #f8f9fa);
            }

            .global-search-header-footer {
                padding: 0.5rem 0.75rem;
                border-top: 1px solid var(--bs-border-color);
                text-align: center;
            }

            @media (max-width: 767.98px) {
                .global-search-header-wrap {
                    display: none;
                }
            }
        </style>
    @endpush
@endonce

<div class="w-100" id="global-search-header-root" data-url="{{ route('global-search.json') }}"
    data-index-url="{{ route('global-search.index') }}"
    data-placeholder="{{ __('global_search.placeholder') }}"
    data-loading="{{ __('global_search.loading') }}"
    data-no-results="{{ __('global_search.no_results_short') }}"
    data-view-all="{{ __('global_search.view_all') }}">
    <div class="position-relative w-100 global-search-header-wrap">
        <i class="ti ti-search position-absolute text-muted"
            style="left:0.5rem;top:50%;transform:translateY(-50%);pointer-events:none;font-size:0.95rem"></i>
        <input type="search" class="form-control form-control-sm ps-4" id="global-search-header-input"
            placeholder="{{ __('global_search.placeholder') }}" autocomplete="off" aria-label="{{ __('Search') }}"
            aria-expanded="false" aria-controls="global-search-header-panel" />
        <div class="global-search-header-panel" id="global-search-header-panel" role="listbox"></div>
    </div>
</div>

@once
    @push('script-page')
        <script>
            (function () {
                var root = document.getElementById('global-search-header-root');
                var input = document.getElementById('global-search-header-input');
                var panel = document.getElementById('global-search-header-panel');
                if (!root || !input || !panel) {
                    return;
                }

                var jsonUrl = root.getAttribute('data-url');
                var indexUrl = root.getAttribute('data-index-url');
                var timer = null;
                var lastQ = '';

                function closePanel() {
                    panel.classList.remove('is-open');
                    input.setAttribute('aria-expanded', 'false');
                }

                function openPanel() {
                    panel.classList.add('is-open');
                    input.setAttribute('aria-expanded', 'true');
                }

                function escapeHtml(s) {
                    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
                }

                function render(data) {
                    var html = '';
                    var groups = data.groups || [];
                    if (!groups.length) {
                        html = '<div class="p-3 small text-muted text-center">' + escapeHtml(root.getAttribute('data-no-results')) + '</div>';
                    } else {
                        groups.forEach(function (g) {
                            html += '<p class="global-search-header-group-title mb-0">' + escapeHtml(g.label) + '</p>';
                            (g.items || []).forEach(function (item) {
                                html += '<a class="global-search-header-item" href="' + escapeHtml(item.url) + '">';
                                html += '<span class="fw-semibold d-block">' + escapeHtml(item.title) + '</span>';
                                if (item.subtitle) {
                                    html += '<span class="small text-muted d-block">' + escapeHtml(item.subtitle) + '</span>';
                                }
                                html += '</a>';
                            });
                        });
                    }
                    if (data.total > 0 && data.query) {
                        html += '<div class="global-search-header-footer">';
                        html += '<a href="' + escapeHtml(indexUrl + '?q=' + encodeURIComponent(data.query)) + '" class="small">' + escapeHtml(root.getAttribute('data-view-all')) + '</a>';
                        html += '</div>';
                    }
                    panel.innerHTML = html;
                    openPanel();
                }

                function fetchResults(q) {
                    panel.innerHTML = '<div class="p-3 small text-muted text-center">' + escapeHtml(root.getAttribute('data-loading')) + '</div>';
                    openPanel();
                    fetch(jsonUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    })
                        .then(function (r) { return r.json(); })
                        .then(render)
                        .catch(function () {
                            panel.innerHTML = '<div class="p-3 small text-danger text-center">Error</div>';
                        });
                }

                input.addEventListener('input', function () {
                    var q = (input.value || '').trim();
                    if (q === lastQ) {
                        return;
                    }
                    lastQ = q;
                    clearTimeout(timer);
                    if (q.length < 2) {
                        closePanel();
                        panel.innerHTML = '';
                        return;
                    }
                    timer = setTimeout(function () { fetchResults(q); }, 280);
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closePanel();
                    }
                    if (e.key === 'Enter') {
                        var q = (input.value || '').trim();
                        if (q.length >= 2) {
                            window.location.href = indexUrl + '?q=' + encodeURIComponent(q);
                        }
                    }
                });

                document.addEventListener('click', function (e) {
                    if (!root.contains(e.target)) {
                        closePanel();
                    }
                });
            })();
        </script>
    @endpush
@endonce