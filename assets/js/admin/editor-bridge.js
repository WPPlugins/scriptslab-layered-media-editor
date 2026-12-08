/**
 * ScriptsLab editor bridge.
 *
 * Connects the miniPAINT engine to WordPress: loads the attachment into the
 * canvas, saves the result and restores the original image.
 *
 * Runs inside the editor iframe. Globals exposed by the engine on window load:
 * MP_GUI, MP_Layers, MP_Base_state and AppConfig.
 *
 * @package ScriptsLab
 */

(function (window, document) {
  'use strict';

  const settings = window.scriptsLabEditor || {};
  const i18n = settings.i18n || {};

  // The editor only works inside the media modal iframe.
  if (window.top === window.self) {
    window.location.href = settings.adminUrl || '/wp-admin/';
    return;
  }

  const DISABLED_TOOLS = ['media', 'animation', 'clone'];
  const THEMES = ['light', 'dark', 'green'];
  const PANEL_COOKIES = ['toggle_info', 'toggle_colors', 'toggle_details'];
  const COLOR_COOKIE = 'selected_color';
  const LANGUAGE_COOKIE = 'language';
  const DEFAULT_COLOR = '#333333';
  const HEX_COLOR = /^#(?:[0-9a-f]{6}|[0-9a-f]{8})$/i;
  const JPEG_QUALITY = 0.92;

  /**
   * Show the overlay with a message, or hide it.
   *
   * @param {string|false} message Message to show, or false to hide.
   */
  const setOverlay = (message) => {
    const overlay = document.getElementById('cvx-overlay');
    if (!overlay) {
      return;
    }
    overlay.classList.toggle('is-visible', message !== false);
    overlay.classList.remove('is-error');
    if (message !== false) {
      overlay.querySelector('.cvx-overlay__message').textContent = message;
    }
  };

  /**
   * Show an error in the overlay. Clicking it dismisses the overlay.
   *
   * @param {string} message Error message.
   */
  const showError = (message) => {
    setOverlay(message);
    const overlay = document.getElementById('cvx-overlay');
    overlay.classList.add('is-error');
    overlay.addEventListener('click', () => setOverlay(false), { once: true });
  };

  /**
   * Whether the image has changes that were not saved.
   *
   * @return {boolean}
   */
  const isDirty = () => {
    const history = window.MP_Base_state && window.MP_Base_state.layers_archive;
    return Array.isArray(history) && history.length > 0 && history[0] != null;
  };

  /**
   * Fit image dimensions within the maximum canvas resolution, keeping the aspect ratio.
   *
   * @param {number} width  Image width.
   * @param {number} height Image height.
   * @return {{width: number, height: number}}
   */
  const fitToMaxResolution = (width, height) => {
    const maxResolution = Number(settings.maxResolution) || width * height;
    if (width * height <= maxResolution) {
      return { width, height };
    }
    const scale = Math.sqrt(maxResolution / (width * height));
    return {
      width: Math.max(1, Math.floor(width * scale)),
      height: Math.max(1, Math.floor(height * scale)),
    };
  };

  /**
   * Load the attachment as the first layer.
   */
  const loadAttachment = () => {
    const image = new Image();
    image.crossOrigin = 'anonymous';

    image.addEventListener('load', () => {
      const size = fitToMaxResolution(image.naturalWidth, image.naturalHeight);

      window.MP_Layers.insert({
        name: settings.imageName || 'image',
        type: 'image',
        link: image,
        width: size.width,
        height: size.height,
        width_original: image.naturalWidth,
        height_original: image.naturalHeight,
      });
      window.MP_Layers.autoresize(size.width, size.height);
      setOverlay(false);
    });

    image.addEventListener('error', () => showError(i18n.loadFailed));
    image.src = settings.imageUrl;
  };

  /**
   * Flatten all visible layers into a data URI in the attachment's format.
   *
   * @return {string}
   */
  const exportImage = () => {
    const { width, height } = window.MP_Layers.get_dimensions();
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');

    // JPEG has no transparency: paint white behind the layers instead of black.
    if (settings.mimeType === 'image/jpeg') {
      context.fillStyle = '#ffffff';
      context.fillRect(0, 0, width, height);
    }

    window.MP_Layers.convert_layers_to_canvas(context);
    context.globalAlpha = 1;
    context.globalCompositeOperation = 'source-over';

    return canvas.toDataURL(settings.mimeType, JPEG_QUALITY);
  };

  /**
   * Send an action to admin-ajax.
   *
   * @param {string} action Action name.
   * @param {Object} fields Extra form fields.
   * @return {Promise<Object>} Response data.
   */
  const request = async (action, fields = {}) => {
    const body = new FormData();
    body.append('action', action);
    body.append('nonce', settings.nonce);
    body.append('attachment_id', settings.attachmentId);
    Object.entries(fields).forEach(([name, value]) => body.append(name, value));

    const response = await fetch(settings.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      body,
    });
    const json = await response.json().catch(() => null);

    if (!json || !json.success) {
      throw new Error((json && json.data && json.data.message) || i18n.requestError);
    }
    return json.data;
  };

  /**
   * Reload the editor with the attachment's current file.
   */
  const reloadEditor = () => {
    const url = new URL(window.location.href);
    url.searchParams.set('reloaded', '1');
    url.searchParams.set('_', String(Date.now()));
    window.location.replace(url.toString());
  };

  /**
   * Save the edited image.
   */
  const saveImage = async () => {
    setOverlay(i18n.saving);
    try {
      await request('scriptslab_save_image', { image: exportImage() });
      reloadEditor();
    } catch (error) {
      showError(error.message);
    }
  };

  /**
   * Restore the original image.
   */
  const restoreImage = async () => {
    if (isDirty() && !window.confirm(i18n.confirmReset)) {
      return;
    }
    setOverlay(i18n.restoring);
    try {
      await request('scriptslab_restore_image');
      reloadEditor();
    } catch (error) {
      showError(error.message);
    }
  };

  /**
   * Set cookie defaults and the remembered color before the GUI renders.
   */
  const applyPreferences = () => {
    const helper = window.MP_GUI.Helper;

    PANEL_COOKIES.forEach((name) => {
      if (helper.getCookie(name) === null) {
        helper.setCookie(name, 0);
      }
    });

    const rememberedColor = helper.getCookie(COLOR_COOKIE);
    window.AppConfig.COLOR = HEX_COLOR.test(rememberedColor || '') ? rememberedColor : DEFAULT_COLOR;
    window.AppConfig.TRANSPARENCY = true;
    window.AppConfig.TOOLS = window.AppConfig.TOOLS.filter((tool) => !DISABLED_TOOLS.includes(tool.name));
    window.AppConfig.themes = THEMES;
    window.AppConfig.mp_version = settings.version;

    // Follow the WordPress user language unless one was picked in Help > Language.
    if (settings.language && helper.getCookie(LANGUAGE_COOKIE) === null) {
      window.AppConfig.LANG = settings.language;
    }
  };

  /**
   * Remember the selected color between sessions.
   */
  const rememberColorChanges = () => {
    const colors = window.MP_GUI.GUI_colors;
    const changeColor = colors.change_color.bind(colors);

    colors.change_color = (hex, ...rest) => {
      changeColor(hex, ...rest);
      window.MP_GUI.Helper.setCookie(COLOR_COOKIE, hex);
    };
  };

  /**
   * Start the editor once the engine is ready.
   */
  const boot = () => {
    if (!window.MP_GUI || !window.MP_Layers) {
      showError(i18n.loadFailed);
      return;
    }

    window.MP_GUI.load_modules();
    window.MP_GUI.load_default_values();
    applyPreferences();
    window.MP_GUI.render_main_gui();
    window.MP_Layers.init();
    rememberColorChanges();

    document.getElementById('cvx-save').addEventListener('click', saveImage);
    document.getElementById('cvx-restore').addEventListener('click', restoreImage);

    loadAttachment();
  };

  window.ScriptsLabEditor = Object.freeze({ isDirty });

  // Registered after the engine's own load handler, so its globals exist by now.
  window.addEventListener('load', boot);
})(window, document);
