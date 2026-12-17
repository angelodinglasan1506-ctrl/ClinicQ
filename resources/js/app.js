const menuToggle = document.querySelector('[data-mobile-menu-toggle]');
const mobileMenu = document.querySelector('[data-mobile-menu]');

if (menuToggle instanceof HTMLButtonElement && mobileMenu instanceof HTMLElement) {
    const closeMenu = () => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation menu');
        mobileMenu.classList.add('hidden');
    };

    menuToggle.addEventListener('click', () => {
        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';

        menuToggle.setAttribute('aria-expanded', String(!isExpanded));
        menuToggle.setAttribute('aria-label', isExpanded ? 'Open navigation menu' : 'Close navigation menu');
        mobileMenu.classList.toggle('hidden', isExpanded);
    });

    mobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });
}

const logoutForm = document.querySelector('[data-logout-form]');
const logoutDialog = document.querySelector('[data-logout-dialog]');
const logoutCancel = document.querySelector('[data-logout-cancel]');
const logoutConfirm = document.querySelector('[data-logout-confirm]');

if (
    logoutForm instanceof HTMLFormElement
    && logoutDialog instanceof HTMLDialogElement
    && logoutCancel instanceof HTMLButtonElement
    && logoutConfirm instanceof HTMLButtonElement
) {
    let logoutConfirmed = false;

    logoutForm.addEventListener('submit', (event) => {
        if (logoutConfirmed) {
            return;
        }

        event.preventDefault();
        logoutDialog.showModal();
    });

    logoutCancel.addEventListener('click', () => {
        logoutDialog.close();
    });

    logoutConfirm.addEventListener('click', () => {
        logoutConfirmed = true;
        logoutForm.requestSubmit();
    });
}

document.querySelectorAll('[data-appointment-slot-picker]').forEach((picker) => {
    const dateControls = picker.querySelector('[data-slot-date-controls]');
    const dateButtons = Array.from(picker.querySelectorAll('[data-slot-date-button]'));
    const slotGroups = Array.from(picker.querySelectorAll('[data-slot-group]'));

    if (!(dateControls instanceof HTMLElement) || dateButtons.length === 0 || slotGroups.length === 0) {
        return;
    }

    const checkedSlot = picker.querySelector('input[name="appointment_slot_id"]:checked');
    const checkedDate = checkedSlot?.closest('[data-slot-group]')?.getAttribute('data-slot-group');
    const initialDate = checkedDate ?? dateButtons[0].getAttribute('data-slot-date');

    if (initialDate === null) {
        return;
    }

    const selectDate = (date) => {
        const selectedGroup = slotGroups.find((group) => group.getAttribute('data-slot-group') === date);

        if (!selectedGroup) {
            return;
        }

        slotGroups.forEach((group) => {
            const isSelectedGroup = group === selectedGroup;
            group.hidden = !isSelectedGroup;

            group.querySelectorAll('input[name="appointment_slot_id"]').forEach((option, index) => {
                if (!isSelectedGroup && option.checked) {
                    option.checked = false;
                }

                option.disabled = !isSelectedGroup;
                option.required = isSelectedGroup && index === 0;
            });
        });

        dateButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.getAttribute('data-slot-date') === date));
        });
    };

    dateControls.hidden = false;
    selectDate(initialDate);

    dateButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const date = button.getAttribute('data-slot-date');

            if (date !== null) {
                selectDate(date);
            }
        });
    });
});

document.querySelectorAll('[data-live-queue]').forEach((panel) => {
    const endpoint = panel.getAttribute('data-endpoint');
    const nowServing = panel.querySelector('[data-queue-now-serving]');
    const nextNumber = panel.querySelector('[data-queue-next]');
    const waitingNumbers = panel.querySelector('[data-queue-waiting]');
    const updateStatus = panel.querySelector('[data-queue-update-status]');

    if (
        endpoint === null
        || !(nowServing instanceof HTMLElement)
        || !(nextNumber instanceof HTMLElement)
        || !(waitingNumbers instanceof HTMLElement)
        || !(updateStatus instanceof HTMLElement)
    ) {
        return;
    }

    const refreshQueue = async () => {
        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`Queue request failed with status ${response.status}.`);
            }

            const queue = await response.json();
            nowServing.textContent = queue.nowServing ?? '—';
            nextNumber.textContent = queue.next ?? '—';
            waitingNumbers.replaceChildren();

            if (queue.waiting.length === 0) {
                const emptyMessage = document.createElement('span');
                emptyMessage.className = 'text-sm text-dwcc-muted';
                emptyMessage.textContent = 'No one else is waiting.';
                waitingNumbers.append(emptyMessage);
            } else {
                queue.waiting.forEach((number) => {
                    const badge = document.createElement('span');
                    badge.className = 'rounded-xl bg-dwcc-pale px-4 py-2 font-semibold text-dwcc-green';
                    badge.textContent = number;
                    waitingNumbers.append(badge);
                });
            }

            updateStatus.textContent = 'Updated just now. Refreshes automatically.';
        } catch (error) {
            updateStatus.textContent = 'Live queue unavailable. Retrying shortly.';
            console.error('Unable to refresh the live queue.', error);
        }

        window.setTimeout(refreshQueue, 10000);
    };

    void refreshQueue();
});
