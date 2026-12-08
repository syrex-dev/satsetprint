<style>
    select.satset-native-select,
    select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23575B64' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.7rem center;
        background-size: 0.95rem 0.95rem;
        padding-right: 2.25rem;
        cursor: pointer;
    }
    select[data-satset-enhanced="1"] {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
    select:focus {
        outline: none;
        background-color: #ffffff;
        border-color: #141619;
        box-shadow: 0 0 0 3px rgba(20, 22, 25, 0.08);
    }
</style>
<script>
(() => {
    function initSatSetSelects() {
        const selects = document.querySelectorAll('select:not([data-native-select]):not([data-satset-enhanced])');
        selects.forEach((select) => {
            if (select.getAttribute('data-satset-enhanced') === '1') return;
            select.setAttribute('data-satset-enhanced', '1');
            select.setAttribute('aria-hidden', 'true');
            select.setAttribute('tabindex', '-1');
            select.style.display = 'none';

            if (select.nextElementSibling && select.nextElementSibling.classList.contains('satset-select-wrap')) {
                select.nextElementSibling.remove();
            }

            const wrap = document.createElement('div');
            wrap.className = 'relative satset-select-wrap w-full';

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.disabled = select.disabled;
            trigger.className = 'w-full min-h-[40px] px-3 py-2 rounded-lg bg-[#F8F7F3] hover:bg-white border border-[#DBD8CE] text-left text-xs text-[#141619] font-medium flex items-center justify-between gap-2 transition focus:outline-none focus:bg-white focus:border-[#141619] focus:ring-2 focus:ring-[#141619]/10 '
                + (select.disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer');
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');

            const labelSpan = document.createElement('span');
            labelSpan.className = 'truncate';

            const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            chevron.setAttribute('class', 'w-4 h-4 text-[#575B64] shrink-0 transition-transform duration-150');
            chevron.setAttribute('viewBox', '0 0 24 24');
            chevron.setAttribute('fill', 'none');
            chevron.setAttribute('stroke', 'currentColor');
            chevron.setAttribute('stroke-width', '2');
            chevron.setAttribute('stroke-linecap', 'round');
            chevron.setAttribute('stroke-linejoin', 'round');
            chevron.innerHTML = '<path d="m6 9 6 6 6-6"/>';

            trigger.appendChild(labelSpan);
            trigger.appendChild(chevron);

            const menu = document.createElement('div');
            menu.className = 'hidden absolute z-40 left-0 right-0 mt-1.5 bg-white border border-[#DBD8CE] rounded-xl shadow-[0_14px_30px_-10px_rgba(20,22,25,0.18)] p-1 max-h-60 overflow-y-auto';
            menu.setAttribute('role', 'listbox');

            function renderOptions() {
                menu.innerHTML = '';
                const selectedOpt = select.options[select.selectedIndex];
                labelSpan.textContent = selectedOpt ? selectedOpt.textContent : '';

                Array.from(select.options).forEach((opt) => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.setAttribute('role', 'option');
                    const isSelected = opt.value === select.value;
                    item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                    item.className = 'w-full px-3 py-2 rounded-lg text-left text-xs flex items-center justify-between gap-2 transition cursor-pointer '
                        + (isSelected
                            ? 'bg-[#F5F4EF] text-[#141619] font-semibold'
                            : 'text-[#4B5058] hover:bg-[#F8F7F3] hover:text-[#141619]');

                    const textEl = document.createElement('span');
                    textEl.className = 'truncate';
                    textEl.textContent = opt.textContent;
                    item.appendChild(textEl);

                    if (isSelected) {
                        const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                        check.setAttribute('class', 'w-3.5 h-3.5 text-[#141619] shrink-0');
                        check.setAttribute('viewBox', '0 0 24 24');
                        check.setAttribute('fill', 'none');
                        check.setAttribute('stroke', 'currentColor');
                        check.setAttribute('stroke-width', '2.5');
                        check.setAttribute('stroke-linecap', 'round');
                        check.setAttribute('stroke-linejoin', 'round');
                        check.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
                        item.appendChild(check);
                    }

                    item.addEventListener('click', () => {
                        select.value = opt.value;
                        renderOptions();
                        closeMenu();
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                    });

                    menu.appendChild(item);
                });
            }

            function closeMenu() {
                menu.classList.add('hidden');
                menu.classList.remove('bottom-full', 'mb-1.5');
                menu.classList.add('mt-1.5');
                chevron.classList.remove('rotate-180');
                trigger.setAttribute('aria-expanded', 'false');
            }

            function openMenu() {
                document.querySelectorAll('.satset-select-wrap .satset-open-menu').forEach((other) => {
                    if (other !== menu) {
                        other.classList.add('hidden');
                        other.classList.remove('satset-open-menu');
                        other.parentElement?.querySelector('svg')?.classList.remove('rotate-180');
                        other.parentElement?.querySelector('button')?.setAttribute('aria-expanded', 'false');
                    }
                });

                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                if (spaceBelow < 220 && rect.top > 220) {
                    menu.classList.remove('mt-1.5');
                    menu.classList.add('bottom-full', 'mb-1.5');
                } else {
                    menu.classList.remove('bottom-full', 'mb-1.5');
                    menu.classList.add('mt-1.5');
                }

                menu.classList.remove('hidden');
                menu.classList.add('satset-open-menu');
                chevron.classList.add('rotate-180');
                trigger.setAttribute('aria-expanded', 'true');
            }

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (menu.classList.contains('hidden')) {
                    openMenu();
                } else {
                    closeMenu();
                }
            });

            select.addEventListener('change', renderOptions);

            select.parentNode.insertBefore(wrap, select.nextSibling);
            wrap.appendChild(trigger);
            wrap.appendChild(menu);
            renderOptions();

            if (select.id) {
                const lbl = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
                if (lbl && !lbl.dataset.satsetBound) {
                    lbl.dataset.satsetBound = '1';
                    lbl.addEventListener('click', (e) => {
                        e.preventDefault();
                        trigger.focus();
                        trigger.click();
                    });
                }
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.satset-select-wrap')) {
            document.querySelectorAll('.satset-open-menu').forEach((menu) => {
                menu.classList.add('hidden');
                menu.classList.remove('satset-open-menu');
                menu.parentElement?.querySelector('svg')?.classList.remove('rotate-180');
                menu.parentElement?.querySelector('button')?.setAttribute('aria-expanded', 'false');
            });
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.satset-open-menu').forEach((menu) => {
                menu.classList.add('hidden');
                menu.classList.remove('satset-open-menu');
                menu.parentElement?.querySelector('svg')?.classList.remove('rotate-180');
                menu.parentElement?.querySelector('button')?.setAttribute('aria-expanded', 'false');
            });
        }
    });

    window.initSatSetSelects = initSatSetSelects;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSatSetSelects);
    } else {
        initSatSetSelects();
    }
})();
</script>
