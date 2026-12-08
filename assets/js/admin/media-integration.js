/**
 * ScriptsLab media integration.
 *
 * Adds an "Edit with ScriptsLab" button wherever WordPress offers to edit an
 * image (media modals and the attachment edit screen) and opens the editor in
 * a media modal.
 *
 * @package ScriptsLab
 */

(function (window, document, $, wp) {
  'use strict';

  const settings = window.scriptsLabMedia || {};
  const i18n = settings.i18n || {};
  const BUTTON_CLASS = 'cvx-edit-attachment';

  let activeModal = null;

  /**
   * The editor API exposed by the open editor iframe, if any.
   *
   * @return {Object|null}
   */
  const getEditorApi = () => {
    const iframe = activeModal && activeModal.$el.find('.cvx-modal__frame')[0];
    try {
      return (iframe && iframe.contentWindow && iframe.contentWindow.ScriptsLabEditor) || null;
    } catch (error) {
      return null;
    }
  };

  /**
   * Whether the open editor has unsaved changes.
   *
   * @return {boolean}
   */
  const hasUnsavedChanges = () => {
    const editor = getEditorApi();
    return Boolean(editor && editor.isDirty());
  };

  /**
   * Read an attachment ID from a URL's "post" or "item" query argument.
   *
   * @param {string} url URL.
   * @return {number}
   */
  const getIdFromUrl = (url) => {
    if (!url) {
      return 0;
    }
    const params = new URL(url, window.location.href).searchParams;
    return parseInt(params.get('post') || params.get('item') || '0', 10) || 0;
  };

  /**
   * Find the attachment ID that an "Edit Image" control belongs to.
   *
   * @param {Element} control The core "Edit Image" link or button.
   * @return {number}
   */
  const getAttachmentId = (control) => {
    const details = control.closest('.attachment-details');
    if (details && details.dataset.id) {
      return parseInt(details.dataset.id, 10) || 0;
    }

    const ownId = getIdFromUrl(control.getAttribute('href'));
    if (ownId) {
      return ownId;
    }

    // The two-column details view links to the attachment edit screen ("Edit more details").
    const editLink = details && details.querySelector('a[href*="post.php"][href*="post="]');
    return editLink ? getIdFromUrl(editLink.getAttribute('href')) : 0;
  };

  /**
   * Whether the attachment's mime type is supported, when the model knows it.
   *
   * @param {number} attachmentId Attachment ID.
   * @return {boolean}
   */
  const isSupported = (attachmentId) => {
    const mime = wp.media.attachment(attachmentId).get('mime');
    return !mime || !Array.isArray(settings.mimeTypes) || settings.mimeTypes.includes(mime);
  };

  /**
   * Refresh a media frame's library and the edited attachment.
   *
   * @param {Object} frame        Media frame.
   * @param {number} attachmentId Attachment ID.
   */
  const refreshFrame = (frame, attachmentId) => {
    wp.media.attachment(attachmentId).fetch();

    const content = frame && frame.content && frame.content.get();
    if (content && content.collection && content.collection.props) {
      content.collection.props.set({ ignore: Date.now() });
      if (content.options && content.options.selection) {
        content.options.selection.reset();
      }
    } else if (frame && frame.library && frame.library.props) {
      frame.library.props.set({ ignore: Date.now() });
    }
  };

  /**
   * Build the modal content: a title bar and the editor iframe.
   *
   * @param {number} attachmentId Attachment ID.
   * @return {Object} Backbone view.
   */
  const createEditorView = (attachmentId) => {
    const url = new URL(settings.editorUrl, window.location.href);
    url.searchParams.set('id', String(attachmentId));
    url.searchParams.set('_', String(Date.now()));

    const view = new wp.media.View({ className: 'cvx-modal' });
    const title = document.createElement('h1');
    title.className = 'cvx-modal__title';
    title.textContent = i18n.title;

    const iframe = document.createElement('iframe');
    iframe.className = 'cvx-modal__frame';
    iframe.title = i18n.title;
    iframe.src = url.toString();

    view.el.append(title, iframe);
    return view;
  };

  /**
   * Open the editor for an attachment.
   *
   * @param {number}  attachmentId Attachment ID.
   * @param {Object}  [options]
   * @param {Element} [options.trigger] Element that opened the editor.
   */
  const openEditor = (attachmentId, { trigger = null } = {}) => {
    if (!attachmentId || activeModal) {
      return;
    }

    // If the button lives in another media modal, hide that one while editing.
    const parentFrame = wp.media.frame;
    const parentModalEl = parentFrame && parentFrame.modal && parentFrame.modal.$el && parentFrame.modal.$el[0];
    const hideParent = Boolean(trigger && parentModalEl && parentModalEl.contains(trigger));

    // Closing the grid view's details modal clears ?item= from the URL; return to it afterwards.
    const returnUrl = /upload\.php/.test(window.location.pathname) && /[?&]item=/.test(window.location.search)
      ? window.location.href
      : '';
    const isAttachmentScreen = $('#post_type').val() === 'attachment';

    const modal = new wp.media.view.Modal({
      controller: Object.assign({}, Backbone.Events),
      title: i18n.title,
    });
    modal.$el.addClass('cvx-modal-wrap');
    modal.content(createEditorView(attachmentId));

    // Ask before closing with unsaved changes (close button and Escape key).
    const closeModal = modal.close.bind(modal);
    modal.close = (options) => {
      if (hasUnsavedChanges() && !window.confirm(i18n.unsavedChanges)) {
        return modal;
      }
      return closeModal(options);
    };

    modal.on('close', () => {
      activeModal = null;
      window.setTimeout(() => modal.remove(), 0);

      if (returnUrl || isAttachmentScreen) {
        window.location.href = returnUrl || window.location.href;
        return;
      }

      if (hideParent) {
        parentFrame.open();
      }
      refreshFrame(parentFrame, attachmentId);
    });

    activeModal = modal;
    if (hideParent) {
      parentFrame.close();
    }
    modal.open();
  };

  /**
   * Create an "Edit with ScriptsLab" button.
   *
   * @param {number}  attachmentId Attachment ID.
   * @param {boolean} styled       Whether to use the WordPress button style.
   * @return {HTMLButtonElement}
   */
  const createButton = (attachmentId, styled) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = styled ? `button ${BUTTON_CLASS}` : `button-link ${BUTTON_CLASS}`;
    button.dataset.attachmentId = String(attachmentId);
    button.textContent = i18n.editButton;
    return button;
  };

  /**
   * Add buttons next to every core "Edit Image" control that lacks one.
   */
  const addModalButtons = () => {
    document.querySelectorAll('.edit-attachment').forEach((control) => {
      const sibling = control.nextElementSibling;
      if (sibling && sibling.classList.contains(BUTTON_CLASS)) {
        return;
      }

      const attachmentId = getAttachmentId(control);
      if (!attachmentId || !isSupported(attachmentId)) {
        return;
      }

      control.after(createButton(attachmentId, control.classList.contains('button')));
    });
  };

  /**
   * Add a button on the attachment edit screen (post.php).
   */
  const addAttachmentScreenButton = () => {
    if ($('#post_type').val() !== 'attachment') {
      return;
    }

    const attachmentId = parseInt($('#post_ID').val(), 10);
    const coreButton = document.querySelector('.wp_attachment_image [id^="imgedit-open-btn-"]');
    if (!attachmentId || !coreButton || coreButton.parentNode.querySelector(`.${BUTTON_CLASS}`)) {
      return;
    }

    coreButton.after(createButton(attachmentId, true));
  };

  /**
   * Watch the DOM for media views that render "Edit Image" controls.
   */
  const observeMediaViews = () => {
    let scheduled = false;
    const observer = new MutationObserver(() => {
      if (scheduled) {
        return;
      }
      scheduled = true;
      window.requestAnimationFrame(() => {
        scheduled = false;
        addModalButtons();
      });
    });

    observer.observe(document.body, { childList: true, subtree: true });
    addModalButtons();
  };

  $(document).on('click', `.${BUTTON_CLASS}`, (event) => {
    event.preventDefault();
    const button = event.currentTarget;
    openEditor(parseInt(button.dataset.attachmentId, 10), { trigger: button });
  });

  window.addEventListener('beforeunload', (event) => {
    if (!hasUnsavedChanges()) {
      return undefined;
    }
    event.preventDefault();
    event.returnValue = i18n.unsavedChanges;
    return i18n.unsavedChanges;
  });

  $(() => {
    addAttachmentScreenButton();
    observeMediaViews();
  });

  // Public API, e.g. for opening the editor from other plugins.
  window.scriptslab = Object.freeze({ openEditor: (attachmentId) => openEditor(Number(attachmentId)) });
})(window, document, jQuery, wp);
