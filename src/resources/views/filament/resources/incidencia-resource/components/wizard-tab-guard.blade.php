@php
    $record = $getRecord();
    $lockedTabs = \App\Filament\Resources\IncidenciaResource::getLockedTabs($record);
    $tabSlugs = [
        1 => 'entrada',
        2 => 'asignacion',
        3 => 'diagnostico',
        4 => 'campo',
        5 => 'cierre',
        6 => 'post-incidente',
    ];
    $lockedJson = json_encode(array_values($lockedTabs));
    $slugsJson = json_encode($tabSlugs);
@endphp

<div
    data-wizard-tab-guard="1"
    data-locked-tabs="{{ $lockedJson }}"
    style="display:none;"
    x-data="{
        locked: @js(array_values($lockedTabs)),
        slugs: @js($tabSlugs),
        getTabButtons() {
            const root = document.querySelector('[data-wizard-tabs=\'1\']');
            if (!root) return [];
            const list = root.querySelector('[role=\'tablist\']') || root.querySelector('nav.fi-tabs') || root.querySelector('.fi-tabs');
            if (!list) return [];
            return Array.from(list.querySelectorAll(':scope > [role=\'tab\'], :scope > button'));
        },
        applyLocks() {
            const guardEl = this.$el;
            if (guardEl && guardEl.dataset.lockedTabs) {
                try {
                    this.locked = JSON.parse(guardEl.dataset.lockedTabs);
                } catch (e) {}
            }
            const btns = this.getTabButtons();
            btns.forEach((btn, idx) => {
                const tabNum = idx + 1;
                const isLocked = this.locked.includes(tabNum);

                if (isLocked) {
                    btn.setAttribute('disabled', 'disabled');
                    btn.setAttribute('aria-disabled', 'true');
                    btn.setAttribute('tabindex', '-1');
                    btn.setAttribute('data-wizard-locked', '1');
                    btn.setAttribute('title', 'Completa los datos obligatorios de la etapa anterior para desbloquear');
                    btn.style.opacity = '0.42';
                    btn.style.cursor = 'not-allowed';
                } else {
                    btn.removeAttribute('disabled');
                    btn.setAttribute('aria-disabled', 'false');
                    btn.removeAttribute('tabindex');
                    btn.removeAttribute('data-wizard-locked');
                    btn.removeAttribute('title');
                    btn.style.opacity = '';
                    btn.style.cursor = '';
                }

                if (!btn.dataset.wizardBound) {
                    btn.dataset.wizardBound = '1';
                    const blockIfLocked = (e) => {
                        if (this.locked.includes(tabNum)) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            return false;
                        }
                    };
                    btn.addEventListener('mousedown', blockIfLocked, true);
                    btn.addEventListener('click', (e) => {
                        if (this.locked.includes(tabNum)) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            return false;
                        }
                        const slug = this.slugs[tabNum];
                        if (slug && this.$wire && typeof this.$wire.set === 'function' && this.$wire.tabActual !== undefined && this.$wire.tabActual !== slug) {
                            this.$wire.set('tabActual', slug);
                        }
                    }, true);

                    btn.addEventListener('keydown', (e) => {
                        if (this.locked.includes(tabNum) && (e.key === 'Enter' || e.key === ' ')) {
                            e.preventDefault();
                            e.stopImmediatePropagation();
                            return false;
                        }
                    }, true);
                }
            });
        },
        init() {
            this.$el.__dpApplyLocks = () => this.applyLocks();
            this.applyLocks();
            this.$nextTick(() => this.applyLocks());
            if (!window.__dpWizardTabGuardBound) {
                window.__dpWizardTabGuardBound = true;
                const refreshAll = () => {
                    document.querySelectorAll('[data-wizard-tab-guard=\'1\']').forEach((el) => {
                        if (typeof el.__dpApplyLocks === 'function') {
                            el.__dpApplyLocks();
                        }
                    });
                };
                document.addEventListener('livewire:navigated', () => requestAnimationFrame(refreshAll));
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('morph.updated', () => requestAnimationFrame(refreshAll));
                }
            }
            const observer = new MutationObserver(() => this.applyLocks());
            observer.observe(this.$el, { attributes: true, attributeFilter: ['data-locked-tabs'] });
            setTimeout(() => this.applyLocks(), 150);
            setTimeout(() => this.applyLocks(), 450);
        }
    }"
></div>
