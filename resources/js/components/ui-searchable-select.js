if (typeof window.uiSearchableSelect === 'undefined') {
    window.uiSearchableSelect = function (cfg) {
        return {
            name: cfg.name || '',
            multiple: !!cfg.multiple,
            open: false,
            search: '',
            searchable: cfg.searchable !== false,
            allLabel: cfg.allLabel || null,
            allValue: cfg.allValue || '__all__',
            options: cfg.options || [],
            _optsSig: '',
            _extSig: undefined,
            searchUrl: cfg.searchUrl || null,
            searchUrlExpr: cfg.searchUrlExpr || null,
            _abortCtrl: null,
            _extOptions: cfg.options || [],
            _remoteOptions: [],
            _remoteCache: new Map(),
            _lastRawExtList: null,
            _lastRawExtSig: '',
            remoteLoading: false,
            remoteError: null,
            selected: cfg.initialSelected,
            placeholder: cfg.placeholder || 'انتخاب کنید...',
            cardTitle: cfg.cardTitle || '',
            cardSubtitle: cfg.cardSubtitle || '',
            placement: cfg.placement || 'bottom',
            inFilterSheet: false,
            highlightedIndex: -1,
            maxVisible: Number(cfg.maxVisible) > 0 ? Number(cfg.maxVisible) : 100,

            _formatBadge(opt) {
                if (opt.badge != null) return opt.badge;
                if (opt.case_number) return 'پرونده: ' + opt.case_number;
                if (opt.base_price != null) {
                    return Number(opt.base_price).toLocaleString('fa-IR') + ' ' + (window._bookingCurrency || 'تومان');
                }
                return null;
            },

            normalizeExternalOptions(rawList) {
                if (!Array.isArray(rawList)) return [];
                return rawList.map((opt, idx) => {
                    if (opt && typeof opt === 'object') {
                        const val = String(opt.value ?? opt.id ?? idx);
                        const lbl = String(opt.label ?? opt.name ?? opt.title ?? opt.full_name ?? val);
                        const initial = String(opt.initial ?? (lbl.trim().length ? lbl.trim().charAt(0) : '•'));
                        return {
                            value: val,
                            label: lbl,
                            initial: initial,
                            subtitle: opt.subtitle ?? opt.phone ?? opt.email ?? opt.mobile ?? opt.category_name ?? null,
                            badge: this._formatBadge(opt),
                            role_ids: Array.isArray(opt.role_ids) ? opt.role_ids.map(String) : [],
                            status_id: opt.status_id != null ? String(opt.status_id) : null,
                            email: opt.email ?? null,
                            phone: opt.phone ?? opt.mobile ?? null,
                            company: opt.company ?? null,
                            raw: opt,
                        };
                    }
                    const val = String(opt);
                    return {
                        value: val,
                        label: val,
                        initial: val.trim().length ? val.trim().charAt(0) : '•',
                        subtitle: null,
                        badge: null,
                        role_ids: [],
                        status_id: null,
                        email: null,
                        phone: null,
                        company: null,
                    };
                });
            },

            _mergeOptions(extList, remoteList) {
                const existingMap = new Map();
                (extList || []).forEach(o => existingMap.set(String(o.value), o));
                (remoteList || []).forEach(o => existingMap.set(String(o.value), o));
                return Array.from(existingMap.values());
            },

            syncDynamicOptions(rawList) {
                if (!Array.isArray(rawList)) return;
                const sig = rawList.length + '|' + rawList.map(o =>
                    (o && typeof o === 'object')
                        ? `${o.value ?? o.id ?? ''}:${o.label ?? o.name ?? o.title ?? o.full_name ?? ''}`
                        : String(o)
                ).join('\u0001');

                if (sig === this._lastRawExtSig) return;

                this._lastRawExtSig = sig;
                this._lastRawExtList = rawList;
                this._extOptions = this.normalizeExternalOptions(rawList);
                this.options = this._mergeOptions(this._extOptions, this._remoteOptions);
            },

            syncDynamicValue(val) {
                if (this.multiple) {
                    const arr = Array.isArray(val) ? val.map(String) : [];
                    const sig = JSON.stringify(arr);
                    if (this._extSig !== sig) {
                        this._extSig = sig;
                        this.selected = arr;
                    }
                } else {
                    const str = (val === null || val === undefined) ? '' : String(val);
                    if (this._extSig !== str) {
                        this._extSig = str;
                        this.selected = str;
                    }
                }
            },

            _retainSelectedRemoteOptions() {
                if (!this._remoteOptions.length) return [];
                const selectedSet = new Set(
                    this.multiple
                        ? (Array.isArray(this.selected) ? this.selected.map(String) : [])
                        : (this.selected !== '' && this.selected !== null && this.selected !== undefined ? [String(this.selected)] : [])
                );
                if (selectedSet.size === 0) return [];
                return this._remoteOptions.filter(o => selectedSet.has(String(o.value)));
            },

            _setCache(key, value) {
                if (this._remoteCache.size >= 50) {
                    const oldestKey = this._remoteCache.keys().next().value;
                    if (oldestKey !== undefined) {
                        this._remoteCache.delete(oldestKey);
                    }
                }
                this._remoteCache.set(key, value);
            },

            async fetchRemoteOptions(query, resolvedUrl = null) {
                const endpoint = resolvedUrl || this.searchUrl;
                if (!endpoint) return;

                const q = String(query || '').trim();
                if (q.length < 2) {
                    if (this._abortCtrl) {
                        this._abortCtrl.abort();
                        this._abortCtrl = null;
                    }
                    this.remoteLoading = false;
                    this.remoteError = null;
                    this._remoteOptions = this._retainSelectedRemoteOptions();
                    this.options = this._mergeOptions(this._extOptions, this._remoteOptions);
                    return;
                }

                const cacheKey = endpoint + '::' + q;
                if (this._remoteCache.has(cacheKey)) {
                    if (this._abortCtrl) {
                        this._abortCtrl.abort();
                        this._abortCtrl = null;
                    }
                    this.remoteLoading = false;
                    this.remoteError = null;
                    this._remoteOptions = this._remoteCache.get(cacheKey);
                    this.options = this._mergeOptions(this._extOptions, this._remoteOptions);
                    return;
                }

                if (this._abortCtrl) {
                    this._abortCtrl.abort();
                }
                const ctrl = new AbortController();
                this._abortCtrl = ctrl;
                this.remoteLoading = true;
                this.remoteError = null;

                try {
                    const sep = endpoint.includes('?') ? '&' : '?';
                    const res = await fetch(`${endpoint}${sep}q=${encodeURIComponent(q)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        signal: ctrl.signal,
                    });

                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }

                    const data = await res.json();
                    const rows = Array.isArray(data?.results)
                        ? data.results
                        : (Array.isArray(data?.data) ? data.data : (Array.isArray(data) ? data : []));
                    const mapped = this.normalizeExternalOptions(rows);
                    this._setCache(cacheKey, mapped);
                    this._remoteOptions = mapped;
                    this.options = this._mergeOptions(this._extOptions, this._remoteOptions);
                } catch (e) {
                    if (e?.name !== 'AbortError') {
                        this.remoteError = 'خطا در دریافت اطلاعات. دوباره تلاش کنید.';
                        console.error(e);
                    }
                } finally {
                    if (this._abortCtrl === ctrl) {
                        this.remoteLoading = false;
                        this._abortCtrl = null;
                    }
                }
            },

            init() {
                this.inFilterSheet = !!(this.$el && this.$el.closest('[data-filter-sheet]'));
                this.$watch('open', (val) => {
                    if (!val) {
                        this.highlightedIndex = -1;
                    } else if (this.inFilterSheet && window.innerWidth < 640) {
                        this.$nextTick(() => this.$el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
                    }
                });
                this.$watch('search', () => {
                    this.highlightedIndex = -1;
                });

                if (this.multiple && !Array.isArray(this.selected)) {
                    this.selected = (this.selected !== '' && this.selected !== null && this.selected !== undefined)
                        ? [String(this.selected)]
                        : [];
                } else if (!this.multiple) {
                    this.selected = (this.selected !== null && this.selected !== undefined)
                        ? String(this.selected)
                        : '';
                }
                this.dispatchChange(false);
            },

            close() {
                this.open = false;
                this.highlightedIndex = -1;
            },

            moveHighlight(step) {
                if (!this.open) {
                    this.open = true;
                    if (this.searchable) {
                        this.$nextTick(() => this.$refs.searchInput && this.$refs.searchInput.focus());
                    }
                }
                const len = this.visibleOptions.length;
                if (len === 0) {
                    this.highlightedIndex = -1;
                    return;
                }
                if (this.highlightedIndex < 0) {
                    this.highlightedIndex = step > 0 ? 0 : len - 1;
                } else {
                    this.highlightedIndex = (this.highlightedIndex + step + len) % len;
                }
            },

            selectHighlighted() {
                const items = this.visibleOptions;
                if (this.highlightedIndex >= 0 && this.highlightedIndex < items.length) {
                    this.select(items[this.highlightedIndex].value);
                }
            },

            isSelected(val) {
                val = String(val);
                if (this.multiple) {
                    return Array.isArray(this.selected) && this.selected.includes(val);
                }
                return String(this.selected) === val;
            },

            select(val) {
                val = String(val);
                if (this.multiple) {
                    this.toggle(val);
                } else {
                    this._extSig = val;
                    this.selected = val;
                    this.search = '';
                    this.close();
                    this.dispatchChange();
                }
            },

            toggle(val) {
                val = String(val);
                if (!this.multiple) {
                    this.select(val);
                    return;
                }
                if (!Array.isArray(this.selected)) this.selected = [];

                if (val === this.allValue) {
                    if (this.isSelected(this.allValue)) {
                        this.selected = [];
                    } else {
                        this.selected = [this.allValue];
                    }
                } else {
                    this.selected = this.selected.filter(v => v !== this.allValue);
                    if (this.isSelected(val)) {
                        this.selected = this.selected.filter(v => v !== val);
                    } else {
                        this.selected.push(val);
                    }
                }
                this._extSig = JSON.stringify(this.selected);
                this.dispatchChange();
            },

            clear() {
                this.selected = this.multiple ? [] : '';
                this._extSig = this.multiple ? '[]' : '';
                this.search = '';
                this.remoteError = null;
                this.highlightedIndex = -1;
                this.dispatchChange();
            },

            dispatchChange(emitNative = true) {
                if (this.name) {
                    this.$dispatch(this.name + '-changed', this.selected);
                }
                if (emitNative) {
                    this.$dispatch('input', this.selected);
                    this.$dispatch('change', this.selected);
                    if (!this.multiple) {
                        this.$dispatch('option-selected', this.firstSelected);
                    }
                }
            },

            get firstSelected() {
                if (this.multiple) {
                    const firstVal = Array.isArray(this.selected) && this.selected.length ? this.selected[0] : null;
                    if (!firstVal) return null;
                    return this.options.find(o => String(o.value) === String(firstVal)) || null;
                }
                return this.options.find(o => String(o.value) === String(this.selected)) || null;
            },

            get selectedItems() {
                if (!this.multiple || !Array.isArray(this.selected)) return [];
                if (this.allLabel && this.isSelected(this.allValue)) {
                    return [{ value: this.allValue, label: this.allLabel }];
                }
                return this.options.filter(o => this.selected.includes(String(o.value)));
            },

            get selectedCount() {
                if (this.multiple) {
                    return Array.isArray(this.selected) ? this.selected.length : 0;
                }
                return (this.selected !== '' && this.selected !== null && this.selected !== undefined) ? 1 : 0;
            },

            _applyContextFilter(list) {
                const ctx = window.taskFormContext || {};
                if (this.name === 'related_user_ids' && ctx.users && ctx.selectedRelatedUserRoleIds) {
                    const selectedRoles = new Set((ctx.selectedRelatedUserRoleIds || []).filter(v => v !== '__all__').map(String));
                    if (selectedRoles.size > 0) {
                        const userMap = new Map((ctx.users || []).map(u => [String(u.id), u]));
                        return list.filter(opt => {
                            const user = userMap.get(String(opt.value));
                            if (!user) return false;
                            return (user.role_ids || []).some(rid => selectedRoles.has(String(rid)));
                        });
                    }
                } else if (this.name === 'related_client_ids' && ctx.clients && ctx.selectedRelatedClientStatusIds) {
                    const selectedStatuses = new Set((ctx.selectedRelatedClientStatusIds || []).filter(v => v !== '__all__').map(String));
                    if (selectedStatuses.size > 0) {
                        const clientMap = new Map((ctx.clients || []).map(c => [String(c.id), c]));
                        return list.filter(opt => {
                            const client = clientMap.get(String(opt.value));
                            if (!client) return false;
                            return selectedStatuses.has(String(client.status_id));
                        });
                    }
                }
                return list;
            },

            get filtered() {
                const term = (this.search || '').trim().toLowerCase();
                const list = this._applyContextFilter(this.options || []);
                if (!term) return list;
                return list.filter(o =>
                    (o.label || '').toLowerCase().includes(term) ||
                    (o.subtitle || '').toLowerCase().includes(term) ||
                    (o.phone || '').toLowerCase().includes(term) ||
                    (o.email || '').toLowerCase().includes(term) ||
                    (o.badge || '').toLowerCase().includes(term) ||
                    (o.company || '').toLowerCase().includes(term)
                );
            },

            get visibleOptions() {
                return this.filtered.slice(0, this.maxVisible);
            },

            get hasMoreOptions() {
                return this.filtered.length > this.maxVisible;
            },

            filteredOptions() {
                return this.filtered;
            },
        };
    };
}
