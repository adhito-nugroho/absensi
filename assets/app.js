/* Interaksi kecil untuk antarmuka Rekap Absensi.
   Tanpa dependensi; semua fitur punya fallback bila JavaScript mati. */
(() => {
    'use strict';

    // ---------- Drawer navigasi (layar kecil) ----------
    const body = document.body;
    const setSidebar = (open) => {
        body.classList.toggle('sidebar-open', open);
        document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            setSidebar(!body.classList.contains('sidebar-open'));
        });
    });

    document.querySelectorAll('[data-sidebar-close]').forEach((el) => {
        el.addEventListener('click', () => setSidebar(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setSidebar(false);
        }
    });

    // ---------- Flash message ----------
    document.querySelectorAll('[data-flash]').forEach((flash) => {
        const dismiss = flash.querySelector('[data-dismiss]');
        if (dismiss) {
            dismiss.addEventListener('click', () => {
                flash.classList.add('flash-out');
                window.setTimeout(() => flash.remove(), 220);
            });
        }
        window.setTimeout(() => {
            if (!flash.isConnected) {
                return;
            }
            flash.classList.add('flash-out');
            window.setTimeout(() => flash.remove(), 220);
        }, 9000);
    });

    // ---------- Konfirmasi aksi destruktif ----------
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const pesan = form.getAttribute('data-confirm') || 'Lanjutkan aksi ini?';
            if (!window.confirm(pesan)) {
                event.preventDefault();
            }
        });
    });

    // ---------- Status "memproses" pada tombol submit ----------
    const tandaiMemproses = (form) => {
        const tombol = new Set(Array.from(form.querySelectorAll('button[type="submit"], button:not([type])')));
        if (form.id) {
            document.querySelectorAll(`button[form="${form.id}"]`).forEach((b) => tombol.add(b));
        }
        tombol.forEach((btn) => {
            if (!btn.classList.contains('btn')) {
                return;
            }
            const lebar = btn.offsetWidth;
            btn.style.minWidth = `${lebar}px`;
            btn.classList.add('is-loading');
            btn.disabled = true;
        });
    };

    document.querySelectorAll('form[method]').forEach((form) => {
        if (form.getAttribute('method').toLowerCase() !== 'post') {
            return;
        }
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            // Beri jeda satu frame agar spinner sempat terlihat sebelum navigasi.
            window.setTimeout(() => tandaiMemproses(form), 0);
        });
    });

    // ---------- Pintasan "/" untuk fokus ke pencarian ----------
    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }
        const aktif = document.activeElement;
        if (aktif && /^(input|select|textarea)$/i.test(aktif.tagName)) {
            return;
        }
        const kotak = document.querySelector('input[data-table-filter]');
        if (!kotak) {
            return;
        }
        event.preventDefault();
        kotak.focus();
        if (typeof kotak.select === 'function') {
            kotak.select();
        }
    });

    // ---------- Pencarian/filter tabel ----------
    document.querySelectorAll('[data-table-filter]').forEach((input) => {
        const table = document.querySelector(input.getAttribute('data-table-filter'));
        if (!table) {
            return;
        }

        const rows = Array.from(table.querySelectorAll('tbody tr[data-row]'));
        if (rows.length === 0) {
            return;
        }

        const groups = Array.from(table.querySelectorAll('tbody tr[data-group]'));
        const empty = document.querySelector(input.getAttribute('data-filter-empty') || '');
        let counter = null;
        rows.forEach((row) => {
            row.dataset.haystack = row.textContent.toLowerCase();
        });

        const apply = () => {
            const q = input.value.trim().toLowerCase();
            let visible = 0;

            rows.forEach((row) => {
                const match = q === '' || (row.dataset.haystack || '').includes(q);
                row.classList.toggle('hidden', !match);
                if (match) {
                    visible += 1;
                }
            });

            groups.forEach((group) => {
                const id = group.getAttribute('data-group-id');
                const anyVisible = rows.some(
                    (row) => row.getAttribute('data-group-id') === id
                        && !row.classList.contains('hidden')
                );
                group.classList.toggle('hidden', q !== '' && !anyVisible);
            });

            if (empty) {
                empty.classList.toggle('hidden', visible > 0);
            }

            if (counter) {
                if (q !== '') {
                    counter.textContent = `${visible} baris`;
                    counter.classList.add('is-visible');
                } else {
                    counter.classList.remove('is-visible');
                }
            }

            if (petunjukEl) {
                petunjukEl.classList.toggle('hidden', q !== '');
            }
        };

        // Penghitung hasil pencarian + petunjuk pintasan "/".
        let petunjukEl = null;
        const kotakPencarian = input.closest('.filter-box') || input.parentElement;
        if (kotakPencarian) {
            counter = kotakPencarian.querySelector('.filter-count');
            if (!counter) {
                counter = document.createElement('span');
                counter.className = 'filter-count';
                counter.setAttribute('aria-live', 'polite');
                kotakPencarian.appendChild(counter);
            }
            petunjukEl = kotakPencarian.querySelector('.filter-kbd');
            if (!petunjukEl) {
                petunjukEl = document.createElement('span');
                petunjukEl.className = 'filter-kbd';
                petunjukEl.innerHTML = '<kbd class="kbd">/</kbd>';
                kotakPencarian.appendChild(petunjukEl);
            }
        }

        input.addEventListener('input', apply);
        apply();
    });

    // ---------- Nama berkas yang dipilih ----------
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const target = document.querySelector(input.getAttribute('data-file-input'));
        if (!target) {
            return;
        }
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            target.textContent = file ? file.name : (target.dataset.placeholder || 'Pilih berkas');
        });
    });

    // ---------- Seret & lepas berkas CSV ----------
    document.querySelectorAll('[data-dropzone]').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        if (!input) {
            return;
        }

        ['dragenter', 'dragover'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.remove('is-dragging');
            });
        });

        zone.addEventListener('drop', (event) => {
            const files = event.dataTransfer && event.dataTransfer.files;
            if (!files || files.length === 0) {
                return;
            }
            try {
                input.files = files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (error) {
                // Browser lama: biarkan pengguna memilih lewat dialog berkas.
            }
        });
    });

    // ---------- Urutan pegawai (seret baris) ----------
    const sortable = document.querySelector('[data-sortable]');
    const orderForm = document.getElementById('form-urutan');
    const saveOrder = document.getElementById('btn-simpan-urutan');
    const orderNote = document.getElementById('urutan-note');

    if (sortable && orderForm) {
        const inputs = orderForm.querySelector('[data-order-inputs]');
        let dragged = null;

        const sync = () => {
            const rows = Array.from(sortable.querySelectorAll('tr[data-sortable-row]'));
            if (inputs) {
                inputs.innerHTML = rows.map((row) => {
                    const nip = row.getAttribute('data-nip') || '';
                    return `<input type="hidden" name="urutan_nip[]" value="${nip.replace(/"/g, '&quot;')}">`;
                }).join('');
            }
            rows.forEach((row, index) => {
                const pos = row.querySelector('[data-pos]');
                if (pos) {
                    pos.textContent = String(index + 1);
                }
            });
            if (orderNote) {
                orderNote.classList.remove('hidden');
            }
            if (saveOrder) {
                saveOrder.classList.add('ring-2', 'ring-brand-200');
            }
        };

        sortable.querySelectorAll('tr[data-sortable-row]').forEach((row) => {
            const handle = row.querySelector('[data-drag-handle]');
            if (handle) {
                handle.addEventListener('mousedown', () => {
                    row.setAttribute('draggable', 'true');
                });
                handle.addEventListener('mouseup', () => {
                    row.removeAttribute('draggable');
                });
            }

            row.addEventListener('dragstart', (event) => {
                dragged = row;
                row.classList.add('sorting');
                if (event.dataTransfer) {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', row.getAttribute('data-nip') || '');
                }
            });

            row.addEventListener('dragend', () => {
                row.classList.remove('sorting');
                row.removeAttribute('draggable');
                dragged = null;
                sync();
            });

            row.addEventListener('dragover', (event) => {
                if (!dragged || dragged === row) {
                    return;
                }
                event.preventDefault();
                const rect = row.getBoundingClientRect();
                const after = event.clientY - rect.top > rect.height / 2;
                sortable.insertBefore(dragged, after ? row.nextSibling : row);
            });
        });
    }

    // ---------- Tabel besar: ingat posisi gulir horizontal ----------
    document.querySelectorAll('[data-scroll-x]').forEach((wrap) => {
        const key = `scroll-x:${wrap.getAttribute('data-scroll-x')}`;
        const saved = window.sessionStorage.getItem(key);
        if (saved !== null) {
            wrap.scrollLeft = Number(saved) || 0;
        }
        wrap.addEventListener('scroll', () => {
            window.sessionStorage.setItem(key, String(wrap.scrollLeft));
        }, { passive: true });
    });
})();
