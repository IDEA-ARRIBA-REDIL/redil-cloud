const PwaPush = {
  preferenceKey: 'redil:push-disabled',
  disabledInMemory: false,

  async init() {
    const isMobile = window.innerWidth < 900;
    const panels = Array.from(document.querySelectorAll('[data-push-panel]'))
      .filter(panel => isMobile || !panel.hasAttribute('data-push-mobile'));
    const blockedBanner = isMobile ? document.querySelector('[data-push-blocked]') : null;
    const statusMessages = {
      pending: 'Activando alertas…',
      disabling: 'Desactivando alertas…',
      active: 'Alertas activadas en este dispositivo.',
      disabled: 'Alertas desactivadas en este dispositivo.',
      denied: 'Permite las notificaciones en los ajustes del dispositivo.',
      configuration: 'Las alertas push todavía no están configuradas en este entorno.',
      unsupported: 'Abre la app desde su ícono de inicio en un dispositivo compatible para activar las alertas.',
      failed: 'No se pudo registrar este dispositivo. Inténtalo de nuevo.',
      'sync-failed': 'No se pudo confirmar el registro. Puedes reintentar o desactivar las alertas.',
      'deactivate-failed': 'No se pudo completar la desactivación. Inténtalo de nuevo.',
    };

    const render = (state, message = '') => {
      for (const panel of panels) {
        const button = panel.querySelector('[data-push-activate]');
        const deactivateButton = panel.querySelector('[data-push-deactivate]');
        const feedback = panel.querySelector('[data-push-status]');
        const pending = state === 'pending' || state === 'disabling';

        panel.hidden = panel.dataset.pushDismissed === 'true'
          || (['denied', 'disabled', 'disabling', 'deactivate-failed'].includes(state) && !deactivateButton)
          || (state === 'active' && !deactivateButton && !message);
        button.hidden = ['active', 'denied', 'disabling', 'deactivate-failed', 'configuration', 'unsupported'].includes(state);
        button.disabled = pending;
        if (deactivateButton) {
          deactivateButton.hidden = !['active', 'sync-failed', 'disabling', 'deactivate-failed'].includes(state);
          deactivateButton.disabled = pending;
        }
        feedback.textContent = message;
        feedback.hidden = !message;
      }

      if (blockedBanner) {
        blockedBanner.hidden = state !== 'denied' || blockedBanner.dataset.pushDismissed === 'true';
      }
    };

    const update = (state, message = '') => {
      render(state, message);
      if (state === 'active' || state === 'disabled' || this.isDisabled()) {
        const event = state === 'active' ? 'redil:push-activated' : 'redil:push-deactivated';
        window.dispatchEvent(new Event(event));
      }
    };

    for (const panel of [...panels, blockedBanner].filter(Boolean)) {
      panel.querySelector('[data-push-dismiss]')?.addEventListener('click', () => {
        panel.dataset.pushDismissed = 'true';
        panel.hidden = true;
      });
    }

    if (!window.VAPID_PUBLIC_KEY) {
      render('configuration', statusMessages.configuration);
      return;
    }

    if (!window.Notification || !window.PushManager || !navigator.serviceWorker) {
      render('unsupported', statusMessages.unsupported);
      return;
    }

    for (const panel of panels) {
      panel.querySelector('[data-push-activate]').addEventListener('click', async () => {
        render('pending', statusMessages.pending);
        const state = await this.activate();
        update(state, statusMessages[state]);
      });
      panel.querySelector('[data-push-deactivate]')?.addEventListener('click', async () => {
        render('disabling', statusMessages.disabling);
        const state = await this.deactivate();
        update(state, statusMessages[state]);
      });
    }

    window.addEventListener('storage', event => {
      if (event.key === this.preferenceKey) {
        this.disabledInMemory = event.newValue === '1';
        if (this.disabledInMemory) {
          update('disabled');
        } else if (Notification.permission === 'granted') {
          update('active');
        }
      }
    });

    if (Notification.permission === 'granted') {
      const state = await this.activate(true);
      const message = state.endsWith('failed') ? statusMessages[state] : '';
      update(state, message);
    } else if (this.isDisabled()) {
      update('disabled');
    } else {
      render(Notification.permission, statusMessages[Notification.permission]);
    }
  },

  async activate(existingOnly = false) {
    let subscription;

    try {
      const permission = Notification.permission === 'default'
        ? await Notification.requestPermission()
        : Notification.permission;

      if (permission !== 'granted') {
        return permission;
      }

      const registration = await this.activeRegistration();
      subscription = await registration.pushManager.getSubscription();

      if (existingOnly) {
        if (this.isDisabled()) {
          return subscription ? 'deactivate-failed' : 'disabled';
        }
        if (!subscription) {
          return 'default';
        }
      }

      if (!subscription) {
        subscription = await registration.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: this.decodePublicKey(window.VAPID_PUBLIC_KEY),
        });
      }

      const encodings = window.PushManager.supportedContentEncodings ?? [];
      const encoding = encodings.includes('aesgcm') && !encodings.includes('aes128gcm')
        ? 'aesgcm'
        : 'aes128gcm';

      if (existingOnly && this.isDisabled()) {
        return 'disabled';
      }
      if (!await this.save('POST', { ...subscription.toJSON(), content_encoding: encoding })) {
        return 'sync-failed';
      }
      if (!existingOnly) {
        this.setDisabled(false);
      }
      return this.isDisabled() ? 'disabled' : 'active';
    } catch {
      return subscription ? 'sync-failed' : 'failed';
    }
  },

  async deactivate() {
    try {
      const registration = await this.activeRegistration();
      const subscription = await registration.pushManager.getSubscription();

      if (subscription && !await this.save('DELETE', { endpoint: subscription.endpoint })) {
        return 'deactivate-failed';
      }

      this.setDisabled(true);
      if (subscription && !await subscription.unsubscribe() && await registration.pushManager.getSubscription()) {
        return 'deactivate-failed';
      }
      return 'disabled';
    } catch {
      return 'deactivate-failed';
    }
  },

  async save(method, data) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const response = await fetch('/push-subscriptions', {
      method,
      redirect: 'error',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(data),
    });

    return response.ok && (await response.json())?.success === true;
  },

  isDisabled() {
    try {
      return this.disabledInMemory || localStorage.getItem(this.preferenceKey) === '1';
    } catch {
      return this.disabledInMemory;
    }
  },

  setDisabled(disabled) {
    this.disabledInMemory = disabled;
    try {
      if (disabled) {
        localStorage.setItem(this.preferenceKey, '1');
      } else {
        localStorage.removeItem(this.preferenceKey);
      }
    } catch {
      // El estado de la suscripción también se comprueba al volver a abrir la app.
    }
  },

  async activeRegistration() {
    let timeout;

    try {
      return await Promise.race([
        window.redilServiceWorkerRegistration.then(registration => {
          if (!registration) {
            throw new Error('Service Worker registration failed');
          }

          return registration.active ? registration : navigator.serviceWorker.ready;
        }),
        new Promise((_, reject) => {
          timeout = setTimeout(() => reject(new Error('Service Worker is not active')), 8000);
        }),
      ]);
    } finally {
      clearTimeout(timeout);
    }
  },

  decodePublicKey(value) {
    const base64 = value.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(value.length / 4) * 4, '=');
    return Uint8Array.from(window.atob(base64), character => character.charCodeAt(0));
  },
};

document.addEventListener('DOMContentLoaded', () => PwaPush.init());
